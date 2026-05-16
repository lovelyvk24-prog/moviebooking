<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/_layout.php';

$today = $pdo->query("SELECT COALESCE(SUM(total_amount),0) AS rev, COUNT(*) AS cnt FROM bookings WHERE status='confirmed' AND DATE(booked_at)=CURDATE()")->fetch();
$week  = $pdo->query("SELECT COALESCE(SUM(total_amount),0) AS rev, COUNT(*) AS cnt FROM bookings WHERE status='confirmed' AND booked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch();
$total = $pdo->query("SELECT COUNT(*) AS cnt FROM bookings WHERE status='confirmed'")->fetch();

$occ = $pdo->query("SELECT
    (SELECT COUNT(*) FROM booking_seats bs JOIN bookings b ON b.id=bs.booking_id WHERE b.status='confirmed') AS booked,
    (SELECT COUNT(*) * (SELECT COUNT(*) FROM showtimes) FROM seats) AS total")->fetch();
$occRate = ($occ['total'] > 0) ? round(($occ['booked'] / $occ['total']) * 100, 1) : 0;

$recent = $pdo->query("SELECT b.booking_ref, b.total_amount, b.booked_at, u.name, m.title FROM bookings b JOIN users u ON u.id=b.user_id JOIN showtimes s ON s.id=b.showtime_id JOIN movies m ON m.id=s.movie_id WHERE b.status='confirmed' ORDER BY b.booked_at DESC LIMIT 10")->fetchAll();

admin_render_header('Dashboard', 'dashboard');
?>
<h1 class="section-title" style="margin-top:0;">Dashboard</h1>
<div class="stats-grid">
    <div class="stat-card"><div class="label">Revenue Today</div><div class="value"><?= fmt_money($today['rev']) ?></div><div class="text-muted"><?= (int)$today['cnt'] ?> bookings</div></div>
    <div class="stat-card"><div class="label">Revenue (7 days)</div><div class="value"><?= fmt_money($week['rev']) ?></div><div class="text-muted"><?= (int)$week['cnt'] ?> bookings</div></div>
    <div class="stat-card"><div class="label">Total Bookings</div><div class="value"><?= (int)$total['cnt'] ?></div></div>
    <div class="stat-card"><div class="label">Occupancy Rate</div><div class="value"><?= $occRate ?>%</div></div>
</div>

<h2 class="section-title">Recent Bookings</h2>
<div class="table-wrap">
<table class="data">
    <thead><tr><th>Ref</th><th>Customer</th><th>Movie</th><th>Amount</th><th>When</th></tr></thead>
    <tbody>
    <?php foreach ($recent as $r): ?>
        <tr>
            <td style="font-family:monospace;"><?= e($r['booking_ref']) ?></td>
            <td><?= e($r['name']) ?></td>
            <td><?= e($r['title']) ?></td>
            <td><?= fmt_money($r['total_amount']) ?></td>
            <td><?= e(date('M j, g:i A', strtotime($r['booked_at']))) ?></td>
        </tr>
    <?php endforeach; if (!$recent): ?>
        <tr><td colspan="5" class="text-muted" style="text-align:center;">No bookings yet.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>
<?php admin_render_footer(); ?>
