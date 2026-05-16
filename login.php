<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) { header('Location: ' . base_url('index.php')); exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
        $error = 'Please enter a valid email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($pass, $user['password_hash'])) {
            login_user($user);
            header('Location: ' . base_url('index.php'));
            exit;
        }
        $error = 'Invalid email or password.';
    }
}
render_header('Login');
?>
<div class="form-card">
    <h1>Welcome back</h1>
    <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Login</button>
        <p class="form-link">No account? <a href="<?= e(base_url('register.php')) ?>">Sign up</a></p>
    </form>
</div>
<?php render_footer(); ?>
