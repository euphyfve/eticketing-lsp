<?php
declare(strict_types=1);

$authMode = (string) old('auth_mode', 'login');
$isRegister = $authMode === 'register';
?>
<main class="auth-shell">
    <section class="auth-media">
        <img src="<?= e(asset('/assets/images/login.jpg')) ?>" alt="Pesawat di langit" class="auth-media__image">
        <div class="auth-media__overlay">
            <div class="auth-media__brand">
                <span class="brand-icon"><i class="bi bi-airplane-engines-fill"></i></span>
                <div>
                    <strong><?= e(config('app.name')) ?></strong>
                    <small>E-Ticketing Pesawat</small>
                </div>
            </div>
        </div>
    </section>

    <section class="auth-card auth-card--compact">
        <header class="auth-heading">
            <div class="auth-brand auth-brand--inline">
                <span class="brand-icon"><i class="bi bi-airplane-engines-fill"></i></span>
                <div>
                    <strong><?= e(config('app.name')) ?></strong>
                    <small>Akses akun aplikasi</small>
                </div>
            </div>
        </header>

        <ul class="nav nav-pills auth-tabs" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
                <button
                    class="nav-link w-100 <?= $isRegister ? '' : 'active' ?>"
                    id="login-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#login-pane"
                    type="button"
                    role="tab"
                    aria-controls="login-pane"
                    aria-selected="<?= $isRegister ? 'false' : 'true' ?>"
                >
                    Login
                </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
                <button
                    class="nav-link w-100 <?= $isRegister ? 'active' : '' ?>"
                    id="register-tab"
                    data-bs-toggle="tab"
                    data-bs-target="#register-pane"
                    type="button"
                    role="tab"
                    aria-controls="register-pane"
                    aria-selected="<?= $isRegister ? 'true' : 'false' ?>"
                >
                    Register
                </button>
            </li>
        </ul>

        <div class="tab-content auth-tab-content">
            <section
                class="tab-pane fade <?= $isRegister ? '' : 'show active' ?>"
                id="login-pane"
                role="tabpanel"
                aria-labelledby="login-tab"
                tabindex="0"
            >
                <form method="post" class="row g-3">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="login">

                    <div class="col-12">
                        <label for="login_email" class="form-label">Email</label>
                        <input
                            id="login_email"
                            name="login_email"
                            type="email"
                            class="form-control form-control-lg form-control-custom"
                            placeholder="nama@domain.com"
                            value="<?= e((string) old('login_email')) ?>"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label for="login_password" class="form-label">Password</label>
                        <input
                            id="login_password"
                            name="login_password"
                            type="password"
                            class="form-control form-control-lg form-control-custom"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <div class="col-12 d-grid">
                        <button type="submit" class="btn btn-cta btn-lg">
                            <i class="bi bi-box-arrow-in-right"></i>
                            Login
                        </button>
                    </div>
                </form>
            </section>

            <section
                class="tab-pane fade <?= $isRegister ? 'show active' : '' ?>"
                id="register-pane"
                role="tabpanel"
                aria-labelledby="register-tab"
                tabindex="0"
            >
                <form method="post" class="row g-3">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="register">

                    <div class="col-12">
                        <label for="register_full_name" class="form-label">Nama lengkap</label>
                        <input
                            id="register_full_name"
                            name="register_full_name"
                            type="text"
                            class="form-control form-control-custom"
                            value="<?= e((string) old('register_full_name')) ?>"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label for="register_email" class="form-label">Email</label>
                        <input
                            id="register_email"
                            name="register_email"
                            type="email"
                            class="form-control form-control-custom"
                            value="<?= e((string) old('register_email')) ?>"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <div class="form-label-row">
                            <label for="register_phone" class="form-label mb-0">No. telepon</label>
                            <?= hint_icon('Opsional. Gunakan nomor yang aktif untuk kebutuhan kontak transaksi.') ?>
                        </div>
                        <input
                            id="register_phone"
                            name="register_phone"
                            type="text"
                            class="form-control form-control-custom"
                            value="<?= e((string) old('register_phone')) ?>"
                            autocomplete="tel"
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="register_password" class="form-label">Password</label>
                        <input
                            id="register_password"
                            name="register_password"
                            type="password"
                            class="form-control form-control-custom"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="register_password_confirmation" class="form-label">Konfirmasi password</label>
                        <input
                            id="register_password_confirmation"
                            name="register_password_confirmation"
                            type="password"
                            class="form-control form-control-custom"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <div class="col-12 d-grid">
                        <button type="submit" class="btn btn-cta btn-lg">
                            <i class="bi bi-person-plus-fill"></i>
                            Register
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </section>
</main>
