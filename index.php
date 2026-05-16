<?php
require_once __DIR__ . '/includes/auth.php';

$genre    = trim($_GET['genre'] ?? '');
$language = trim($_GET['language'] ?? '');
$city     = trim($_GET['city'] ?? '');
$q        = trim($_GET['q'] ?? '');

$where = ["status IN ('now_showing','coming_soon')"];
$params = [];
if ($genre !== '')    { $where[] = 'genre = ?';    $params[] = $genre; }
if ($language !== '') { $where[] = 'language = ?'; $params[] = $language; }
if ($q !== '')        { $where[] = '(title LIKE ? OR description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }

if ($city !== '') {
    // limit to movies that have showtimes in chosen city
    $where[] = 'id IN (SELECT s.movie_id FROM showtimes s JOIN screens sc ON sc.id=s.screen_id JOIN theatres t ON t.id=sc.theatre_id WHERE t.city = ?)';
    $params[] = $city;
}

$sql = 'SELECT * FROM movies WHERE ' . implode(' AND ', $where) . ' ORDER BY status DESC, release_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll();

$genres    = $pdo->query('SELECT DISTINCT genre FROM movies WHERE genre IS NOT NULL ORDER BY genre')->fetchAll();
$languages = $pdo->query('SELECT DISTINCT language FROM movies WHERE language IS NOT NULL ORDER BY language')->fetchAll();
$cities    = $pdo->query('SELECT DISTINCT city FROM theatres ORDER BY city')->fetchAll();

$featured  = $pdo->query("SELECT * FROM movies WHERE status='now_showing' ORDER BY rating DESC LIMIT 1")->fetch();

render_header('Movies');
?>
<?php if ($featured): ?>
<section class="hero">
    <span class="badge badge-success">NOW SHOWING</span>
    <h1><?= e($featured['title']) ?></h1>
    <p><?= e($featured['description']) ?></p>
    <a href="<?= e(base_url('user/movie.php?id=' . $featured['id'])) ?>" class="btn btn-primary">Book Tickets</a>
</section>
<?php endif; ?>

<form class="filters" method="get">
    <input type="text" name="q" placeholder="Search movies..." value="<?= e($q) ?>">
    <select name="genre">
        <option value="">All Genres</option>
        <?php foreach ($genres as $g): ?>
            <option value="<?= e($g['genre']) ?>" <?= $genre===$g['genre']?'selected':'' ?>><?= e($g['genre']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="language">
        <option value="">All Languages</option>
        <?php foreach ($languages as $l): ?>
            <option value="<?= e($l['language']) ?>" <?= $language===$l['language']?'selected':'' ?>><?= e($l['language']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="city">
        <option value="">All Cities</option>
        <?php foreach ($cities as $c): ?>
            <option value="<?= e($c['city']) ?>" <?= $city===$c['city']?'selected':'' ?>><?= e($c['city']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-ghost">Reset</a>
</form>

<h2 class="section-title">All Movies (<?= count($movies) ?>)</h2>
<?php if (!$movies): ?>
    <div class="empty-state">No movies match your filters.</div>
<?php else: ?>
<div class="movie-grid">
<?php foreach ($movies as $m): ?>
    <a class="movie-card" href="<?= e(base_url('user/movie.php?id=' . $m['id'])) ?>">
        <img class="poster" src="<?= e(base_url($m['poster_url'])) ?>" alt="<?= e($m['title']) ?> poster">
        <div class="info">
            <h3><?= e($m['title']) ?></h3>
            <div class="meta">
                <span><?= e($m['genre']) ?> · <?= e($m['language']) ?></span>
                <span class="star">★ <?= number_format((float)$m['rating'], 1) ?></span>
            </div>
            <?php if ($m['status'] === 'coming_soon'): ?>
                <span class="badge mt">Coming Soon</span>
            <?php endif; ?>
        </div>
    </a>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php render_footer(); ?>
