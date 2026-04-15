<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_post_request();
}

if (!Auth::check()) {
    render('login', [
        'screen' => 'login',
        'bodyClass' => 'auth-body',
        'pageTitle' => 'Akses Akun',
    ]);
    return;
}

if (Auth::role() === 'ADMIN') {
    render_admin_dashboard();
    return;
}

render_customer_dashboard();

function handle_post_request(): never
{
    verify_csrf();

    $action = (string) ($_POST['action'] ?? '');

    try {
        switch ($action) {
            case 'login':
                remember_input([
                    'auth_mode' => 'login',
                    'login_email' => trim((string) ($_POST['login_email'] ?? '')),
                ]);
                $auth = Auth::attempt((string) ($_POST['login_email'] ?? ''), (string) ($_POST['login_password'] ?? ''));
                clear_old();
                flash('success', 'Login berhasil. Selamat datang, ' . $auth['full_name'] . '.', ['sound' => 'success']);
                redirect($auth['role'] === 'ADMIN' ? '/index.php?section=overview' : '/index.php?section=catalog');

            case 'register':
                remember_input([
                    'auth_mode' => 'register',
                    'register_full_name' => trim((string) ($_POST['register_full_name'] ?? '')),
                    'register_email' => trim((string) ($_POST['register_email'] ?? '')),
                    'register_phone' => trim((string) ($_POST['register_phone'] ?? '')),
                ]);
                $registeredUser = Auth::registerCustomer([
                    'full_name' => (string) ($_POST['register_full_name'] ?? ''),
                    'email' => (string) ($_POST['register_email'] ?? ''),
                    'phone' => (string) ($_POST['register_phone'] ?? ''),
                    'password' => (string) ($_POST['register_password'] ?? ''),
                    'password_confirmation' => (string) ($_POST['register_password_confirmation'] ?? ''),
                ]);
                remember_input([
                    'auth_mode' => 'login',
                    'login_email' => (string) $registeredUser['email'],
                ]);
                flash('success', 'Registrasi berhasil. Silakan login menggunakan akun baru Anda.', ['sound' => 'success']);
                redirect('/index.php');

            case 'logout':
                Auth::logout();
                clear_old();
                flash('info', 'Sesi berhasil diakhiri.');
                redirect('/index.php');

            case 'add_ticket':
                Auth::requireRole('ADMIN');
                $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? '/index.php?section=tickets'), '/index.php?section=tickets');
                remember_input($_POST);
                Database::executeProcedure(
                    'admin',
                    'sp_admin_add_ticket',
                    [
                        Auth::id(),
                        trim((string) $_POST['flight_code']),
                        trim((string) $_POST['airline_name']),
                        trim((string) $_POST['origin_city']),
                        trim((string) $_POST['destination_city']),
                        normalize_datetime_input((string) $_POST['departure_time']),
                        normalize_datetime_input((string) $_POST['arrival_time']),
                        strtoupper(trim((string) $_POST['seat_class'])),
                        (float) $_POST['price'],
                        (int) $_POST['quota'],
                    ]
                );
                clear_old();
                flash('success', 'Data tiket berhasil disimpan.', ['sound' => 'success']);
                redirect($redirectTo);

            case 'update_ticket':
                Auth::requireRole('ADMIN');
                $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? '/index.php?section=tickets'), '/index.php?section=tickets');
                remember_input($_POST);
                $ticketId = (int) ($_POST['ticket_id'] ?? 0);
                if ($ticketId <= 0) {
                    throw new RuntimeException('Tiket yang akan diperbarui tidak valid.');
                }

                $existingTicket = Database::select(
                    'admin',
                    'SELECT ticket_id, status_ticket
                     FROM tickets
                     WHERE ticket_id = ?',
                    [$ticketId]
                )[0] ?? null;

                if ($existingTicket === null) {
                    throw new RuntimeException('Tiket tidak ditemukan atau sudah dihapus.');
                }

                $quota = max(0, (int) ($_POST['quota'] ?? 0));
                $nextStatus = strtoupper((string) ($existingTicket['status_ticket'] ?? 'AVAILABLE')) === 'CANCELLED'
                    ? 'CANCELLED'
                    : ($quota > 0 ? 'AVAILABLE' : 'CLOSED');

                Database::execute(
                    'admin',
                    'UPDATE tickets
                        SET flight_code = ?,
                            airline_name = ?,
                            origin_city = ?,
                            destination_city = ?,
                            departure_time = ?,
                            arrival_time = ?,
                            seat_class = ?,
                            price = ?,
                            quota = ?,
                            status_ticket = ?
                      WHERE ticket_id = ?',
                    [
                        trim((string) $_POST['flight_code']),
                        trim((string) $_POST['airline_name']),
                        trim((string) $_POST['origin_city']),
                        trim((string) $_POST['destination_city']),
                        normalize_datetime_input((string) $_POST['departure_time']),
                        normalize_datetime_input((string) $_POST['arrival_time']),
                        strtoupper(trim((string) $_POST['seat_class'])),
                        (float) $_POST['price'],
                        $quota,
                        $nextStatus,
                        $ticketId,
                    ]
                );
                clear_old();
                flash('success', 'Data tiket berhasil diperbarui.', ['sound' => 'success']);
                redirect($redirectTo);

            case 'delete_ticket':
                Auth::requireRole('ADMIN');
                $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? '/index.php?section=tickets'), '/index.php?section=tickets');
                $ticketId = (int) ($_POST['ticket_id'] ?? 0);
                if ($ticketId <= 0) {
                    throw new RuntimeException('Tiket yang akan dihapus tidak valid.');
                }

                $ticketExists = (int) Database::scalar(
                    'admin',
                    'SELECT COUNT(*)
                     FROM tickets
                     WHERE ticket_id = ?',
                    [$ticketId]
                );

                if ($ticketExists <= 0) {
                    throw new RuntimeException('Tiket tidak ditemukan atau sudah dihapus.');
                }

                $relatedOrders = (int) Database::scalar(
                    'admin',
                    'SELECT COUNT(*)
                     FROM orders
                     WHERE ticket_id = ?',
                    [$ticketId]
                );

                if ($relatedOrders > 0) {
                    throw new RuntimeException('Tiket tidak bisa dihapus karena sudah dipakai dalam order customer.');
                }

                Database::execute(
                    'admin',
                    'DELETE FROM tickets
                     WHERE ticket_id = ?',
                    [$ticketId]
                );
                clear_old();
                flash('success', 'Tiket berhasil dihapus.', ['sound' => 'success']);
                redirect($redirectTo);

            case 'create_order':
                Auth::requireRole('CUSTOMER');
                $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? '/index.php?section=catalog'), '/index.php?section=catalog');
                $customerId = (int) Auth::id();
                $ticketId = (int) ($_POST['ticket_id'] ?? 0);
                $qty = max(1, (int) ($_POST['qty'] ?? 0));
                $orderAttempt = capture_order_attempt_state($customerId, $ticketId);

                try {
                    Database::call(
                        'customer',
                        'sp_customer_create_order',
                        [
                            $customerId,
                            $ticketId,
                            $qty,
                        ]
                    );
                } catch (Throwable $throwable) {
                    repair_ticket_quota_after_failed_order($customerId, $ticketId, $qty, $orderAttempt, $throwable);
                    throw normalize_customer_feature_exception('order', $throwable);
                }

                clear_old();
                flash('success', 'Order tiket berhasil dibuat. Lanjutkan ke menu Pembayaran.', ['sound' => 'success']);
                redirect($redirectTo);

            case 'create_transaction':
                Auth::requireRole('CUSTOMER');
                $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? '/index.php?section=payments'), '/index.php?section=payments');
                $proofPath = store_payment_proof($_FILES['payment_proof'] ?? null);
                try {
                    Database::call(
                        'customer',
                        'sp_customer_create_transaction',
                        [
                            Auth::id(),
                            (int) $_POST['order_id'],
                            strtoupper(trim((string) $_POST['payment_method'])),
                            $proofPath,
                        ]
                    );
                } catch (Throwable $throwable) {
                    delete_uploaded_proof($proofPath);
                    throw normalize_customer_feature_exception('transaction', $throwable);
                }
                clear_old();
                flash('success', 'Transaksi dikirim. Menunggu konfirmasi admin.', ['sound' => 'success']);
                redirect($redirectTo);

            case 'confirm_transaction':
                Auth::requireRole('ADMIN');
                $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? '/index.php?section=confirmations'), '/index.php?section=confirmations');
                remember_input($_POST);
                Database::executeProcedure(
                    'admin',
                    'sp_admin_confirm_transaction',
                    [
                        Auth::id(),
                        (int) $_POST['transaction_id'],
                        strtoupper(trim((string) $_POST['confirmation_status'])),
                        trim((string) ($_POST['confirmation_note'] ?? '')),
                    ]
                );
                clear_old();
                flash('success', 'Keputusan transaksi berhasil disimpan.', ['sound' => 'success']);
                redirect($redirectTo);

            default:
                throw new RuntimeException('Aksi tidak dikenali.');
        }
    } catch (Throwable $throwable) {
        $fallback = Auth::role() === 'ADMIN'
            ? '/index.php?section=overview'
            : (Auth::role() === 'CUSTOMER' ? '/index.php?section=catalog' : '/index.php');
        $redirectTo = safe_local_path((string) ($_POST['redirect_to'] ?? $fallback), $fallback);
        flash('danger', $throwable->getMessage(), ['sound' => 'error']);
        redirect($redirectTo);
    }
}

