<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/_layout.php';

$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$where = []; $params = [];
if ($q !== '') { $where[] = '(b.booking_ref LIKE ? OR u.email LIKE ? OR u.name LIKE ? OR m.title LIKE ?)'; $params = array_merge($params, ["%$q%","%$q%","%$q%","%$q%"]); }
if ($status !== '') { $where[] = 'b.status = ?'; $params[] = $status; }
$sql = "SELECT b.*, u.name AS user_name, u.email, m.title, sc.screen_name, t.name AS theatre_name, s.show_date, s.show_time
    FROM bookings b
    JOIN users u ON u.id = b.user_id
    JOIN showtimes s ON s.id = b.showtime_id
    JOIN movies m ON m.id = s.movie_id
    JOIN screens sc ON sc.id = s.screen_id
    JOIN theatres t ON t.id = sc.theatre_id";
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY b.booked_at DESC LIMIT 200';
$st = $pdo->prepare($sql); $st->execute($params);
$rows = $st->fetchAll();

admin_render_header('Bookings', 'bookings');
?>
<h1 class="section-title" style="margin-top:0;">Bookings</h1>
<form class="filters" method="get">
    <input type="text" name="q" placeholder="Search ref / user / movie..." value="<?= e($q) ?>">
    <select name="status">
        <option value="">All statuses</option>
        <option value="confirmed" <?= $status==='confirmed'?'selected':'' ?>>Confirmed</option>
        <option value="cancelled" <?= $status==='cancelled'?'selected':'' ?>>Cancelled</option>
    </select>
    <button>Search</button>
</form>

<div class="table-wrap"><table class="data">
<thead><tr><th>Ref</th><th>User</th><th>Movie</th><th>Theatre</th><th>Show</th><th>Amount</th><th>Status</th><th>Booked</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
    <td style="font-family:monospace;"><?= e($r['booking_ref']) ?></td>
    <td><?= e($r['user_name']) ?><br><small class="text-muted"><?= e($r['email']) ?></small></td>
    <td><?= e($r['title']) ?></td>
    <td><?= e($r['theatre_name'].' / '.$r['screen_name']) ?></td>
    <td><?= e($r['show_date']) ?> <?= e(date('g:i A', strtotime($r['show_time']))) ?></td>
    <td><?= fmt_money($r['total_amount']) ?></td>
    <td><span class="badge <?= $r['status']==='confirmed'?'badge-success':'badge-danger' ?>"><?= e($r['status']) ?></span></td>
    <td><?= e(date('M j, g:i A', strtotime($r['booked_at']))) ?></td>
</tr>
<?php endforeach; if (!$rows): ?>
<tr><td colspan="8" class="text-muted" style="text-align:center;">No bookings found.</td></tr>
<?php endif; ?>
</tbody></table></div>
<?php admin_render_footer(); ?>
