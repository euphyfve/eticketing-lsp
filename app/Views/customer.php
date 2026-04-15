<?php
declare(strict_types=1);
?>
<div class="dashboard-shell">
    <aside class="sidebar-panel sidebar-panel--customer">
        <a href="<?= e(url('/index.php?section=catalog')) ?>" class="brand-lockup">
            <span class="brand-icon brand-icon--customer"><i class="bi bi-ticket-perforated-fill"></i></span>
            <div>
                <strong><?= e(config('app.name')) ?></strong>
                <small>Customer</small>
            </div>
        </a>

        <div class="user-card">
            <span class="role-badge role-badge--customer">CUSTOMER</span>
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
                    <div class="metric-icon metric-icon--customer">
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

        <?php if ($currentSection === 'catalog'): ?>
            <section class="panel-grid panel-grid--stack">
                <article class="glass-panel">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Filter tiket</h2>
                            <?= hint_icon('Gunakan filter untuk mempersempit daftar rute yang tersedia.') ?>
                        </div>
                    </div>

                    <form method="get" class="row g-3">
                        <input type="hidden" name="section" value="catalog">
                        <div class="col-md-4">
                            <label class="form-label">Kota asal</label>
                            <input type="text" name="origin" class="form-control form-control-custom" value="<?= e($filters['origin']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kota tujuan</label>
                            <input type="text" name="destination" class="form-control form-control-custom" value="<?= e($filters['destination']) ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kelas</label>
                            <select name="seat_class" class="form-select form-control-custom">
                                <option value="">Semua kelas</option>
                                <option value="ECONOMY" <?= selected($filters['seat_class'], 'ECONOMY') ?>>Economy</option>
                                <option value="BUSINESS" <?= selected($filters['seat_class'], 'BUSINESS') ?>>Business</option>
                                <option value="FIRST" <?= selected($filters['seat_class'], 'FIRST') ?>>First</option>
                            </select>
                        </div>
                        <div class="col-12 d-flex gap-2 flex-wrap">
                            <button type="submit" class="btn btn-cta">
                                <i class="bi bi-search"></i>
                                Terapkan
                            </button>
                            <a href="<?= e(url('/index.php?section=catalog')) ?>" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>
                </article>

                <article class="glass-panel">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Daftar tiket</h2>
                            <?= hint_icon('Hanya tiket dengan status AVAILABLE dan kuota di atas nol yang dapat dipesan.') ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-darkless align-middle">
                            <thead>
                                <tr>
                                    <th>Flight</th>
                                    <th>Rute</th>
                                    <th>Jadwal</th>
                                    <th>Kelas</th>
                                    <th>Harga</th>
                                    <th>Kuota</th>
                                    <th>Order</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($filteredTickets as $ticket): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($ticket['flight_code']) ?></strong>
                                            <div class="table-muted"><?= e($ticket['airline_name']) ?></div>
                                        </td>
                                        <td><?= e($ticket['origin_city'] . ' - ' . $ticket['destination_city']) ?></td>
                                        <td>
                                            <strong><?= e(format_datetime($ticket['departure_time'])) ?></strong>
                                            <div class="table-muted"><?= e(format_datetime($ticket['arrival_time'])) ?></div>
                                        </td>
                                        <td><?= e($ticket['seat_class']) ?></td>
                                        <td><?= e(format_currency($ticket['price'])) ?></td>
                                        <td><?= e((string) $ticket['quota']) ?></td>
                                        <td class="table-order-cell">
                                            <form method="post" class="row g-2">
                                                <?= csrf_input() ?>
                                                <input type="hidden" name="action" value="create_order">
                                                <input type="hidden" name="ticket_id" value="<?= e((string) $ticket['ticket_id']) ?>">
                                                <input type="hidden" name="redirect_to" value="<?= e(current_full_path()) ?>">
                                                <div class="col-5">
                                                    <input type="number" name="qty" min="1" max="<?= e((string) $ticket['quota']) ?>" value="1" class="form-control form-control-custom" required>
                                                </div>
                                                <div class="col-7 d-grid">
                                                    <button type="submit" class="btn btn-sm btn-cta">
                                                        <i class="bi bi-cart-check-fill"></i>
                                                        Pesan
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if ($filteredTickets === []): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-5">Tidak ada tiket yang cocok dengan filter.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
        <?php elseif ($currentSection === 'orders'): ?>
            <section class="glass-panel">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Riwayat order</h2>
                            <?= hint_icon('Order dengan status ORDERED dapat dilanjutkan ke pembayaran. Order dengan transaksi ditolak akan berubah menjadi REJECTED.') ?>
                        </div>
                    </div>
                <div class="table-responsive">
                    <table class="table table-darkless align-middle">
                        <thead>
                            <tr>
                                <th>Kode order</th>
                                <th>Penerbangan</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Waktu order</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><?= e($order['order_code']) ?></td>
                                    <td>
                                        <strong><?= e($order['flight_code']) ?></strong>
                                        <div class="table-muted"><?= e($order['origin_city'] . ' - ' . $order['destination_city']) ?></div>
                                    </td>
                                    <td><?= e((string) $order['qty']) ?></td>
                                    <td><?= e(format_currency($order['total_price'])) ?></td>
                                    <td><span class="badge-soft <?= e(status_badge_class($order['order_status'])) ?>"><?= e($order['order_status']) ?></span></td>
                                    <td><?= e(format_datetime($order['ordered_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($orders === []): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">Belum ada order.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php else: ?>
            <section class="panel-grid panel-grid--stack">
                <article class="glass-panel">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Tambah transaksi</h2>
                            <?= hint_icon('Order yang dapat dipilih hanya order dengan status ORDERED.') ?>
                        </div>
                    </div>

                    <form method="post" enctype="multipart/form-data" class="row g-3">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="create_transaction">
                        <input type="hidden" name="redirect_to" value="<?= e(current_full_path()) ?>">

                        <div class="col-12">
                            <div class="form-label-row">
                                <label class="form-label">Order</label>
                                <?= hint_icon('Setelah transaksi dikirim, status order berubah menjadi PENDING sampai diproses admin. Jika ditolak admin, order akan menjadi REJECTED.') ?>
                            </div>
                            <select name="order_id" class="form-select form-control-custom" required>
                                <option value="">Pilih order</option>
                                <?php foreach ($payableOrders as $order): ?>
                                    <option value="<?= e((string) $order['order_id']) ?>">
                                        <?= e($order['order_code'] . ' | ' . $order['flight_code'] . ' | ' . format_currency($order['total_price'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Metode pembayaran</label>
                            <select name="payment_method" class="form-select form-control-custom" required>
                                <option value="">Pilih metode</option>
                                <option value="TRANSFER">Transfer</option>
                                <option value="EWALLET">E-Wallet</option>
                                <option value="CREDIT_CARD">Credit Card</option>
                                <option value="VIRTUAL_ACCOUNT">Virtual Account</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-label-row">
                                <label class="form-label">Bukti pembayaran</label>
                                <?= hint_icon('Format yang didukung: JPG, PNG, WEBP, PDF. Batas ukuran 5 MB.') ?>
                            </div>
                            <input type="file" name="payment_proof" class="form-control form-control-custom" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-cta" <?= $payableOrders === [] ? 'disabled' : '' ?>>
                                <i class="bi bi-credit-card-2-front-fill"></i>
                                Kirim
                            </button>
                        </div>
                    </form>
                </article>

                <article class="glass-panel">
                    <div class="panel-heading">
                        <div class="heading-inline">
                            <h2>Riwayat transaksi</h2>
                            <?= hint_icon('Status transaksi akan berubah menjadi CONFIRMED atau REJECTED setelah diproses admin.') ?>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-darkless align-middle">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Order</th>
                                    <th>Metode</th>
                                    <th>Nominal</th>
                                    <th>Status</th>
                                    <th>Bukti</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $transaction): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($transaction['transaction_code']) ?></strong>
                                            <div class="table-muted"><?= e(format_datetime($transaction['payment_date'])) ?></div>
                                        </td>
                                        <td><?= e((string) $transaction['order_id']) ?></td>
                                        <td><?= e($transaction['payment_method']) ?></td>
                                        <td><?= e(format_currency($transaction['amount'])) ?></td>
                                        <td><span class="badge-soft <?= e(status_badge_class($transaction['payment_status'])) ?>"><?= e($transaction['payment_status']) ?></span></td>
                                        <td>
                                            <?php if (upload_public_url($transaction['payment_proof']) !== null): ?>
                                                <a href="<?= e((string) upload_public_url($transaction['payment_proof'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-link-45deg"></i>
                                                    Buka
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Tidak ada</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if ($transactions === []): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-5">Belum ada transaksi.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            </section>
        <?php endif; ?>
    </main>
</div>
