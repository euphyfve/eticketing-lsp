<?php
declare(strict_types=1);

function config(string $path, mixed $default = null): mixed
{
    global $config;

    $value = $config;
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

function e(null|string|int|float $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function hint_icon(string $text, string $placement = 'top'): string
{
    $escapedText = e($text);
    $escapedPlacement = e($placement);

    return <<<HTML
<button
    type="button"
    class="hint-trigger"
    data-bs-toggle="tooltip"
    data-bs-placement="{$escapedPlacement}"
    data-bs-title="{$escapedText}"
    aria-label="Info"
>
    <i class="bi bi-info-circle"></i>
</button>
HTML;
}

function app_base_path(): string
{
    $configuredBasePath = trim((string) config('app.base_path', ''));
    if ($configuredBasePath !== '') {
        return '/' . trim($configuredBasePath, '/');
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $scriptDirectory = str_replace('\\', '/', dirname($scriptName));

    if ($scriptDirectory === '/' || $scriptDirectory === '.' || $scriptDirectory === '\\') {
        return '';
    }

    return '/' . trim($scriptDirectory, '/');
}

function url(string $path = ''): string
{
    $basePath = app_base_path();
    $cleanPath = $path === '' ? '' : '/' . ltrim($path, '/');

    if ($cleanPath === '') {
        return $basePath === '' ? '/' : $basePath;
    }

    return ($basePath === '' ? '' : $basePath) . $cleanPath;
}

function asset(string $path): string
{
    return url($path);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function safe_local_path(?string $path, string $fallback): string
{
    if ($path === null || trim($path) === '' || str_contains($path, '://')) {
        return $fallback;
    }

    return '/' . ltrim($path, '/');
}

function flash(string $type, string $message, array $meta = []): void
{
    $_SESSION['_flash'][] = [
        'type' => $type,
        'message' => $message,
        'meta' => $meta,
    ];
}

function consume_flash(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $flashes;
}

function remember_input(array $input): void
{
    $_SESSION['_old'] = $input;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['_csrf'] ?? '';
    $token = $_SESSION['_csrf_token'] ?? '';

    if ($submitted === '' || $token === '' || !hash_equals($token, $submitted)) {
        throw new RuntimeException('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function render(string $view, array $data = []): void
{
    $viewFile = APP_ROOT . '/app/Views/' . $view . '.php';

    if (!file_exists($viewFile)) {
        throw new RuntimeException('View tidak ditemukan: ' . $view);
    }

    extract($data, EXTR_SKIP);
    include APP_ROOT . '/app/Views/layout.php';
}

function format_currency(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_datetime(null|string $value, string $format = 'd M Y, H:i'): string
{
    if ($value === null || trim($value) === '') {
        return '-';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? '-' : date($format, $timestamp);
}

function format_datetime_local_input(null|string $value): string
{
    if ($value === null || trim($value) === '') {
        return '';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? '' : date('Y-m-d\\TH:i', $timestamp);
}

function selected(string $current, string $expected): string
{
    return $current === $expected ? 'selected' : '';
}

function status_badge_class(string $status): string
{
    return match (strtoupper($status)) {
        'AVAILABLE', 'CONFIRMED' => 'badge-soft-success',
        'PENDING', 'PAYMENT_SUBMITTED', 'ORDERED' => 'badge-soft-warning',
        'CLOSED', 'REJECTED' => 'badge-soft-danger',
        'CANCELLED' => 'badge-soft-dark',
        default => 'badge-soft-info',
    };
}

function effective_ticket_status(array $ticket): string
{
    $status = strtoupper((string) ($ticket['status_ticket'] ?? ''));
    $quota = (int) ($ticket['quota'] ?? 0);

    if ($status === 'AVAILABLE' && $quota <= 0) {
        return 'CLOSED';
    }

    return $status;
}

function is_ticket_bookable(array $ticket): bool
{
    return effective_ticket_status($ticket) === 'AVAILABLE';
}

function effective_order_status(array $order, array $transactionsByOrder = []): string
{
    $status = strtoupper((string) ($order['order_status'] ?? ''));
    $orderId = (int) ($order['order_id'] ?? 0);
    $paymentStatus = strtoupper((string) ($transactionsByOrder[$orderId]['payment_status'] ?? ''));

    if ($paymentStatus === 'REJECTED') {
        return 'REJECTED';
    }

    if ($paymentStatus === 'CONFIRMED') {
        return 'CONFIRMED';
    }

    if ($paymentStatus === 'PENDING') {
        return 'PENDING';
    }

    if ($status === 'PAYMENT_SUBMITTED') {
        return 'PENDING';
    }

    return $status;
}

function current_section(array $allowed, string $fallback): string
{
    $section = (string) ($_GET['section'] ?? $fallback);

    return in_array($section, $allowed, true) ? $section : $fallback;
}

function current_full_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/index.php';
    $base = app_base_path();

    if ($base !== '' && str_starts_with($uri, $base)) {
        $uri = substr($uri, strlen($base));
    }

    return $uri === '' ? '/index.php' : $uri;
}

function upload_public_url(?string $relativePath): ?string
{
    if ($relativePath === null || trim($relativePath) === '') {
        return null;
    }

    return url('/' . ltrim($relativePath, '/'));
}
