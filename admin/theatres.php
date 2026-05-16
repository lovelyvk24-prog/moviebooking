<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'theatre_save') {
        $id   = (int)($_POST['id'] ?? 0);
        $data = [trim($_POST['name']), trim($_POST['city']), trim($_POST['address']), (int)$_POST['total_screens']];
        if ($id) { $data[] = $id; $pdo->prepare('UPDATE theatres SET name=?,city=?,address=?,total_screens=? WHERE id=?')->execute($data); }
        else { $pdo->prepare('INSERT INTO theatres (name,city,address,total_screens) VALUES (?,?,?,?)')->execute($data); }
        flash_set('ok','Theatre saved.');
    }
    elseif ($action === 'theatre_delete') {
        $pdo->prepare('DELETE FROM theatres WHERE id=?')->execute([(int)$_POST['id']]);
        flash_set('ok','Theatre deleted.');
    }
    elseif ($action === 'screen_save') {
        $tid  = (int)$_POST['theatre_id'];
        $name = trim($_POST['screen_name']);
        $rows = max(1, min(20, (int)$_POST['total_rows']));
        $cols = max(1, min(20, (int)$_POST['total_cols']));
        $premiumRows = trim($_POST['premium_rows'] ?? '');
        $reclinerRows = trim($_POST['recliner_rows'] ?? '');

        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO screens (theatre_id, screen_name, total_rows, total_cols) VALUES (?,?,?,?)')
                ->execute([$tid, $name, $rows, $cols]);
            $sid = $pdo->lastInsertId();

            $premium = array_map('strtoupper', array_filter(array_map('trim', explode(',', $premiumRows))));
            $recliner = array_map('strtoupper', array_filter(array_map('trim', explode(',', $reclinerRows))));

            $ins = $pdo->prepare('INSERT INTO seats (screen_id,row_label,col_number,seat_type) VALUES (?,?,?,?)');
            for ($r=0; $r<$rows; $r++) {
                $label = chr(65 + $r);
                $type = 'regular';
                if (in_array($label, $recliner)) $type = 'recliner';
                elseif (in_array($label, $premium)) $type = 'premium';
                for ($c=1; $c<=$cols; $c++) {
                    $ins->execute([$sid, $label, $c, $type]);
                }
            }
            $pdo->commit();
            flash_set('ok','Screen + seat map created.');
        } catch (Exception $e) { $pdo->rollBack(); flash_set('err', $e->getMessage()); }
    }
    elseif ($action === 'screen_delete') {
        $pdo->prepare('DELETE FROM screens WHERE id=?')->execute([(int)$_POST['id']]);
        flash_set('ok','Screen deleted.');
    }
    header('Location: '.base_url('admin/theatres.php')); exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM theatres WHERE id=?'); $s->execute([(int)$_GET['edit']]);
    $editing = $s->fetch();
}

$theatres = $pdo->query('SELECT * FROM theatres ORDER BY city, name')->fetchAll();
$screens  = $pdo->query('SELECT s.*, t.name AS theatre_name FROM screens s JOIN theatres t ON t.id=s.theatre_id ORDER BY t.name, s.screen_name')->fetchAll();

admin_render_header('Theatres & Screens', 'theatres');
?>
<h1 class="section-title" style="margin-top:0;">Theatres &amp; Screens</h1>
<?php if ($m=flash_get('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>
<?php if ($m=flash_get('err')): ?><div class="alert alert-error"><?= e($m) ?></div><?php endif; ?>

<div class="form-card" style="max-width:none;">
    <h3><?= $editing ? 'Edit theatre #'.(int)$editing['id'] : 'Add theatre' ?></h3>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="theatre_save">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
        <div class="flex-row">
            <div class="form-group" style="flex:2;"><label>Name</label><input name="name" required value="<?= e($editing['name'] ?? '') ?>"></div>
            <div class="form-group" style="flex:1;"><label>City</label><input name="city" required value="<?= e($editing['city'] ?? '') ?>"></div>
            <div class="form-group" style="flex:1;"><label>Total screens</label><input type="number" name="total_screens" value="<?= e($editing['total_screens'] ?? 1) ?>"></div>
        </div>
        <div class="form-group"><label>Address</label><input name="address" value="<?= e($editing['address'] ?? '') ?>"></div>
        <button class="btn btn-primary"><?= $editing ? 'Update' : 'Create' ?></button>
    </form>
</div>

<div class="table-wrap mt"><table class="data">
<thead><tr><th>ID</th><th>Name</th><th>City</th><th>Address</th><th>Screens</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($theatres as $t): ?>
<tr>
    <td><?= (int)$t['id'] ?></td><td><?= e($t['name']) ?></td><td><?= e($t['city']) ?></td>
    <td><?= e($t['address']) ?></td><td><?= (int)$t['total_screens'] ?></td>
    <td class="flex-row">
        <a class="btn btn-ghost" href="?edit=<?= (int)$t['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete theatre and all its screens/showtimes?');" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="theatre_delete"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
            <button class="btn btn-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<h2 class="section-title">Screens (with seat map editor)</h2>
<div class="form-card" style="max-width:none;">
    <h3>Add screen</h3>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="screen_save">
        <div class="flex-row">
            <div class="form-group" style="flex:1;"><label>Theatre</label>
                <select name="theatre_id" required>
                    <?php foreach ($theatres as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?> (<?= e($t['city']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex:1;"><label>Screen name</label><input name="screen_name" required value="Audi 1"></div>
            <div class="form-group" style="flex:1;"><label>Rows</label><input type="number" name="total_rows" value="6" min="1" max="20"></div>
            <div class="form-group" style="flex:1;"><label>Cols</label><input type="number" name="total_cols" value="10" min="1" max="20"></div>
        </div>
        <div class="flex-row">
            <div class="form-group" style="flex:1;"><label>Premium rows (e.g. D,E)</label><input name="premium_rows" value="D,E"></div>
            <div class="form-group" style="flex:1;"><label>Recliner rows (e.g. F)</label><input name="recliner_rows" value="F"></div>
        </div>
        <button class="btn btn-primary">Create screen + seats</button>
    </form>
</div>

<div class="table-wrap mt"><table class="data">
<thead><tr><th>ID</th><th>Theatre</th><th>Screen</th><th>Rows × Cols</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($screens as $s): ?>
<tr>
    <td><?= (int)$s['id'] ?></td><td><?= e($s['theatre_name']) ?></td><td><?= e($s['screen_name']) ?></td>
    <td><?= (int)$s['total_rows'] ?> × <?= (int)$s['total_cols'] ?></td>
    <td>
        <form method="post" onsubmit="return confirm('Delete screen and all seats/showtimes?');" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="screen_delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
            <button class="btn btn-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<?php admin_render_footer(); ?>
