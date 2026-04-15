<?php
declare(strict_types=1);

final class Database
{
    /** @var array<string, PDO> */
    private static array $connections = [];

    public static function connection(string $scope): PDO
    {
        if (isset(self::$connections[$scope])) {
            return self::$connections[$scope];
        }

        $credentials = config('db.connections.' . $scope);
        if (!is_array($credentials)) {
            throw new RuntimeException('Konfigurasi database untuk scope ' . $scope . ' tidak ditemukan.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db.host'),
            (int) config('db.port'),
            config('db.database')
        );

        $candidates = self::credentialCandidates($credentials);
        $errors = [];

        foreach ($candidates as $candidate) {
            try {
                $pdo = new PDO(
                    $dsn,
                    $candidate['username'],
                    $candidate['password'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );

                self::$connections[$scope] = $pdo;

                return $pdo;
            } catch (PDOException $exception) {
                $errors[] = sprintf('%s (%s)', $candidate['username'], $exception->getMessage());
            }
        }

        $message = 'Koneksi database untuk scope ' . $scope . ' gagal. ' . implode(' | ', $errors);
        $hint = self::connectionHint($candidates);

        throw new RuntimeException($hint === '' ? $message : $message . ' ' . $hint);
    }

    /**
     * @return array<int, array{username: string, password: string}>
     */
    private static function credentialCandidates(array $credentials): array
    {
        if (isset($credentials['username'], $credentials['password'])) {
            return [[
                'username' => (string) $credentials['username'],
                'password' => (string) $credentials['password'],
            ]];
        }

        $candidates = [];
        foreach ($credentials as $candidate) {
            if (!is_array($candidate) || !isset($candidate['username'], $candidate['password'])) {
                continue;
            }

            $candidates[] = [
                'username' => (string) $candidate['username'],
                'password' => (string) $candidate['password'],
            ];
        }

        if ($candidates === []) {
            throw new RuntimeException('Format kredensial database tidak valid.');
        }

        return $candidates;
    }

    public static function call(string $scope, string $procedure, array $params = []): array
    {
        $pdo = self::connection($scope);
        $placeholders = implode(', ', array_fill(0, count($params), '?'));
        $statement = $pdo->prepare(sprintf('CALL %s(%s)', $procedure, $placeholders));
        $statement->execute(array_values($params));

        $rows = $statement->fetchAll();
        self::flushProcedure($statement);

        return $rows ?: [];
    }

    public static function executeProcedure(string $scope, string $procedure, array $params = []): void
    {
        $pdo = self::connection($scope);
        $placeholders = implode(', ', array_fill(0, count($params), '?'));
        $statement = $pdo->prepare(sprintf('CALL %s(%s)', $procedure, $placeholders));
        $statement->execute(array_values($params));
        self::flushProcedure($statement);
    }

    public static function select(string $scope, string $sql, array $params = []): array
    {
        $statement = self::connection($scope)->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll() ?: [];
    }

    public static function scalar(string $scope, string $sql, array $params = []): mixed
    {
        $statement = self::connection($scope)->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn();
    }

    public static function execute(string $scope, string $sql, array $params = []): int
    {
        $statement = self::connection($scope)->prepare($sql);
        $statement->execute($params);

        return $statement->rowCount();
    }

    private static function flushProcedure(PDOStatement $statement): void
    {
        while ($statement->nextRowset()) {
            // Consume all rowsets so the connection can be reused.
        }

        $statement->closeCursor();
    }

    /**
     * @param array<int, array{username: string, password: string}> $candidates
     */
    private static function connectionHint(array $candidates): string
    {
        $usingPlaceholderPassword = false;

        foreach ($candidates as $candidate) {
            if (str_starts_with($candidate['password'], 'change_me_')) {
                $usingPlaceholderPassword = true;
                break;
            }
        }

        $envMissing = !is_file(APP_ROOT . '/.env');

        if (!$usingPlaceholderPassword && !$envMissing) {
            return '';
        }

        return 'Periksa file `.env` dan pastikan kredensial database cocok dengan setup MySQL lokal Anda.';
    }
}
