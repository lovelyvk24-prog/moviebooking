<?php
require_once __DIR__ . '/../includes/auth.php';

$cities = $pdo->query('SELECT DISTINCT city FROM theatres ORDER BY city')->fetchAll();
$selectedCity = $_GET['city'] ?? '';

if ($selectedCity) {
    $stmt = $pdo->prepare('SELECT * FROM theatres WHERE city = ? ORDER BY name');
    $stmt->execute([$selectedCity]);
} else {
    $stmt = $pdo->query('SELECT * FROM theatres ORDER BY city, name');
}
$theatres = $stmt->fetchAll();

render_header('Theatres');
?>
<h1 class="section-title" style="margin-top:0;">Theatres</h1>
<form class="filters" method="get">
    <select name="city">
        <option value="">All Cities</option>
        <?php foreach ($cities as $c): ?>
            <option value="<?= e($c['city']) ?>" <?= $selectedCity===$c['city']?'selected':'' ?>><?= e($c['city']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<div class="movie-grid">
<?php foreach ($theatres as $t): ?>
    <div class="movie-card" style="padding:18px;">
        <h3><?= e($t['name']) ?></h3>
        <p class="text-muted"><?= e($t['city']) ?></p>
        <p style="font-size:.9rem; margin-top:8px;"><?= e($t['address']) ?></p>
        <p class="text-muted mt"><?= (int)$t['total_screens'] ?> screens</p>
    </div>
<?php endforeach; ?>
</div>
<?php render_footer(); ?>