function render_admin_dashboard(): void
{
    Auth::requireRole('ADMIN');

    $allowedSections = ['overview', 'tickets', 'confirmations'];
    $currentSection = current_section($allowedSections, 'overview');
    $tickets = Database::select(
        'admin',
        'SELECT t.*, u.full_name AS created_by_name
         FROM tickets t
         JOIN users u ON u.user_id = t.created_by
         ORDER BY t.departure_time ASC'
    );
    $pendingTransactions = Database::call('admin', 'sp_admin_get_pending_transactions');
    $pendingCount = count($pendingTransactions);
    $availableTickets = array_filter($tickets, static fn(array $ticket): bool => is_ticket_bookable($ticket));
    $activeQuota = array_sum(array_map(static fn(array $ticket): int => (int) $ticket['quota'], $availableTickets));
    $confirmedTrips = (int) Database::scalar('admin', "SELECT COUNT(*) FROM orders WHERE order_status = 'CONFIRMED'");
    $recentTickets = array_slice($tickets, 0, 10);
    $ticketSidebar = resolve_admin_ticket_sidebar($tickets, $currentSection);
    $confirmationSidebar = resolve_admin_confirmation_sidebar($pendingTransactions, $currentSection);

    $sectionMeta = [
        'overview' => [
            'title' => 'Dashboard',
            'description' => 'Ringkasan operasional admin untuk tiket, order terkonfirmasi, dan transaksi pending.',
        ],
        'tickets' => [
            'title' => 'Tiket',
            'description' => 'Tambah dan pantau data tiket yang dikelola admin.',
        ],
        'confirmations' => [
            'title' => 'Konfirmasi',
            'description' => 'Tinjau bukti pembayaran dan simpan keputusan transaksi customer.',
        ],
    ];

    render('admin', [
        'screen' => 'admin',
        'bodyClass' => 'dashboard-body',
        'pageTitle' => 'Admin Dashboard',
        'user' => Auth::user(),
        'menu' => [
            ['id' => 'overview', 'label' => 'Overview', 'icon' => 'bi-grid-1x2-fill'],
            ['id' => 'tickets', 'label' => 'Entri Tiket', 'icon' => 'bi-journal-plus'],
            ['id' => 'confirmations', 'label' => 'Konfirmasi', 'icon' => 'bi-patch-check-fill'],
        ],
        'currentSection' => $currentSection,
        'sectionTitle' => $sectionMeta[$currentSection]['title'],
        'sectionDescription' => $sectionMeta[$currentSection]['description'],
        'metrics' => [
            ['label' => 'Total tiket', 'value' => (string) count($tickets), 'hint' => 'Seluruh data penerbangan', 'icon' => 'bi-ticket-perforated-fill'],
            ['label' => 'Kuota aktif', 'value' => (string) $activeQuota, 'hint' => 'Kursi tersedia untuk dijual', 'icon' => 'bi-people-fill'],
            ['label' => 'Pending payment', 'value' => (string) $pendingCount, 'hint' => 'Menunggu validasi admin', 'icon' => 'bi-bell-fill'],
            ['label' => 'Trip confirmed', 'value' => (string) $confirmedTrips, 'hint' => 'Order yang sudah lunas', 'icon' => 'bi-check2-circle'],
        ],
        'tickets' => $tickets,
        'recentTickets' => $recentTickets,
        'pendingTransactions' => $pendingTransactions,
        'pendingCount' => $pendingCount,
        'ticketSidebar' => $ticketSidebar,
        'confirmationSidebar' => $confirmationSidebar,
        'clientContext' => [
            'notification' => $pendingCount > 0 && $currentSection !== 'tickets'
                ? [
                    'title' => 'Konfirmasi transaksi tersedia',
                    'text' => $pendingCount . ' pembayaran menunggu persetujuan admin.',
                    'sound' => 'pending',
                ]
                : null,
        ],
    ]);
}

