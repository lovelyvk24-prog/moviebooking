<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$showtime_id = (int)($_GET['showtime_id'] ?? 0);
$st = $pdo->prepare("SELECT s.*, m.title, m.poster_url, sc.screen_name, sc.total_rows, sc.total_cols, t.name AS theatre_name, t.city
    FROM showtimes s
    JOIN movies m ON m.id = s.movie_id
    JOIN screens sc ON sc.id = s.screen_id
    JOIN theatres t ON t.id = sc.theatre_id
    WHERE s.id = ?");
$st->execute([$showtime_id]);
$show = $st->fetch();
if (!$show) { http_response_code(404); render_header('Not found'); echo '<div class="empty-state">Showtime not found.</div>'; render_footer(); exit; }

$user = current_user();

// Cleanup expired holds
purge_expired_holds($pdo);

// POST = proceed to confirm/payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $picked = $_POST['seats'] ?? [];
    if (!is_array($picked) || count($picked) === 0) {
        flash_set('err', 'Please pick at least one seat.');
        header('Location: ' . base_url('user/seats.php?showtime_id=' . $showtime_id)); exit;
    }
    $picked = array_values(array_unique(array_map('intval', $picked)));
    if (count($picked) > 10) { flash_set('err','Max 10 seats per booking.'); header('Location: '.base_url('user/seats.php?showtime_id='.$showtime_id)); exit; }

    // Validate seats belong to the screen and are not already booked / held by others
    $in = implode(',', array_fill(0, count($picked), '?'));
    $check = $pdo->prepare("SELECT id FROM seats WHERE screen_id = ? AND id IN ($in)");
    $check->execute(array_merge([$show['screen_id']], $picked));
    $valid = array_column($check->fetchAll(), 'id');
    if (count($valid) !== count($picked)) {
        flash_set('err','Some seats are invalid.');
        header('Location: ' . base_url('user/seats.php?showtime_id=' . $showtime_id)); exit;
    }

    // booked seats
    $b = $pdo->prepare("SELECT seat_id FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.showtime_id=? AND b.status='confirmed' AND seat_id IN ($in)");
    $b->execute(array_merge([$showtime_id], $picked));
    if ($b->fetchAll()) { flash_set('err','One or more seats just got booked. Please pick again.'); header('Location: '.base_url('user/seats.php?showtime_id='.$showtime_id)); exit; }

    // held by other users
    $h = $pdo->prepare("SELECT seat_id FROM temp_holds WHERE showtime_id=? AND user_id<>? AND seat_id IN ($in)");
    $h->execute(array_merge([$showtime_id, $user['id']], $picked));
    if ($h->fetchAll()) { flash_set('err','Some seats are temporarily held by another user.'); header('Location: '.base_url('user/seats.php?showtime_id='.$showtime_id)); exit; }

    // Reserve via temp_holds (10 min)
    $pdo->beginTransaction();
    try {
        // clear current user's holds for this showtime
        $del = $pdo->prepare('DELETE FROM temp_holds WHERE user_id=? AND showtime_id=?');
        $del->execute([$user['id'], $showtime_id]);
        $ins = $pdo->prepare('INSERT INTO temp_holds (user_id, showtime_id, seat_id, expires_at) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL 10 MINUTE))');
        foreach ($picked as $sid) {
            $ins->execute([$user['id'], $showtime_id, $sid]);
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_set('err','Could not reserve seats. Try again.');
        header('Location: ' . base_url('user/seats.php?showtime_id=' . $showtime_id)); exit;
    }
    header('Location: ' . base_url('user/checkout.php?showtime_id=' . $showtime_id)); exit;
}

// fetch all seats
$seatStmt = $pdo->prepare('SELECT * FROM seats WHERE screen_id = ? ORDER BY row_label, col_number');
$seatStmt->execute([$show['screen_id']]);
$seats = $seatStmt->fetchAll();

$bk = $pdo->prepare("SELECT bs.seat_id FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.showtime_id=? AND b.status='confirmed'");
$bk->execute([$showtime_id]);
$booked = array_column($bk->fetchAll(), 'seat_id');

$hd = $pdo->prepare('SELECT seat_id FROM temp_holds WHERE showtime_id=? AND user_id<>?');
$hd->execute([$showtime_id, $user['id']]);
$heldByOthers = array_column($hd->fetchAll(), 'seat_id');

$unavailable = array_flip(array_merge($booked, $heldByOthers));

// group by row
$rows = [];
foreach ($seats as $s) { $rows[$s['row_label']][] = $s; }

$prices = [
    'regular' => $show['price_regular'],
    'premium' => $show['price_premium'],
    'recliner'=> $show['price_recliner'],
];

render_header('Select seats');
?>
<style>
/* Inline minimal JS-free total calc using CSS counters won't sum decimals; small JS is allowed per spec ("minimal inline JS"). */
</style>

<?php if ($m = flash_get('err')): ?><div class="alert alert-error"><?= e($m) ?></div><?php endif; ?>

<div style="margin-bottom:18px;">
    <h1><?= e($show['title']) ?></h1>
    <p class="text-muted">
        <?= e($show['theatre_name']) ?> · <?= e($show['city']) ?> · <?= e($show['screen_name']) ?>
        · <?= e(date('D, M j', strtotime($show['show_date']))) ?> at <?= e(date('g:i A', strtotime($show['show_time']))) ?>
    </p>
</div>

<form method="post" id="seatForm">
    <?= csrf_field() ?>
    <div class="seat-layout">
        <div class="seat-map">
            <div class="screen-indicator">SCREEN</div>
            <?php foreach ($rows as $rowLabel => $rowSeats): ?>
                <div class="seat-row">
                    <span class="row-label"><?= e($rowLabel) ?></span>
                    <?php foreach ($rowSeats as $seat):
                        $isBooked = isset($unavailable[$seat['id']]);
                        $cls = $seat['seat_type']; // premium | recliner | regular
                        $price = $prices[$seat['seat_type']];
                    ?>
                        <?php if ($isBooked): ?>
                            <span class="seat-label booked <?= e($cls) ?>" title="Booked"><?= (int)$seat['col_number'] ?></span>
                        <?php else: ?>
                            <input class="seat-checkbox" type="checkbox" name="seats[]"
                                   value="<?= (int)$seat['id'] ?>"
                                   id="seat_<?= (int)$seat['id'] ?>"
                                   data-price="<?= e($price) ?>"
                                   data-label="<?= e($rowLabel . $seat['col_number']) ?>"
                                   data-type="<?= e($seat['seat_type']) ?>">
                            <label for="seat_<?= (int)$seat['id'] ?>" class="seat-label <?= e($cls) ?>"
                                   title="<?= e(ucfirst($seat['seat_type'])) ?> · <?= fmt_money($price) ?>">
                                <?= (int)$seat['col_number'] ?>
                            </label>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>

            <div class="seat-legend">
                <span><span class="legend-dot available"></span>Available</span>
                <span><span class="legend-dot selected"></span>Selected</span>
                <span><span class="legend-dot booked"></span>Booked</span>
                <span><span class="legend-dot premium"></span>Premium / Recliner</span>
            </div>
        </div>

        <aside class="summary-card">
            <h3>Your selection</h3>
            <div id="selectionList">
                <p class="text-muted" id="emptyMsg">No seats selected.</p>
            </div>
            <div class="summary-total"><span>Total</span><span id="totalAmt">₹0.00</span></div>
            <button type="submit" class="btn btn-primary btn-block mt" id="proceedBtn" disabled>Proceed to Payment</button>
            <p class="text-muted mt" style="font-size:.8rem;">Seats are held for 10 minutes after Proceed.</p>
        </aside>
    </div>
</form>

<script>
// Minimal vanilla JS for live summary (the spec allows "minimal inline JS").
(function(){
  const form = document.getElementById('seatForm');
  const list = document.getElementById('selectionList');
  const empty = document.getElementById('emptyMsg');
  const total = document.getElementById('totalAmt');
  const btn = document.getElementById('proceedBtn');
  const fmt = n => '₹' + n.toFixed(2);

  function update() {
    const checks = form.querySelectorAll('.seat-checkbox:checked');
    list.innerHTML = '';
    let sum = 0;
    if (checks.length === 0) {
      list.appendChild(empty);
    } else {
      checks.forEach(c => {
        const row = document.createElement('div');
        row.className = 'summary-row';
        row.innerHTML = '<span>' + c.dataset.label + ' <small style="color:var(--muted)">(' + c.dataset.type + ')</small></span><span>' + fmt(parseFloat(c.dataset.price)) + '</span>';
        list.appendChild(row);
        sum += parseFloat(c.dataset.price);
      });
    }
    total.textContent = fmt(sum);
    btn.disabled = checks.length === 0;
  }
  form.addEventListener('change', update);
  update();
})();
</script>
<?php render_footer(); ?>
