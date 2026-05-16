<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    verify_csrf();
    $bid = (int)$_POST['cancel_id'];
    // Verify booking belongs to user and show is >2 hours away
    $st = $pdo->prepare("SELECT b.*, CONCAT(s.show_date,' ',s.show_time) AS show_dt FROM bookings b JOIN showtimes s ON s.id=b.showtime_id WHERE b.id=? AND b.user_id=?");
    $st->execute([$bid, $user['id']]);
    $b = $st->fetch();
    if (!$b) { flash_set('err','Booking not found.'); }
    elseif ($b['status'] !== 'confirmed') { flash_set('err','Already cancelled.'); }
    elseif (strtotime($b['show_dt']) - time() < 2 * 3600) { flash_set('err','Cannot cancel within 2 hours of show time.'); }
    else {
        $u = $pdo->prepare('UPDATE bookings SET status="cancelled" WHERE id=?');
        $u->execute([$bid]);
        flash_set('ok','Booking cancelled successfully.');
    }
    header('Location: ' . base_url('user/my_bookings.php')); exit;
}

$st = $pdo->prepare("SELECT b.*, m.title, m.poster_url, sc.screen_name, t.name AS theatre_name, t.city, s.show_date, s.show_time
    FROM bookings b
    JOIN showtimes s ON s.id=b.showtime_id
    JOIN movies m ON m.id=s.movie_id
    JOIN screens sc ON sc.id=s.screen_id
    JOIN theatres t ON t.id=sc.theatre_id
    WHERE b.user_id = ? ORDER BY b.booked_at DESC");
$st->execute([$user['id']]);
$bookings = $st->fetchAll();

render_header('My Bookings');
?>
<h1 class="section-title" style="margin-top:0;">My Bookings</h1>
<?php if ($m = flash_get('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
<?php if ($m = flash_get('err')): ?><div class="alert alert-error"><?= e($m) ?></div><?php endif; ?>

<?php if (!$bookings): ?>
    <div class="empty-state">You have no bookings yet. <a href="<?= e(base_url('index.php')) ?>" style="color:var(--accent);">Browse movies →</a></div>
<?php else: ?>
<?php foreach ($bookings as $b):
    $seatsStmt = $pdo->prepare('SELECT s.row_label, s.col_number FROM booking_seats bs JOIN seats s ON s.id=bs.seat_id WHERE bs.booking_id=?');
    $seatsStmt->execute([$b['id']]);
    $seats = $seatsStmt->fetchAll();
    $names = array_map(fn($r) => $r['row_label'].$r['col_number'], $seats);
    $showDt = strtotime($b['show_date'].' '.$b['show_time']);
    $canCancel = $b['status']==='confirmed' && ($showDt - time() > 2*3600);
?>
<div class="form-card" style="max-width:none; margin-bottom:16px;">
    <div class="flex-row" style="justify-content:space-between; align-items:flex-start;">
        <div>
            <h3><?= e($b['title']) ?>
                <?php if ($b['status']==='cancelled'): ?><span class="badge badge-danger">CANCELLED</span>
                <?php else: ?><span class="badge badge-success">CONFIRMED</span><?php endif; ?>
            </h3>
            <p class="text-muted"><?= e($b['theatre_name']) ?> · <?= e($b['city']) ?> · <?= e($b['screen_name']) ?></p>
            <p><?= e(date('D, M j, Y', $showDt)) ?> at <?= e(date('g:i A', $showDt)) ?></p>
            <p>Seats: <strong><?= e(implode(', ', $names)) ?></strong></p>
            <p>Total: <strong><?= fmt_money($b['total_amount']) ?></strong></p>
        </div>
        <div style="text-align:right; min-width:180px;">
            <p class="text-muted" style="font-size:.8rem;">REF</p>
            <p style="font-family:monospace; font-size:1.2rem; font-weight:700; color:var(--accent);"><?= e($b['booking_ref']) ?></p>
            <?php if ($canCancel): ?>
                <form method="post" style="margin-top:10px;" onsubmit="return confirm('Cancel this booking?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cancel_id" value="<?= (int)$b['id'] ?>">
                    <button class="btn btn-danger">Cancel</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; endif; ?>
<?php render_footer(); ?>