function render_customer_dashboard(): void
{
    Auth::requireRole('CUSTOMER');

    $allowedSections = ['catalog', 'orders', 'payments'];
    $currentSection = current_section($allowedSections, 'catalog');
    $filters = [
        'origin' => trim((string) ($_GET['origin'] ?? '')),
        'destination' => trim((string) ($_GET['destination'] ?? '')),
        'seat_class' => strtoupper(trim((string) ($_GET['seat_class'] ?? ''))),
    ];

    $tickets = Database::select(
        'customer',
        'SELECT ticket_id, flight_code, airline_name, origin_city, destination_city, departure_time, arrival_time, seat_class, price, quota, status_ticket
         FROM tickets
         WHERE status_ticket IN (\'AVAILABLE\', \'CLOSED\')
         ORDER BY departure_time ASC'
    );
    $customerId = (int) Auth::id();
    $orders = load_customer_orders($customerId);
    $transactions = load_customer_transactions($customerId);
    $transactionsByOrder = latest_transactions_by_order($transactions);

    $orders = array_map(
        static function (array $order) use ($transactionsByOrder): array {
            $order['order_status'] = effective_order_status($order, $transactionsByOrder);

            return $order;
        },
        $orders
    );

    $availableTickets = array_values(array_filter($tickets, static fn(array $ticket): bool => is_ticket_bookable($ticket)));
    $filteredTickets = array_values(array_filter($availableTickets, static function (array $ticket) use ($filters): bool {
        $originMatch = $filters['origin'] === '' || str_contains(strtolower($ticket['origin_city']), strtolower($filters['origin']));
        $destinationMatch = $filters['destination'] === '' || str_contains(strtolower($ticket['destination_city']), strtolower($filters['destination']));
        $classMatch = $filters['seat_class'] === '' || strtoupper($ticket['seat_class']) === $filters['seat_class'];

        return $originMatch && $destinationMatch && $classMatch;
    }));

    $payableOrders = array_values(array_filter($orders, static fn(array $order): bool => strtoupper($order['order_status']) === 'ORDERED'));
    $pendingTransactions = array_values(array_filter($transactions, static fn(array $transaction): bool => strtoupper($transaction['payment_status']) === 'PENDING'));
    $confirmedTransactions = array_values(array_filter($transactions, static fn(array $transaction): bool => strtoupper($transaction['payment_status']) === 'CONFIRMED'));

    $sectionMeta = [
        'catalog' => [
            'title' => 'Katalog Tiket',
            'description' => 'Filter rute yang tersedia dan buat order langsung dari daftar tiket.',
        ],
        'orders' => [
            'title' => 'Order',
            'description' => 'Pantau status pemesanan tiket dan order yang siap dibayar.',
        ],
        'payments' => [
            'title' => 'Pembayaran',
            'description' => 'Kirim transaksi pembayaran dan pantau hasil verifikasi admin.',
        ],
    ];

    render('customer', [
        'screen' => 'customer',
        'bodyClass' => 'dashboard-body dashboard-body--customer',
        'pageTitle' => 'Customer Dashboard',
        'user' => Auth::user(),
        'menu' => [
            ['id' => 'catalog', 'label' => 'Katalog Tiket', 'icon' => 'bi-search'],
            ['id' => 'orders', 'label' => 'Order Saya', 'icon' => 'bi-bag-check-fill'],
            ['id' => 'payments', 'label' => 'Pembayaran', 'icon' => 'bi-credit-card-fill'],
        ],
        'currentSection' => $currentSection,
        'sectionTitle' => $sectionMeta[$currentSection]['title'],
        'sectionDescription' => $sectionMeta[$currentSection]['description'],
        'metrics' => [
            ['label' => 'Tiket tersedia', 'value' => (string) count($availableTickets), 'hint' => 'Siap dipesan sekarang', 'icon' => 'bi-airplane-fill'],
            ['label' => 'Total order', 'value' => (string) count($orders), 'hint' => 'Riwayat pemesanan customer', 'icon' => 'bi-receipt'],
            ['label' => 'Transaksi pending', 'value' => (string) count($pendingTransactions), 'hint' => 'Menunggu verifikasi admin', 'icon' => 'bi-hourglass-split'],
            ['label' => 'Pembayaran valid', 'value' => (string) count($confirmedTransactions), 'hint' => 'Sudah dikonfirmasi', 'icon' => 'bi-patch-check'],
        ],
        'filteredTickets' => $filteredTickets,
        'orders' => $orders,
        'transactions' => $transactions,
        'payableOrders' => $payableOrders,
        'filters' => $filters,
    ]);
}

function load_customer_orders(int $customerId): array
{
    return load_customer_rows(
        $customerId,
        'sp_customer_get_orders',
        'SELECT
            o.order_id,
            o.order_code,
            o.customer_id,
            u.full_name AS customer_name,
            t.ticket_id,
            t.flight_code,
            t.airline_name,
            t.origin_city,
            t.destination_city,
            o.qty,
            o.total_price,
            CASE
                WHEN latest_transaction.payment_status = \'REJECTED\' THEN \'REJECTED\'
                WHEN latest_transaction.payment_status = \'CONFIRMED\' THEN \'CONFIRMED\'
                WHEN latest_transaction.payment_status = \'PENDING\' THEN \'PENDING\'
                ELSE o.order_status
            END AS order_status,
            o.ordered_at
         FROM orders o
         JOIN users u ON u.user_id = o.customer_id
         JOIN tickets t ON t.ticket_id = o.ticket_id
         LEFT JOIN (
            SELECT tr.order_id, tr.payment_status
            FROM transactions tr
            JOIN (
                SELECT order_id, MAX(transaction_id) AS latest_transaction_id
                FROM transactions
                GROUP BY order_id
            ) latest ON latest.latest_transaction_id = tr.transaction_id
         ) latest_transaction ON latest_transaction.order_id = o.order_id
         WHERE o.customer_id = ?
         ORDER BY o.order_id DESC'
    );
}

function load_customer_transactions(int $customerId): array
{
    return load_customer_rows(
        $customerId,
        'sp_customer_get_transactions',
        'SELECT
            tr.transaction_id,
            tr.transaction_code,
            tr.customer_id,
            u.full_name AS customer_name,
            tr.order_id,
            tr.payment_method,
            tr.amount,
            tr.payment_date,
            tr.payment_status,
            tr.payment_proof
         FROM transactions tr
         JOIN users u ON u.user_id = tr.customer_id
         WHERE tr.customer_id = ?
         ORDER BY tr.transaction_id DESC'
    );
}

function load_customer_rows(int $customerId, string $procedure, string $fallbackSql): array
{
    try {
        return Database::call('customer', $procedure, [$customerId]);
    } catch (Throwable $throwable) {
        if (!is_customer_feature_schema_issue($throwable, $procedure)) {
            throw $throwable;
        }
    }

    return Database::select('admin', $fallbackSql, [$customerId]);
}

function latest_transactions_by_order(array $transactions): array
{
    $transactionsByOrder = [];

    foreach ($transactions as $transaction) {
        $orderId = (int) ($transaction['order_id'] ?? 0);
        if ($orderId <= 0) {
            continue;
        }

        $existing = $transactionsByOrder[$orderId] ?? null;
        $currentTransactionId = (int) ($transaction['transaction_id'] ?? 0);
        $existingTransactionId = $existing === null ? -1 : (int) ($existing['transaction_id'] ?? 0);
        $currentTimestamp = strtotime((string) ($transaction['payment_date'] ?? '')) ?: 0;
        $existingTimestamp = $existing === null ? -1 : (strtotime((string) ($existing['payment_date'] ?? '')) ?: 0);

        if (
            $existing === null
            || $currentTimestamp > $existingTimestamp
            || ($currentTimestamp === $existingTimestamp && $currentTransactionId > $existingTransactionId)
        ) {
            $transactionsByOrder[$orderId] = $transaction;
        }
    }

    return $transactionsByOrder;
}

function capture_order_attempt_state(int $customerId, int $ticketId): array
{
    if ($customerId <= 0 || $ticketId <= 0) {
        return [];
    }

    try {
        $ticket = Database::select(
            'admin',
            'SELECT ticket_id, quota, status_ticket
             FROM tickets
             WHERE ticket_id = ?',
            [$ticketId]
        )[0] ?? null;

        if ($ticket === null) {
            return [];
        }

        return [
            'ticket' => $ticket,
            'latest_order_id' => (int) (Database::scalar(
                'admin',
                'SELECT COALESCE(MAX(order_id), 0)
                 FROM orders
                 WHERE customer_id = ?
                   AND ticket_id = ?',
                [$customerId, $ticketId]
            ) ?? 0),
        ];
    } catch (Throwable) {
        return [];
    }
}

function repair_ticket_quota_after_failed_order(
    int $customerId,
    int $ticketId,
    int $qty,
    array $attemptState,
    Throwable $throwable
): void {
    if ($customerId <= 0 || $ticketId <= 0 || $qty <= 0 || $attemptState === []) {
        return;
    }

    if (!should_repair_failed_order($throwable)) {
        return;
    }

    $ticketBefore = $attemptState['ticket'] ?? null;
    if (!is_array($ticketBefore)) {
        return;
    }

    $quotaBefore = (int) ($ticketBefore['quota'] ?? 0);
    if ($quotaBefore <= 0) {
        return;
    }

    try {
        $latestOrderIdAfter = (int) (Database::scalar(
            'admin',
            'SELECT COALESCE(MAX(order_id), 0)
             FROM orders
             WHERE customer_id = ?
               AND ticket_id = ?',
            [$customerId, $ticketId]
        ) ?? 0);

        if ($latestOrderIdAfter > (int) ($attemptState['latest_order_id'] ?? 0)) {
            return;
        }

        $ticketAfter = Database::select(
            'admin',
            'SELECT ticket_id, quota, status_ticket
             FROM tickets
             WHERE ticket_id = ?',
            [$ticketId]
        )[0] ?? null;

        if ($ticketAfter === null) {
            return;
        }

        $quotaAfter = (int) ($ticketAfter['quota'] ?? 0);
        if ($quotaAfter !== $quotaBefore - $qty) {
            return;
        }

        Database::execute(
            'admin',
            'UPDATE tickets
                SET quota = ?,
                    status_ticket = ?
              WHERE ticket_id = ?',
            [
                $quotaBefore,
                (string) ($ticketBefore['status_ticket'] ?? 'AVAILABLE'),
                $ticketId,
            ]
        );
    } catch (Throwable) {
        // Keep the original exception as the user-facing error.
    }
}

function should_repair_failed_order(Throwable $throwable): bool
{
    $message = strtolower($throwable->getMessage());

    if ($message === '') {
        return false;
    }

    return str_contains($message, 'akses ditolak')
        || str_contains($message, 'hanya customer yang boleh entri order')
        || str_contains($message, 'order gagal');
}

function normalize_customer_feature_exception(string $feature, Throwable $throwable): RuntimeException
{
    $procedure = match ($feature) {
        'order' => 'sp_customer_create_order',
        'transaction' => 'sp_customer_create_transaction',
        default => '',
    };

    if ($procedure !== '' && is_customer_feature_schema_issue($throwable, $procedure)) {
        $label = match ($feature) {
            'order' => 'order customer',
            'transaction' => 'transaksi customer',
            default => 'fitur customer',
        };

        return new RuntimeException(
            'Fitur ' . $label . ' belum aktif di database. Sinkronkan stored procedure dan privilege sesuai `database/eticketing_airline_privilege.sql`.'
        );
    }

    if ($throwable instanceof RuntimeException) {
        return $throwable;
    }

    return new RuntimeException($throwable->getMessage(), (int) $throwable->getCode(), $throwable);
}

function is_customer_feature_schema_issue(Throwable $throwable, string $procedure): bool
{
    $message = $throwable->getMessage();

    return str_contains($message, $procedure)
        && (
            str_contains($message, 'does not exist')
            || str_contains($message, 'execute command denied')
        );
}

function resolve_admin_ticket_sidebar(array $tickets, string $currentSection): array
{
    $defaults = [
        'isOpen' => false,
        'ticket' => null,
        'form' => [
            'ticket_id' => '',
            'flight_code' => '',
            'airline_name' => '',
            'origin_city' => '',
            'destination_city' => '',
            'departure_time' => '',
            'arrival_time' => '',
            'seat_class' => '',
            'price' => '',
            'quota' => '',
        ],
    ];

    if ($currentSection !== 'tickets') {
        return $defaults;
    }

    $old = $_SESSION['_old'] ?? [];
    $action = (string) ($old['action'] ?? '');
    if ($action !== 'update_ticket') {
        return $defaults;
    }

    $ticketId = (int) ($old['ticket_id'] ?? 0);
    $selectedTicket = $ticketId > 0 ? find_row_by_id($tickets, 'ticket_id', $ticketId) : null;

    return [
        'isOpen' => $selectedTicket !== null,
        'ticket' => $selectedTicket,
        'form' => [
            'ticket_id' => $ticketId > 0 ? (string) $ticketId : '',
            'flight_code' => trim((string) ($old['flight_code'] ?? ($selectedTicket['flight_code'] ?? ''))),
            'airline_name' => trim((string) ($old['airline_name'] ?? ($selectedTicket['airline_name'] ?? ''))),
            'origin_city' => trim((string) ($old['origin_city'] ?? ($selectedTicket['origin_city'] ?? ''))),
            'destination_city' => trim((string) ($old['destination_city'] ?? ($selectedTicket['destination_city'] ?? ''))),
            'departure_time' => (string) ($old['departure_time'] ?? format_datetime_local_input($selectedTicket['departure_time'] ?? null)),
            'arrival_time' => (string) ($old['arrival_time'] ?? format_datetime_local_input($selectedTicket['arrival_time'] ?? null)),
            'seat_class' => strtoupper(trim((string) ($old['seat_class'] ?? ($selectedTicket['seat_class'] ?? '')))),
            'price' => trim((string) ($old['price'] ?? ($selectedTicket['price'] ?? ''))),
            'quota' => trim((string) ($old['quota'] ?? ($selectedTicket['quota'] ?? ''))),
        ],
    ];
}

function resolve_admin_confirmation_sidebar(array $transactions, string $currentSection): array
{
    $defaults = [
        'isOpen' => false,
        'transaction' => null,
        'form' => [
            'transaction_id' => '',
            'confirmation_status' => '',
            'confirmation_note' => '',
        ],
    ];

    if ($currentSection !== 'confirmations') {
        return $defaults;
    }

    $old = $_SESSION['_old'] ?? [];
    if ((string) ($old['action'] ?? '') !== 'confirm_transaction') {
        return $defaults;
    }

    $transactionId = (int) ($old['transaction_id'] ?? 0);
    $selectedTransaction = $transactionId > 0 ? find_row_by_id($transactions, 'transaction_id', $transactionId) : null;

    return [
        'isOpen' => $selectedTransaction !== null,
        'transaction' => $selectedTransaction,
        'form' => [
            'transaction_id' => $transactionId > 0 ? (string) $transactionId : '',
            'confirmation_status' => strtoupper(trim((string) ($old['confirmation_status'] ?? ''))),
            'confirmation_note' => trim((string) ($old['confirmation_note'] ?? '')),
        ],
    ];
}

function find_row_by_id(array $rows, string $key, int $id): ?array
{
    foreach ($rows as $row) {
        if ((int) ($row[$key] ?? 0) === $id) {
            return $row;
        }
    }

    return null;
}

function normalize_datetime_input(string $value): string
{
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        throw new RuntimeException('Format tanggal dan waktu tidak valid.');
    }

    return date('Y-m-d H:i:s', $timestamp);
}

function store_payment_proof(null|array $file): string
{
    if ($file === null || !isset($file['error'])) {
        throw new RuntimeException('Bukti pembayaran wajib diunggah.');
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload bukti pembayaran gagal diproses.');
    }

    if ((int) $file['size'] > (int) config('app.max_upload_size')) {
        throw new RuntimeException('Ukuran file melebihi batas 5 MB.');
    }

    $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    if (!in_array($extension, $allowed, true)) {
        throw new RuntimeException('Format file bukti pembayaran tidak didukung.');
    }

    $targetDirectory = config('app.proof_upload_dir');
    if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0777, true) && !is_dir($targetDirectory)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $fileName = 'proof-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $extension;
    $absolutePath = rtrim((string) $targetDirectory, '/\\') . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file((string) $file['tmp_name'], $absolutePath)) {
        throw new RuntimeException('File bukti pembayaran gagal disimpan.');
    }

    return trim((string) config('app.proof_public_path'), '/\\') . '/' . $fileName;
}

function delete_uploaded_proof(string $relativePath): void
{
    $absolutePath = PUBLIC_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($relativePath, '/'));

    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}
