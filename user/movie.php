<?php
require_once __DIR__ . '/../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
$movie = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM movies WHERE id = ?');
    $stmt->execute([$id]);
    $movie = $stmt->fetch();
}
if (!$movie) { http_response_code(404); render_header('Not found'); echo '<div class="empty-state">Movie not found.</div>'; render_footer(); exit; }

// upcoming showtimes (today onwards), grouped by date+theatre
$st = $pdo->prepare("SELECT s.*, sc.screen_name, sc.id AS screen_id, t.name AS theatre_name, t.city,
    (SELECT COUNT(*) FROM seats WHERE screen_id = sc.id) AS total_seats,
    (SELECT COUNT(*) FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.showtime_id = s.id AND b.status='confirmed') AS booked_seats
    FROM showtimes s
    JOIN screens sc ON sc.id = s.screen_id
    JOIN theatres t ON t.id = sc.theatre_id
    WHERE s.movie_id = ? AND CONCAT(s.show_date,' ',s.show_time) >= NOW()
    ORDER BY s.show_date, s.show_time");
$st->execute([$id]);
$shows = $st->fetchAll();

// Group
$grouped = [];
foreach ($shows as $s) {
    $grouped[$s['show_date']][$s['theatre_name'] . ' (' . $s['city'] . ')'][] = $s;
}

// Reviews
$rev = $pdo->prepare('SELECT r.*, u.name FROM reviews r JOIN users u ON u.id=r.user_id WHERE r.movie_id=? AND r.approved=1 ORDER BY r.created_at DESC LIMIT 20');
$rev->execute([$id]);
$reviews = $rev->fetchAll();
$agg = $pdo->prepare('SELECT AVG(rating) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE movie_id=? AND approved=1');
$agg->execute([$id]);
$aggr = $agg->fetch();

// can the current user post a review? (must have a confirmed booking for this movie)
$canReview = false; $alreadyReviewed = false;
$u = current_user();
if ($u) {
    $c = $pdo->prepare('SELECT 1 FROM bookings b JOIN showtimes s ON s.id=b.showtime_id WHERE b.user_id=? AND s.movie_id=? AND b.status="confirmed" LIMIT 1');
    $c->execute([$u['id'], $id]);
    $canReview = (bool)$c->fetch();
    $r = $pdo->prepare('SELECT 1 FROM reviews WHERE user_id=? AND movie_id=?');
    $r->execute([$u['id'], $id]);
    $alreadyReviewed = (bool)$r->fetch();
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    require_login();
    verify_csrf();
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if (!$canReview) { flash_set('err', 'You can review only after booking.'); }
    elseif ($alreadyReviewed) { flash_set('err', 'You have already reviewed this movie.'); }
    elseif ($rating < 1 || $rating > 5) { flash_set('err', 'Pick 1–5 stars.'); }
    elseif (strlen($comment) > 1000) { flash_set('err', 'Comment too long.'); }
    else {
        $ins = $pdo->prepare('INSERT INTO reviews (user_id, movie_id, rating, comment) VALUES (?,?,?,?)');
        $ins->execute([$u['id'], $id, $rating, $comment]);
        // refresh aggregate
        $upd = $pdo->prepare('UPDATE movies SET rating = (SELECT AVG(rating) FROM reviews WHERE movie_id=? AND approved=1) WHERE id=?');
        $upd->execute([$id, $id]);
        flash_set('ok', 'Review submitted!');
    }
    header('Location: ' . base_url('user/movie.php?id=' . $id)); exit;
}

render_header($movie['title']);
?>
<?php if ($m = flash_get('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
<?php if ($m = flash_get('err')): ?><div class="alert alert-error"><?= e($m) ?></div><?php endif; ?>

<section class="movie-detail">
    <img class="poster-big" src="<?= e(base_url($movie['poster_url'])) ?>" alt="<?= e($movie['title']) ?>">
    <div>
        <h1><?= e($movie['title']) ?></h1>
        <div class="meta-row">
            <span class="badge"><?= e($movie['genre']) ?></span>
            <span class="badge"><?= e($movie['language']) ?></span>
            <span class="badge"><?= (int)$movie['duration_mins'] ?> mins</span>
            <span class="badge">Released <?= e($movie['release_date']) ?></span>
        </div>
        <div class="meta-row">
            <span class="stars-display">★ <?= number_format((float)($aggr['avg_r'] ?: $movie['rating']), 1) ?></span>
            <span class="text-muted">(<?= (int)$aggr['cnt'] ?> reviews)</span>
        </div>
        <p data-voice-description><?= nl2br(e($movie["description"])) ?></p>
        <?php if (!empty($movie['trailer_url'])): ?>
            <div class="trailer"><iframe src="<?= e($movie['trailer_url']) ?>" allowfullscreen></iframe></div>
        <?php endif; ?>
    </div>
</section>

<h2 class="section-title">Showtimes</h2>
<?php if (!$grouped): ?>
    <div class="empty-state">No upcoming showtimes available.</div>
<?php else: foreach ($grouped as $date => $byTheatre): ?>
    <h3 style="margin: 16px 0 8px;"><?= e(date('l, M j, Y', strtotime($date))) ?></h3>
    <?php foreach ($byTheatre as $tname => $list): ?>
        <div style="background:var(--bg-elev); padding:14px; border-radius:8px; border:1px solid var(--border); margin-bottom:10px;">
            <strong><?= e($tname) ?></strong>
            <div class="showtime-list">
            <?php foreach ($list as $s): $left = $s['total_seats'] - $s['booked_seats']; ?>
                <a class="showtime-pill" href="<?= e(base_url('user/seats.php?showtime_id=' . $s['id'])) ?>">
                    <span class="time"><?= e(date('g:i A', strtotime($s['show_time']))) ?></span>
                    <span class="seats-left"><?= $left ?> seats left</span>
                </a>
            <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endforeach; endif; ?>

<h2 class="section-title">Reviews</h2>
<?php if ($u && $canReview && !$alreadyReviewed): ?>
<div class="form-card" style="max-width:none; margin: 0 0 20px;">
    <h3>Write a review</h3>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
            <label>Your rating</label>
            <div class="stars-input">
                <?php for ($i=5; $i>=1; $i--): ?>
                    <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" required>
                    <label for="star<?= $i ?>">★</label>
                <?php endfor; ?>
            </div>
        </div>
        <div class="form-group"><label>Comment</label><textarea name="comment" rows="3" maxlength="1000"></textarea></div>
        <button name="submit_review" value="1" class="btn btn-primary">Submit Review</button>
    </form>
</div>
<?php elseif ($u && !$canReview): ?>
    <p class="text-muted mb">Book a ticket to leave a review.</p>
<?php endif; ?>

<?php if (!$reviews): ?>
    <p class="text-muted">No reviews yet.</p>
<?php else: foreach ($reviews as $r): ?>
    <div class="review">
        <div class="head">
            <span class="author"><?= e($r['name']) ?> <span class="stars-display">★ <?= (int)$r['rating'] ?></span></span>
            <span class="date"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></span>
        </div>
        <p><?= nl2br(e($r['comment'])) ?></p>
    </div>
<?php endforeach; endif; ?>

<?php render_footer(); ?>
