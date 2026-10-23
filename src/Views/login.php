<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#102341">
    <title>Login - Daftar Hadir</title>
    <link rel="stylesheet" href="/assets/css/public.css">
</head>
<body class="login-page">
    <main class="login-card">
        <a class="login-brand" href="/" aria-label="Kembali ke beranda">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false"><path d="M7 3v2m10-2v2M4.5 9h15M6 5h12a1.5 1.5 0 0 1 1.5 1.5v12A1.5 1.5 0 0 1 18 20H6a1.5 1.5 0 0 1-1.5-1.5v-12A1.5 1.5 0 0 1 6 5Zm3 8 2 2 4-4"/></svg>
            </span>
            <span>E-Presensi</span>
        </a>
        <div class="login-heading">
            <h1>Selamat Datang</h1>
            <p>Silakan login untuk melanjutkan</p>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="login-error" role="alert">
                <?= htmlspecialchars($_SESSION['error']) ?>
                <?php unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <form class="login-form" action="/login" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-field">
                <label for="username">Username</label>
                <input id="username" type="text" name="username" autocomplete="username"
                    placeholder="Masukkan username" required>
            </div>

            <div class="form-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" autocomplete="current-password"
                    placeholder="Masukkan password" required>
            </div>

            <button class="login-button" type="submit">
                <span>Masuk Aplikasi</span>
                <span class="button-progress" aria-hidden="true"></span>
            </button>
            <p class="form-status" aria-live="polite"></p>
        </form>

        <footer class="login-footer">&copy; <?= date('Y') ?> Sistem Daftar Hadir</footer>
    </main>
    <script>
        document.querySelector('.login-form').addEventListener('submit', function () {
            const button = this.querySelector('.login-button');
            button.disabled = true;
            button.classList.add('is-loading');
            button.querySelector('span').textContent = 'Memproses...';
            this.querySelector('.form-status').textContent = 'Sedang memeriksa akun Anda.';
        });
    </script>
</body>
</html>
