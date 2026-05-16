<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM showtimes WHERE id=?')->execute([(int)$_POST['id']]);
        flash_set('ok','Showtime deleted.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            (int)$_POST['movie_id'], (int)$_POST['screen_id'],
            $_POST['show_date'], $_POST['show_time'],
            (float)$_POST['price_regular'], (float)$_POST['price_premium'], (float)$_POST['price_recliner']
        ];
        if ($id) { $data[] = $id;
            $pdo->prepare('UPDATE showtimes SET movie_id=?,screen_id=?,show_date=?,show_time=?,price_regular=?,price_premium=?,price_recliner=? WHERE id=?')->execute($data);
        } else {
            $pdo->prepare('INSERT INTO showtimes (movie_id,screen_id,show_date,show_time,price_regular,price_premium,price_recliner) VALUES (?,?,?,?,?,?,?)')->execute($data);
        }
        flash_set('ok','Showtime saved.');
    }
    header('Location: '.base_url('admin/showtimes.php')); exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM showtimes WHERE id=?'); $s->execute([(int)$_GET['edit']]);
    $editing = $s->fetch();
}

$movies  = $pdo->query('SELECT id, title FROM movies ORDER BY title')->fetchAll();
$screens = $pdo->query('SELECT s.id, s.screen_name, t.name AS theatre_name FROM screens s JOIN theatres t ON t.id=s.theatre_id ORDER BY t.name, s.screen_name')->fetchAll();
$shows   = $pdo->query("SELECT st.*, m.title, sc.screen_name, t.name AS theatre_name FROM showtimes st JOIN movies m ON m.id=st.movie_id JOIN screens sc ON sc.id=st.screen_id JOIN theatres t ON t.id=sc.theatre_id ORDER BY st.show_date DESC, st.show_time")->fetchAll();

admin_render_header('Showtimes', 'showtimes');
?>
<h1 class="section-title" style="margin-top:0;">Showtimes</h1>
<?php if ($m=flash_get('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>

<div class="form-card" style="max-width:none;">
    <h3><?= $editing ? 'Edit showtime #'.(int)$editing['id'] : 'Add showtime' ?></h3>
    <form method="post">
        <?= csrf_field() ?>
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
        <div class="flex-row">
            <div class="form-group" style="flex:1;"><label>Movie</label><select name="movie_id" required>
                <?php foreach ($movies as $m): ?><option value="<?= (int)$m['id'] ?>" <?= ($editing && $editing['movie_id']==$m['id'])?'selected':'' ?>><?= e($m['title']) ?></option><?php endforeach; ?>
            </select></div>
            <div class="form-group" style="flex:1;"><label>Screen</label><select name="screen_id" required>
                <?php foreach ($screens as $s): ?><option value="<?= (int)$s['id'] ?>" <?= ($editing && $editing['screen_id']==$s['id'])?'selected':'' ?>><?= e($s['theatre_name'].' — '.$s['screen_name']) ?></option><?php endforeach; ?>
            </select></div>
            <div class="form-group" style="flex:1;"><label>Date</label><input type="date" name="show_date" required value="<?= e($editing['show_date'] ?? date('Y-m-d')) ?>"></div>
            <div class="form-group" style="flex:1;"><label>Time</label><input type="time" name="show_time" required value="<?= e($editing['show_time'] ?? '18:00') ?>"></div>
        </div>
        <div class="flex-row">
            <div class="form-group" style="flex:1;"><label>Price (Regular)</label><input type="number" step="0.01" name="price_regular" value="<?= e($editing['price_regular'] ?? 200) ?>"></div>
            <div class="form-group" style="flex:1;"><label>Price (Premium)</label><input type="number" step="0.01" name="price_premium" value="<?= e($editing['price_premium'] ?? 350) ?>"></div>
            <div class="form-group" style="flex:1;"><label>Price (Recliner)</label><input type="number" step="0.01" name="price_recliner" value="<?= e($editing['price_recliner'] ?? 500) ?>"></div>
        </div>
        <button class="btn btn-primary"><?= $editing ? 'Update' : 'Create' ?></button>
        <?php if ($editing): ?><a href="<?= e(base_url('admin/showtimes.php')) ?>" class="btn btn-ghost">Cancel</a><?php endif; ?>
    </form>
</div>

<div class="table-wrap mt"><table class="data">
<thead><tr><th>ID</th><th>Movie</th><th>Theatre / Screen</th><th>Date</th><th>Time</th><th>Prices (R/P/Rec)</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($shows as $s): ?>
<tr>
    <td><?= (int)$s['id'] ?></td><td><?= e($s['title']) ?></td>
    <td><?= e($s['theatre_name'].' / '.$s['screen_name']) ?></td>
    <td><?= e($s['show_date']) ?></td><td><?= e(date('g:i A', strtotime($s['show_time']))) ?></td>
    <td><?= fmt_money($s['price_regular']) ?> / <?= fmt_money($s['price_premium']) ?> / <?= fmt_money($s['price_recliner']) ?></td>
    <td class="flex-row">
        <a class="btn btn-ghost" href="?edit=<?= (int)$s['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete showtime?');" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php admin_render_footer(); ?>
