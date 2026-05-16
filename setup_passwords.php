<?php
// setup_passwords.php — one-time helper to (re)set the demo accounts' passwords.
// Visit this page ONCE in your browser after importing schema.sql, then DELETE this file.
require_once __DIR__ . '/includes/db.php';

$accounts = [
    ['admin@cinemabook.com', 'admin123', 'admin'],
    ['user@cinemabook.com',  'user123',  'user'],
];
foreach ($accounts as [$email, $pass, $role]) {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email=?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $pdo->prepare('UPDATE users SET password_hash=?, role=? WHERE email=?')->execute([$hash, $role, $email]);
        echo "Updated $email ($role) → password: $pass<br>";
    } else {
        $pdo->prepare('INSERT INTO users (name,email,password_hash,role) VALUES (?,?,?,?)')
            ->execute([ucfirst($role), $email, $hash, $role]);
        echo "Created $email ($role) → password: $pass<br>";
    }
}
echo '<p><strong>Done.</strong> Now DELETE this file (setup_passwords.php) for safety.</p>';
echo '<p><a href="index.php">Go to homepage</a></p>';
