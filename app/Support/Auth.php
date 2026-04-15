<?php
declare(strict_types=1);

final class Auth
{
    public static function attempt(string $email, string $password): array
    {
        $normalizedEmail = self::normalizeEmail($email);

        $rows = Database::call(
            'gateway',
            'sp_login',
            [
                $normalizedEmail,
                hash('sha256', $password),
                bin2hex(random_bytes(32)),
                $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                substr($_SERVER['HTTP_USER_AGENT'] ?? 'CLI', 0, 255),
            ]
        );

        if ($rows === []) {
            throw new RuntimeException('Login gagal: data user tidak ditemukan.');
        }

        $row = $rows[0];
        $role = strtoupper((string) $row['role_name']);

        session_regenerate_id(true);

        $_SESSION['auth'] = [
            'user_id' => (int) $row['user_id'],
            'full_name' => $row['full_name'],
            'email' => $row['email'],
            'role' => $role,
            'session_token' => $row['session_token'],
        ];

        return $_SESSION['auth'];
    }

    public static function registerCustomer(array $payload): array
    {
        $fullName = trim((string) ($payload['full_name'] ?? ''));
        $email = self::normalizeEmail((string) ($payload['email'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $password = (string) ($payload['password'] ?? '');
        $passwordConfirmation = (string) ($payload['password_confirmation'] ?? '');

        self::validateRegistrationPayload($fullName, $email, $phone, $password, $passwordConfirmation);

        try {
            $rows = Database::call(
                'gateway_registration',
                'sp_register_customer',
                [
                    $fullName,
                    $email,
                    hash('sha256', $password),
                    $phone,
                ]
            );
        } catch (Throwable $throwable) {
            throw self::registrationException($throwable);
        }

        if ($rows === []) {
            throw new RuntimeException('Registrasi gagal diproses. Coba ulangi beberapa saat lagi.');
        }

        return $rows[0];
    }

    public static function logout(): void
    {
        if (!self::check()) {
            return;
        }

        try {
            Database::executeProcedure(strtolower((string) self::role()), 'sp_logout', [self::sessionToken()]);
        } catch (Throwable) {
            // Local session should still be destroyed even if DB logout fails.
        }

        unset($_SESSION['auth']);
        session_regenerate_id(true);
    }

    public static function check(): bool
    {
        return isset($_SESSION['auth']['user_id']);
    }

    public static function user(): ?array
    {
        return self::check() ? $_SESSION['auth'] : null;
    }

    public static function id(): ?int
    {
        return self::check() ? (int) $_SESSION['auth']['user_id'] : null;
    }

    public static function role(): ?string
    {
        return self::check() ? (string) $_SESSION['auth']['role'] : null;
    }

    public static function sessionToken(): ?string
    {
        return self::check() ? (string) $_SESSION['auth']['session_token'] : null;
    }

    public static function requireRole(string $role): void
    {
        if (!self::check()) {
            flash('warning', 'Silakan login terlebih dahulu.');
            redirect('/index.php');
        }

        if (strtoupper($role) !== self::role()) {
            flash('danger', 'Anda tidak memiliki akses ke menu tersebut.');
            redirect(self::role() === 'ADMIN' ? '/index.php?section=overview' : '/index.php?section=catalog');
        }
    }

    private static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    private static function validateRegistrationPayload(
        string $fullName,
        string $email,
        string $phone,
        string $password,
        string $passwordConfirmation
    ): void {
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 100) {
            throw new RuntimeException('Nama lengkap wajib diisi, minimal 3 karakter, maksimal 100 karakter.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 120) {
            throw new RuntimeException('Format email tidak valid.');
        }

        if ($phone !== '' && mb_strlen($phone) > 25) {
            throw new RuntimeException('Nomor telepon maksimal 25 karakter.');
        }

        if ($password === '' || mb_strlen($password) < 8) {
            throw new RuntimeException('Password minimal 8 karakter.');
        }

        if ($password !== $passwordConfirmation) {
            throw new RuntimeException('Konfirmasi password tidak cocok.');
        }
    }

    private static function registrationException(Throwable $throwable): RuntimeException
    {
        $message = $throwable->getMessage();

        if (
            str_contains($message, 'sp_register_customer') &&
            (str_contains($message, 'does not exist') || str_contains($message, 'execute command denied'))
        ) {
            return new RuntimeException(
                'Fitur register belum aktif di database. Sinkronkan stored procedure dan privilege sesuai `database/eticketing_airline_privilege.sql`.'
            );
        }

        if (str_contains($message, 'email sudah terdaftar') || str_contains($message, 'Duplicate entry')) {
            return new RuntimeException('Email sudah terdaftar. Gunakan email lain atau login ke akun yang ada.');
        }

        if ($throwable instanceof RuntimeException) {
            return $throwable;
        }

        return new RuntimeException('Registrasi gagal diproses. Coba ulangi beberapa saat lagi.');
    }
}
