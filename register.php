<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) { header('Location: ' . base_url('index.php')); exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($name === '' || strlen($name) > 100) $error = 'Name is required (max 100 chars).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Valid email required.';
    elseif (strlen($pass) < 6) $error = 'Password must be at least 6 characters.';
    else {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) { $error = 'Email already registered.'; }
        else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,"user")');
            $ins->execute([$name, $email, $hash]);
            $user = ['id'=>$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>'user'];
            login_user($user);
            header('Location: ' . base_url('index.php')); exit;
        }
    }
}
render_header('Sign up');
?>
<div class="form-card">
    <h1>Create your account</h1>
    <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="form-group"><label>Name</label><input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="form-group"><label>Password (min 6 chars)</label><input type="password" name="password" required minlength="6"></div>
        <button class="btn btn-primary btn-block">Create account</button>
        <p class="form-link">Already have an account? <a href="<?= e(base_url('login.php')) ?>">Login</a></p>
    </form>
</div>
<?php render_footer(); ?>
