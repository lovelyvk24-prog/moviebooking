<?php
// /includes/helpers.php

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function base_url($path = '') {
    // Determine base URL based on script location.
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Project folder: assumes /cinemabook/ under htdocs
    $script = $_SERVER['SCRIPT_NAME'];
    // strip filename and any /admin or /user subfolder
    $dir = str_replace('\\', '/', dirname($script));
    if (preg_match('#(.*?/cinemabook)(/|$)#', $dir, $m)) {
        $base = $m[1];
    } else {
        // fallback: walk up if inside admin/user
        $base = preg_replace('#/(admin|user)$#', '', $dir);
    }
    return $scheme . '://' . $host . rtrim($base, '/') . '/' . ltrim($path, '/');
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf() {
    $t = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

function flash_set($key, $msg) { $_SESSION['flash'][$key] = $msg; }
function flash_get($key) {
    if (!empty($_SESSION['flash'][$key])) {
        $m = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $m;
    }
    return null;
}

function gen_booking_ref() {
    return strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
}

function purge_expired_holds(PDO $pdo) {
    $pdo->exec("DELETE FROM temp_holds WHERE expires_at < NOW()");
}

function fmt_money($n) { return '₹' . number_format((float)$n, 2); }

function render_header($title = 'CinemaBook') {
    $u = current_user();
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> — CinemaBook</title>
        <meta name="base-url" content="<?= e(base_url('')) ?>">
        <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
    </head>
    <body>
        <header class="site-header">
            <div class="container nav">
                <a href="<?= e(base_url('index.php')) ?>" class="brand">🎬 Cinema<span>Book</span></a>
                <nav class="nav-links">
                    <a href="<?= e(base_url('index.php')) ?>">Movies</a>
                    <a href="<?= e(base_url('user/theatres.php')) ?>">Theatres</a>
                    <?php if ($u): ?>
                        <a href="<?= e(base_url('user/my_bookings.php')) ?>">My Bookings</a>
                        <?php if ($u['role'] === 'admin'): ?>
                            <a href="<?= e(base_url('admin/index.php')) ?>" class="badge badge-admin">Admin</a>
                        <?php endif; ?>
                        <a href="<?= e(base_url('logout.php')) ?>" class="btn btn-ghost">Logout (<?= e($u['name']) ?>)</a>
                    <?php else: ?>
                        <a href="<?= e(base_url('login.php')) ?>">Login</a>
                        <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary">Sign Up</a>
                    <?php endif; ?>
                </nav>
            </div>
        </header>
        <main class="container main-content">
    <?php
}

function render_footer() {
    ?>
        </main>
        <footer class="site-footer">
            <div class="container">
                <p>© <?= date('Y') ?> CinemaBook. Built with PHP &amp; MySQL.</p>
            </div>
        </footer>
        <script src="<?= e(base_url('assets/js/voice.js')) ?>" defer></script>
    </body>
    </html>
    <?php
}
