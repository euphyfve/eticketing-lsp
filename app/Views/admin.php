<?php
declare(strict_types=1);
?>
<div class="dashboard-shell">
    <aside class="sidebar-panel">
        <a href="<?= e(url('/index.php?section=overview')) ?>" class="brand-lockup">
            <span class="brand-icon"><i class="bi bi-airplane-engines-fill"></i></span>
            <div>
                <strong><?= e(config('app.name')) ?></strong>
                <small>Admin</small>
            </div>
        </a>

        <div class="user-card">
            <span class="role-badge">ADMIN</span>
            <h2><?= e((string) $user['full_name']) ?></h2>
            <p><?= e((string) $user['email']) ?></p>
        </div>

        <nav class="nav-stack">
            <?php foreach ($menu as $item): ?>
                <a href="<?= e(url('/index.php?section=' . $item['id'])) ?>" class="nav-link-stack <?= $currentSection === $item['id'] ? 'is-active' : '' ?>">
                    <i class="bi <?= e($item['icon']) ?>"></i>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="content-panel">
        <header class="page-header">
            <div class="heading-inline">
                <h1><?= e($sectionTitle) ?></h1>
                <?= hint_icon($sectionDescription) ?>
            </div>

            <form method="post">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-box-arrow-right"></i>
                    Logout
                </button>
            </form>
        </header>

        <section class="metric-grid">
            <?php foreach ($metrics as $metric): ?>
                <article class="metric-card">
                    <div class="metric-icon">
                        <i class="bi <?= e($metric['icon']) ?>"></i>
                    </div>
                    <div class="metric-copy">
                        <div class="heading-inline heading-inline--tight">
                            <span class="metric-label"><?= e($metric['label']) ?></span>
                            <?= hint_icon($metric['hint']) ?>
                        </div>
                        <strong class="metric-value"><?= e($metric['value']) ?></strong>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <?php if ($currentSection === 'overview'): ?>
            <section class="panel-flex panel-flex--overview">
                <article class="glass-panel panel-flex__item">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Transaksi pending</h2>
                            <?= hint_icon('Daftar pembayaran yang masih memerlukan keputusan admin.') ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-darkless align-middle">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Customer</th>
                                    <th>Rute</th>
                                    <th>Metode</th>
                                    <th>Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($pendingTransactions, 0, 10) as $transaction): ?>
                                    <tr>
                                        <td><?= e($transaction['transaction_code']) ?></td>
                                        <td><?= e($transaction['customer_name']) ?></td>
                                        <td><?= e($transaction['origin_city'] . ' - ' . $transaction['destination_city']) ?></td>
                                        <td><?= e($transaction['payment_method']) ?></td>
                                        <td><?= e(format_currency($transaction['amount'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($pendingTransactions === []): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Tidak ada transaksi pending.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>

                <article class="glass-panel panel-flex__item">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Tiket terbaru</h2>
                            <?= hint_icon('Tiket yang paling baru ditambahkan atau dijadwalkan paling dekat.') ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-darkless align-middle">
                            <thead>
                                <tr>
                                    <th>Flight</th>
                                    <th>Rute</th>
                                    <th>Berangkat</th>
                                    <th>Kuota</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentTickets as $ticket): ?>
                                    <?php $ticketStatus = effective_ticket_status($ticket); ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($ticket['flight_code']) ?></strong>
                                            <div class="table-muted"><?= e($ticket['airline_name']) ?></div>
                                        </td>
                                        <td><?= e($ticket['origin_city'] . ' - ' . $ticket['destination_city']) ?></td>
                                        <td><?= e(format_datetime($ticket['departure_time'])) ?></td>
                                        <td><?= e((string) $ticket['quota']) ?></td>
                                        <td><span class="badge-soft <?= e(status_badge_class($ticketStatus)) ?>"><?= e($ticketStatus) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($recentTickets === []): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada data tiket.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
        <?php elseif ($currentSection === 'tickets'): ?>
            <?php
            $ticketSidebarOpen = (bool) ($ticketSidebar['isOpen'] ?? false);
            $ticketSidebarTicket = $ticketSidebar['ticket'] ?? null;
            $ticketSidebarForm = $ticketSidebar['form'] ?? [];
            $ticketSidebarStatus = $ticketSidebarTicket === null ? '' : effective_ticket_status($ticketSidebarTicket);
            $isAddTicketOld = (string) old('action') === 'add_ticket';
            $createTicketForm = [
                'flight_code' => $isAddTicketOld ? (string) old('flight_code') : '',
                'airline_name' => $isAddTicketOld ? (string) old('airline_name') : '',
                'origin_city' => $isAddTicketOld ? (string) old('origin_city') : '',
                'destination_city' => $isAddTicketOld ? (string) old('destination_city') : '',
                'departure_time' => $isAddTicketOld ? (string) old('departure_time') : '',
                'arrival_time' => $isAddTicketOld ? (string) old('arrival_time') : '',
                'seat_class' => $isAddTicketOld ? (string) old('seat_class') : '',
                'price' => $isAddTicketOld ? (string) old('price') : '',
                'quota' => $isAddTicketOld ? (string) old('quota') : '',
            ];
            ?>
            <section class="admin-workspace <?= $ticketSidebarOpen ? 'is-sidebar-open' : '' ?>" data-sidebar-shell data-ticket-workspace>
                <div class="admin-workspace__main panel-grid">
                    <article class="glass-panel">
                        <div class="panel-heading">
                            <div class="heading-inline">
                                <h2>Tambah tiket</h2>
                                <?= hint_icon('Data tiket baru disimpan lewat stored procedure admin dan akan divalidasi oleh constraint database seperti sebelumnya.') ?>
                            </div>
                        </div>

                        <form method="post" class="row g-3">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="add_ticket">
                            <input type="hidden" name="redirect_to" value="<?= e(current_full_path()) ?>">

                            <div class="col-md-6">
                                <label class="form-label">Kode penerbangan</label>
                                <input type="text" name="flight_code" class="form-control form-control-custom" value="<?= e($createTicketForm['flight_code']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Maskapai</label>
                                <input type="text" name="airline_name" class="form-control form-control-custom" value="<?= e($createTicketForm['airline_name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kota asal</label>
                                <input type="text" name="origin_city" class="form-control form-control-custom" value="<?= e($createTicketForm['origin_city']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Kota tujuan</label>
                                <input type="text" name="destination_city" class="form-control form-control-custom" value="<?= e($createTicketForm['destination_city']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Waktu berangkat</label>
                                <input type="datetime-local" name="departure_time" class="form-control form-control-custom" value="<?= e($createTicketForm['departure_time']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <div class="form-label-row">
                                    <label class="form-label">Waktu tiba</label>
                                    <?= hint_icon('Waktu tiba harus lebih besar daripada waktu berangkat.') ?>
                                </div>
                                <input type="datetime-local" name="arrival_time" class="form-control form-control-custom" value="<?= e($createTicketForm['arrival_time']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kelas</label>
                                <select name="seat_class" class="form-select form-control-custom" required>
                                    <option value="">Pilih kelas</option>
                                    <option value="ECONOMY" <?= selected($createTicketForm['seat_class'], 'ECONOMY') ?>>Economy</option>
                                    <option value="BUSINESS" <?= selected($createTicketForm['seat_class'], 'BUSINESS') ?>>Business</option>
                                    <option value="FIRST" <?= selected($createTicketForm['seat_class'], 'FIRST') ?>>First</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Harga</label>
                                <input type="number" name="price" min="0" step="1000" class="form-control form-control-custom" value="<?= e($createTicketForm['price']) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <div class="form-label-row">
                                    <label class="form-label">Kuota</label>
                                    <?= hint_icon('Jumlah kursi yang dibuka untuk penjualan pada tiket ini.') ?>
                                </div>
                                <input type="number" name="quota" min="1" step="1" class="form-control form-control-custom" value="<?= e($createTicketForm['quota']) ?>" required>
                            </div>
                            <div class="col-12 d-grid">
                                <button type="submit" class="btn btn-cta">
                                    <i class="bi bi-plus-circle-fill"></i>
                                    Simpan tiket
                                </button>
                            </div>
                        </form>
                    </article>

                    <article class="glass-panel">
                        <div class="panel-heading">
                            <div class="heading-inline">
                                <h2>Daftar tiket</h2>
                                <?= hint_icon('Gunakan aksi Edit untuk membuka sidebar kanan. Delete hanya berhasil bila tiket belum dipakai order customer.') ?>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-darkless align-middle">
                                <thead>
                                    <tr>
                                        <th>Flight</th>
                                        <th>Rute</th>
                                        <th>Kelas</th>
                                        <th>Jadwal</th>
                                        <th>Harga</th>
                                        <th>Kuota</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tickets as $ticket): ?>
                                        <?php
                                        $ticketStatus = effective_ticket_status($ticket);
                                        $isEditingTicket = (int) ($ticketSidebarForm['ticket_id'] ?? 0) === (int) $ticket['ticket_id'];
                                        ?>
                                        <tr class="<?= $isEditingTicket ? 'is-selected' : '' ?>">
                                            <td>
                                                <strong><?= e($ticket['flight_code']) ?></strong>
                                                <div class="table-muted"><?= e($ticket['airline_name']) ?></div>
                                            </td>
                                            <td><?= e($ticket['origin_city'] . ' - ' . $ticket['destination_city']) ?></td>
                                            <td><?= e($ticket['seat_class']) ?></td>
                                            <td>
                                                <strong><?= e(format_datetime($ticket['departure_time'])) ?></strong>
                                                <div class="table-muted"><?= e(format_datetime($ticket['arrival_time'])) ?></div>
                                            </td>
                                            <td><?= e(format_currency($ticket['price'])) ?></td>
                                            <td><?= e((string) $ticket['quota']) ?></td>
                                            <td><span class="badge-soft <?= e(status_badge_class($ticketStatus)) ?>"><?= e($ticketStatus) ?></span></td>
                                            <td class="text-end">
                                                <div class="table-actions">
                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-outline-secondary"
                                                        data-ticket-edit-trigger
                                                        data-ticket-id="<?= e((string) $ticket['ticket_id']) ?>"
                                                        data-ticket-flight-code="<?= e($ticket['flight_code']) ?>"
                                                        data-ticket-airline-name="<?= e($ticket['airline_name']) ?>"
                                                        data-ticket-origin-city="<?= e($ticket['origin_city']) ?>"
                                                        data-ticket-destination-city="<?= e($ticket['destination_city']) ?>"
                                                        data-ticket-departure-time="<?= e(format_datetime_local_input($ticket['departure_time'])) ?>"
                                                        data-ticket-arrival-time="<?= e(format_datetime_local_input($ticket['arrival_time'])) ?>"
                                                        data-ticket-seat-class="<?= e($ticket['seat_class']) ?>"
                                                        data-ticket-price="<?= e((string) $ticket['price']) ?>"
                                                        data-ticket-quota="<?= e((string) $ticket['quota']) ?>"
                                                        data-ticket-status="<?= e($ticketStatus) ?>"
                                                        data-ticket-route="<?= e($ticket['origin_city'] . ' - ' . $ticket['destination_city']) ?>"
                                                    >
                                                        <i class="bi bi-pencil-square"></i>
                                                        Edit
                                                    </button>
                                                    <form method="post" data-delete-ticket-form data-ticket-label="<?= e($ticket['flight_code']) ?>">
                                                        <?= csrf_input() ?>
                                                        <input type="hidden" name="action" value="delete_ticket">
                                                        <input type="hidden" name="ticket_id" value="<?= e((string) $ticket['ticket_id']) ?>">
                                                        <input type="hidden" name="redirect_to" value="<?= e(current_full_path()) ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                                            <i class="bi bi-trash3"></i>
                                                            Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ($tickets === []): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">Belum ada tiket yang terdaftar.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </article>
                </div>

                <aside class="glass-panel admin-workspace__sidebar" data-ticket-sidebar <?= $ticketSidebarOpen ? '' : 'hidden' ?>>
                    <div class="panel-heading panel-heading--sidebar">
                        <div>
                            <span class="sidebar-eyebrow" data-ticket-sidebar-eyebrow>Edit tiket</span>
                            <h2 data-ticket-sidebar-title>Perbarui data tiket</h2>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-sidebar-close>
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="sidebar-summary" data-ticket-sidebar-summary <?= $ticketSidebarTicket !== null ? '' : 'hidden' ?>>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Flight</span>
                            <strong data-ticket-summary-code><?= e($ticketSidebarTicket['flight_code'] ?? '-') ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Rute</span>
                            <strong data-ticket-summary-route><?= e($ticketSidebarTicket === null ? '-' : ($ticketSidebarTicket['origin_city'] . ' - ' . $ticketSidebarTicket['destination_city'])) ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Status</span>
                            <strong>
                                <span class="badge-soft <?= e($ticketSidebarStatus === '' ? 'badge-soft-info' : status_badge_class($ticketSidebarStatus)) ?>" data-ticket-summary-status>
                                    <?= e($ticketSidebarStatus === '' ? 'Draft' : $ticketSidebarStatus) ?>
                                </span>
                            </strong>
                        </div>
                    </div>

                    <form method="post" class="row g-3">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="update_ticket">
                        <input type="hidden" name="ticket_id" value="<?= e((string) ($ticketSidebarForm['ticket_id'] ?? '')) ?>" data-ticket-form-ticket-id>
                        <input type="hidden" name="redirect_to" value="<?= e(current_full_path()) ?>">

                        <div class="col-md-6">
                            <label class="form-label">Kode penerbangan</label>
                            <input type="text" name="flight_code" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['flight_code'] ?? '')) ?>" required data-ticket-input="flight_code">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Maskapai</label>
                            <input type="text" name="airline_name" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['airline_name'] ?? '')) ?>" required data-ticket-input="airline_name">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kota asal</label>
                            <input type="text" name="origin_city" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['origin_city'] ?? '')) ?>" required data-ticket-input="origin_city">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kota tujuan</label>
                            <input type="text" name="destination_city" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['destination_city'] ?? '')) ?>" required data-ticket-input="destination_city">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Waktu berangkat</label>
                            <input type="datetime-local" name="departure_time" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['departure_time'] ?? '')) ?>" required data-ticket-input="departure_time">
                        </div>
                        <div class="col-md-6">
                            <div class="form-label-row">
                                <label class="form-label">Waktu tiba</label>
                                <?= hint_icon('Waktu tiba harus lebih besar daripada waktu berangkat.') ?>
                            </div>
                            <input type="datetime-local" name="arrival_time" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['arrival_time'] ?? '')) ?>" required data-ticket-input="arrival_time">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kelas</label>
                            <select name="seat_class" class="form-select form-control-custom" required data-ticket-input="seat_class">
                                <option value="">Pilih kelas</option>
                                <option value="ECONOMY" <?= selected((string) ($ticketSidebarForm['seat_class'] ?? ''), 'ECONOMY') ?>>Economy</option>
                                <option value="BUSINESS" <?= selected((string) ($ticketSidebarForm['seat_class'] ?? ''), 'BUSINESS') ?>>Business</option>
                                <option value="FIRST" <?= selected((string) ($ticketSidebarForm['seat_class'] ?? ''), 'FIRST') ?>>First</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Harga</label>
                            <input type="number" name="price" min="0" step="1000" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['price'] ?? '')) ?>" required data-ticket-input="price">
                        </div>
                        <div class="col-md-4">
                            <div class="form-label-row">
                                <label class="form-label">Kuota</label>
                                <?= hint_icon('Jumlah kursi yang tersedia untuk dijual setelah data tiket diperbarui.') ?>
                            </div>
                            <input type="number" name="quota" min="0" step="1" class="form-control form-control-custom" value="<?= e((string) ($ticketSidebarForm['quota'] ?? '')) ?>" required data-ticket-input="quota">
                        </div>
                        <div class="col-12 sidebar-form-actions">
                            <button type="submit" class="btn btn-cta flex-grow-1">
                                <i class="bi bi-save-fill"></i>
                                <span>Simpan perubahan</span>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-sidebar-close>Tutup</button>
                        </div>
                    </form>
                </aside>
            </section>
        <?php else: ?>
            <?php
            $confirmationSidebarOpen = (bool) ($confirmationSidebar['isOpen'] ?? false);
            $selectedTransaction = $confirmationSidebar['transaction'] ?? null;
            $confirmationForm = $confirmationSidebar['form'] ?? [];
            $selectedProofUrl = $selectedTransaction === null ? null : upload_public_url($selectedTransaction['payment_proof'] ?? null);
            ?>
            <section class="admin-workspace <?= $confirmationSidebarOpen ? 'is-sidebar-open' : '' ?>" data-sidebar-shell data-confirmation-workspace>
                <article class="glass-panel admin-workspace__main">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Konfirmasi transaksi</h2>
                            <?= hint_icon('Klik salah satu transaksi pada tabel untuk membuka form keputusan di sidebar kanan. Keputusan admin akan mengubah status transaksi dan status order terkait.') ?>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-darkless align-middle">
                            <thead>
                                <tr>
                                    <th>Transaksi</th>
                                    <th>Customer</th>
                                    <th>Order</th>
                                    <th>Metode</th>
                                    <th>Nominal</th>
                                    <th>Bukti</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingTransactions as $transaction): ?>
                                    <?php
                                    $proofUrl = upload_public_url($transaction['payment_proof']);
                                    $isSelectedTransaction = $selectedTransaction !== null
                                        && (int) $selectedTransaction['transaction_id'] === (int) $transaction['transaction_id'];
                                    ?>
                                    <tr
                                        class="table-selectable-row <?= $isSelectedTransaction ? 'is-selected' : '' ?>"
                                        tabindex="0"
                                        role="button"
                                        data-confirmation-row
                                        data-transaction-id="<?= e((string) $transaction['transaction_id']) ?>"
                                        data-transaction-code="<?= e($transaction['transaction_code']) ?>"
                                        data-customer-name="<?= e($transaction['customer_name']) ?>"
                                        data-flight-code="<?= e($transaction['flight_code']) ?>"
                                        data-order-code="<?= e($transaction['order_code']) ?>"
                                        data-route="<?= e($transaction['origin_city'] . ' - ' . $transaction['destination_city']) ?>"
                                        data-payment-method="<?= e($transaction['payment_method']) ?>"
                                        data-amount="<?= e(format_currency($transaction['amount'])) ?>"
                                        data-payment-date="<?= e(format_datetime($transaction['payment_date'])) ?>"
                                        data-proof-url="<?= e((string) ($proofUrl ?? '')) ?>"
                                    >
                                        <td>
                                            <strong><?= e($transaction['transaction_code']) ?></strong>
                                            <div class="table-muted"><?= e(format_datetime($transaction['payment_date'])) ?></div>
                                        </td>
                                        <td>
                                            <strong><?= e($transaction['customer_name']) ?></strong>
                                            <div class="table-muted"><?= e($transaction['flight_code']) ?></div>
                                        </td>
                                        <td>
                                            <strong><?= e($transaction['order_code']) ?></strong>
                                            <div class="table-muted"><?= e($transaction['origin_city'] . ' - ' . $transaction['destination_city']) ?></div>
                                        </td>
                                        <td><?= e($transaction['payment_method']) ?></td>
                                        <td><?= e(format_currency($transaction['amount'])) ?></td>
                                        <td>
                                            <?php if ($proofUrl !== null): ?>
                                                <a href="<?= e((string) $proofUrl) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" rel="noreferrer">
                                                    <i class="bi bi-image"></i>
                                                    Lihat
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Tidak ada</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($pendingTransactions === []): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">Tidak ada transaksi yang perlu dikonfirmasi.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>

                <aside class="glass-panel admin-workspace__sidebar" data-confirmation-sidebar <?= $confirmationSidebarOpen ? '' : 'hidden' ?>>
                    <div class="panel-heading panel-heading--sidebar">
                        <div>
                            <span class="sidebar-eyebrow">Keputusan admin</span>
                            <h2>Tinjau transaksi</h2>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-sidebar-close>
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>

                    <div class="sidebar-summary">
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Transaksi</span>
                            <strong data-confirmation-code><?= e($selectedTransaction['transaction_code'] ?? '-') ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Customer</span>
                            <strong data-confirmation-customer><?= e($selectedTransaction['customer_name'] ?? '-') ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Order</span>
                            <strong data-confirmation-order><?= e($selectedTransaction['order_code'] ?? '-') ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Rute</span>
                            <strong data-confirmation-route><?= e($selectedTransaction === null ? '-' : ($selectedTransaction['origin_city'] . ' - ' . $selectedTransaction['destination_city'])) ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Metode</span>
                            <strong data-confirmation-method><?= e($selectedTransaction['payment_method'] ?? '-') ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Nominal</span>
                            <strong data-confirmation-amount><?= e($selectedTransaction === null ? '-' : format_currency($selectedTransaction['amount'])) ?></strong>
                        </div>
                        <div class="sidebar-summary__item">
                            <span class="sidebar-summary__label">Tanggal bayar</span>
                            <strong data-confirmation-date><?= e($selectedTransaction === null ? '-' : format_datetime($selectedTransaction['payment_date'])) ?></strong>
                        </div>
                    </div>

                    <a
                        href="<?= e((string) ($selectedProofUrl ?? '#')) ?>"
                        target="_blank"
                        rel="noreferrer"
                        class="btn btn-outline-secondary sidebar-proof-link"
                        data-confirmation-proof
                        <?= $selectedProofUrl !== null ? '' : 'hidden' ?>
                    >
                        <i class="bi bi-image"></i>
                        Lihat bukti pembayaran
                    </a>

                    <form method="post" class="row g-3" data-confirmation-form>
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="confirm_transaction">
                        <input type="hidden" name="transaction_id" value="<?= e((string) ($confirmationForm['transaction_id'] ?? '')) ?>" data-confirmation-id>
                        <input type="hidden" name="redirect_to" value="<?= e(current_full_path()) ?>">

                        <div class="col-12">
                            <label class="form-label">Keputusan</label>
                            <select name="confirmation_status" class="form-select form-control-custom" required data-confirmation-status>
                                <option value="">Pilih aksi</option>
                                <option value="CONFIRMED" <?= selected((string) ($confirmationForm['confirmation_status'] ?? ''), 'CONFIRMED') ?>>Konfirmasi</option>
                                <option value="REJECTED" <?= selected((string) ($confirmationForm['confirmation_status'] ?? ''), 'REJECTED') ?>>Tolak</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-label-row">
                                <label class="form-label mb-1">Catatan admin</label>
                                <?= hint_icon('Catatan ini disimpan bersama hasil konfirmasi transaksi.') ?>
                            </div>
                            <textarea name="confirmation_note" rows="4" class="form-control form-control-custom" placeholder="Opsional" data-confirmation-note><?= e((string) ($confirmationForm['confirmation_note'] ?? '')) ?></textarea>
                        </div>
                        <div class="col-12 sidebar-form-actions">
                            <button type="submit" class="btn btn-cta flex-grow-1">
                                <i class="bi bi-patch-check-fill"></i>
                                Simpan keputusan
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-sidebar-close>Tutup</button>
                        </div>
                    </form>
                </aside>
            </section>
        <?php endif; ?>
    </main>
</div>
