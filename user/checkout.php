<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$showtime_id = (int)($_GET['showtime_id'] ?? 0);
$user = current_user();
purge_expired_holds($pdo);

$st = $pdo->prepare("SELECT s.*, m.title, sc.screen_name, t.name AS theatre_name, t.city
    FROM showtimes s JOIN movies m ON m.id=s.movie_id JOIN screens sc ON sc.id=s.screen_id JOIN theatres t ON t.id=sc.theatre_id
    WHERE s.id = ?");
$st->execute([$showtime_id]);
$show = $st->fetch();
if (!$show) { http_response_code(404); render_header('Not found'); echo '<div class="empty-state">Showtime not found.</div>'; render_footer(); exit; }

// Get current holds
$h = $pdo->prepare('SELECT th.seat_id, s.row_label, s.col_number, s.seat_type FROM temp_holds th JOIN seats s ON s.id=th.seat_id WHERE th.user_id=? AND th.showtime_id=? AND th.expires_at > NOW()');
$h->execute([$user['id'], $showtime_id]);
$holds = $h->fetchAll();

if (!$holds) {
    flash_set('err', 'Your seat hold expired. Please pick again.');
    header('Location: ' . base_url('user/seats.php?showtime_id=' . $showtime_id)); exit;
}

$prices = ['regular'=>$show['price_regular'], 'premium'=>$show['price_premium'], 'recliner'=>$show['price_recliner']];
$total = 0;
foreach ($holds as $h2) { $total += (float)$prices[$h2['seat_type']]; }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay'])) {
    verify_csrf();
    // Final check + create booking
    $pdo->beginTransaction();
    try {
        // re-check holds & not booked
        $seatIds = array_column($holds, 'seat_id');
        $in = implode(',', array_fill(0, count($seatIds), '?'));

        $b = $pdo->prepare("SELECT seat_id FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.showtime_id=? AND b.status='confirmed' AND seat_id IN ($in)");
        $b->execute(array_merge([$showtime_id], $seatIds));
        if ($b->fetchAll()) { throw new Exception('Conflict: seats just booked.'); }

        $ref = gen_booking_ref();
        $bk = $pdo->prepare('INSERT INTO bookings (user_id, showtime_id, booking_ref, total_amount, status) VALUES (?,?,?,?,"confirmed")');
        $bk->execute([$user['id'], $showtime_id, $ref, $total]);
        $bookingId = $pdo->lastInsertId();

        $bs = $pdo->prepare('INSERT INTO booking_seats (booking_id, seat_id, seat_type, price_paid) VALUES (?,?,?,?)');
        foreach ($holds as $h3) {
            $bs->execute([$bookingId, $h3['seat_id'], $h3['seat_type'], $prices[$h3['seat_type']]]);
        }
        // clear holds
        $del = $pdo->prepare('DELETE FROM temp_holds WHERE user_id=? AND showtime_id=?');
        $del->execute([$user['id'], $showtime_id]);

        $pdo->commit();
        header('Location: ' . base_url('user/booking_success.php?ref=' . urlencode($ref))); exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('err', 'Payment failed: ' . $e->getMessage());
        header('Location: ' . base_url('user/seats.php?showtime_id=' . $showtime_id)); exit;
    }
}

render_header('Checkout');
?>
<h1>Checkout</h1>
<p class="text-muted mb">
    <strong><?= e($show['title']) ?></strong> · <?= e($show['theatre_name']) ?> (<?= e($show['city']) ?>) · <?= e($show['screen_name']) ?>
    · <?= e(date('D, M j', strtotime($show['show_date']))) ?> at <?= e(date('g:i A', strtotime($show['show_time']))) ?>
</p>

<div class="seat-layout">
    <div class="form-card" style="max-width:none; margin:0;">
        <h3>Mock Payment</h3>
        <p class="text-muted mb" style="font-size:.9rem;">This is a demo — no real payment is processed.</p>
        <form method="post">
            <?= csrf_field() ?>
            <div class="form-group"><label>Cardholder name</label><input type="text" value="<?= e($user['name']) ?>" required></div>
            <div class="form-group"><label>Card number</label><input type="text" value="4242 4242 4242 4242" required></div>
            <div class="flex-row">
                <div class="form-group" style="flex:1;"><label>Expiry</label><input type="text" value="12/29" required></div>
                <div class="form-group" style="flex:1;"><label>CVV</label><input type="text" value="123" required></div>
            </div>
            <button name="pay" value="1" class="btn btn-primary btn-block">Pay <?= fmt_money($total) ?></button>
        </form>
    </div>

    <aside class="summary-card">
        <h3>Order summary</h3>
        <?php foreach ($holds as $h4): ?>
            <div class="summary-row">
                <span><?= e($h4['row_label'] . $h4['col_number']) ?> <small class="text-muted">(<?= e($h4['seat_type']) ?>)</small></span>
                <span><?= fmt_money($prices[$h4['seat_type']]) ?></span>
            </div>
        <?php endforeach; ?>
        <div class="summary-total"><span>Total</span><span><?= fmt_money($total) ?></span></div>
    </aside>
</div>
<?php render_footer(); ?>
