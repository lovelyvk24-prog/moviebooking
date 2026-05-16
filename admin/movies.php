<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare('DELETE FROM movies WHERE id=?')->execute([$id]);
        flash_set('ok','Movie deleted.');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $data = [
            trim($_POST['title'] ?? ''),
            trim($_POST['description'] ?? ''),
            trim($_POST['genre'] ?? ''),
            trim($_POST['language'] ?? ''),
            (int)($_POST['duration_mins'] ?? 0),
            trim($_POST['poster_url'] ?? ''),
            trim($_POST['trailer_url'] ?? ''),
            $_POST['release_date'] ?? null,
            (float)($_POST['rating'] ?? 0),
            $_POST['status'] ?? 'now_showing',
        ];
        if ($id) {
            $sql = 'UPDATE movies SET title=?,description=?,genre=?,language=?,duration_mins=?,poster_url=?,trailer_url=?,release_date=?,rating=?,status=? WHERE id=?';
            $data[] = $id;
            $pdo->prepare($sql)->execute($data);
            flash_set('ok','Movie updated.');
        } else {
            $sql = 'INSERT INTO movies (title,description,genre,language,duration_mins,poster_url,trailer_url,release_date,rating,status) VALUES (?,?,?,?,?,?,?,?,?,?)';
            $pdo->prepare($sql)->execute($data);
            flash_set('ok','Movie created.');
        }
    }
    header('Location: '.base_url('admin/movies.php')); exit;
}

$editing = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM movies WHERE id=?');
    $s->execute([(int)$_GET['edit']]);
    $editing = $s->fetch();
}

$movies = $pdo->query('SELECT * FROM movies ORDER BY id DESC')->fetchAll();

admin_render_header('Movies', 'movies');
?>
<h1 class="section-title" style="margin-top:0;">Movies</h1>
<?php if ($m=flash_get('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>

<div class="form-card" style="max-width:none;">
    <h3><?= $editing ? 'Edit movie #' . (int)$editing['id'] : 'Add new movie' ?></h3>
    <form method="post">
        <?= csrf_field() ?>
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
        <div class="form-group"><label>Title</label><input name="title" required value="<?= e($editing['title'] ?? '') ?>"></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"><?= e($editing['description'] ?? '') ?></textarea></div>
        <div class="flex-row">
            <div class="form-group" style="flex:1;"><label>Genre</label><input name="genre" value="<?= e($editing['genre'] ?? '') ?>"></div>
            <div class="form-group" style="flex:1;"><label>Language</label><input name="language" value="<?= e($editing['language'] ?? '') ?>"></div>
            <div class="form-group" style="flex:1;"><label>Duration (mins)</label><input type="number" name="duration_mins" value="<?= e($editing['duration_mins'] ?? 120) ?>"></div>
        </div>
        <div class="form-group"><label>Poster URL</label><input name="poster_url" value="<?= e($editing['poster_url'] ?? 'assets/img/poster1.svg') ?>"></div>
        <div class="form-group"><label>Trailer URL (YouTube embed)</label><input name="trailer_url" value="<?= e($editing['trailer_url'] ?? '') ?>"></div>
        <div class="flex-row">
            <div class="form-group" style="flex:1;"><label>Release date</label><input type="date" name="release_date" value="<?= e($editing['release_date'] ?? date('Y-m-d')) ?>"></div>
            <div class="form-group" style="flex:1;"><label>Rating</label><input type="number" step="0.1" min="0" max="5" name="rating" value="<?= e($editing['rating'] ?? 4.0) ?>"></div>
            <div class="form-group" style="flex:1;"><label>Status</label>
                <select name="status">
                    <?php foreach (['now_showing','coming_soon','ended'] as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= ($editing && $editing['status']===$opt)?'selected':'' ?>><?= e($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="btn btn-primary"><?= $editing ? 'Update' : 'Create' ?></button>
        <?php if ($editing): ?><a href="<?= e(base_url('admin/movies.php')) ?>" class="btn btn-ghost">Cancel</a><?php endif; ?>
    </form>
</div>

<h2 class="section-title">All Movies</h2>
<div class="table-wrap"><table class="data">
<thead><tr><th>ID</th><th>Title</th><th>Genre</th><th>Status</th><th>Rating</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($movies as $m): ?>
<tr>
    <td><?= (int)$m['id'] ?></td>
    <td><?= e($m['title']) ?></td>
    <td><?= e($m['genre']) ?></td>
    <td><span class="badge"><?= e($m['status']) ?></span></td>
    <td>★ <?= number_format((float)$m['rating'],1) ?></td>
    <td class="flex-row">
        <a class="btn btn-ghost" href="?edit=<?= (int)$m['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete this movie? Bookings will cascade-delete.');" style="display:inline;">
            <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <button class="btn btn-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php admin_render_footer(); ?>
