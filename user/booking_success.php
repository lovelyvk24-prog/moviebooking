<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$ref = trim($_GET['ref'] ?? '');
$user = current_user();
$st = $pdo->prepare("SELECT b.*, m.title, m.poster_url, sc.screen_name, t.name AS theatre_name, t.city, s.show_date, s.show_time
    FROM bookings b
    JOIN showtimes s ON s.id=b.showtime_id
    JOIN movies m ON m.id=s.movie_id
    JOIN screens sc ON sc.id=s.screen_id
    JOIN theatres t ON t.id=sc.theatre_id
    WHERE b.booking_ref = ? AND b.user_id = ?");
$st->execute([$ref, $user['id']]);
$booking = $st->fetch();

if (!$booking) { http_response_code(404); render_header('Not found'); echo '<div class="empty-state">Booking not found.</div>'; render_footer(); exit; }

$ss = $pdo->prepare('SELECT bs.*, s.row_label, s.col_number FROM booking_seats bs JOIN seats s ON s.id=bs.seat_id WHERE bs.booking_id=? ORDER BY s.row_label, s.col_number');
$ss->execute([$booking['id']]);
$seats = $ss->fetchAll();

render_header('Booking confirmed');
?>
<div class="form-card" style="max-width:600px;">
    <h1 style="color: var(--green);">✓ Booking Confirmed!</h1>
    <p class="text-muted mb">A copy of your ticket details is below.</p>

    <div class="booking-ref-card">
        <p class="text-muted" style="margin-bottom:6px;">Booking Reference</p>
        <div class="ref"><?= e($booking['booking_ref']) ?></div>
        <p class="text-muted mt" style="font-size:.85rem;">Show this reference at the counter.</p>
    </div>

    <h3 class="mb"><?= e($booking['title']) ?></h3>
    <div class="summary-row"><span>Theatre</span><span><?= e($booking['theatre_name']) ?> (<?= e($booking['city']) ?>)</span></div>
    <div class="summary-row"><span>Screen</span><span><?= e($booking['screen_name']) ?></span></div>
    <div class="summary-row"><span>Date</span><span><?= e(date('D, M j, Y', strtotime($booking['show_date']))) ?></span></div>
    <div class="summary-row"><span>Time</span><span><?= e(date('g:i A', strtotime($booking['show_time']))) ?></span></div>
    <div class="summary-row"><span>Seats</span><span>
        <?php $names = []; foreach ($seats as $s) $names[] = $s['row_label'].$s['col_number']; echo e(implode(', ', $names)); ?>
    </span></div>
    <div class="summary-total"><span>Paid</span><span><?= fmt_money($booking['total_amount']) ?></span></div>

    <a href="<?= e(base_url('user/my_bookings.php')) ?>" class="btn btn-primary btn-block mt">View All Bookings</a>
</div>
<?php render_footer(); ?>
