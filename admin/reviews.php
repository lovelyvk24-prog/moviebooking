<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)$_POST['id'];
    $action = $_POST['action'] ?? '';
    if ($action === 'approve') { $pdo->prepare('UPDATE reviews SET approved=1 WHERE id=?')->execute([$id]); flash_set('ok','Approved.'); }
    elseif ($action === 'hide') { $pdo->prepare('UPDATE reviews SET approved=0 WHERE id=?')->execute([$id]); flash_set('ok','Hidden.'); }
    elseif ($action === 'delete') { $pdo->prepare('DELETE FROM reviews WHERE id=?')->execute([$id]); flash_set('ok','Deleted.'); }
    header('Location: '.base_url('admin/reviews.php')); exit;
}

$rows = $pdo->query('SELECT r.*, u.name AS user_name, m.title FROM reviews r JOIN users u ON u.id=r.user_id JOIN movies m ON m.id=r.movie_id ORDER BY r.created_at DESC')->fetchAll();
admin_render_header('Reviews', 'reviews');
?>
<h1 class="section-title" style="margin-top:0;">Reviews</h1>
<?php if ($m=flash_get('ok')): ?><div class="alert alert-success"><?= e($m) ?></div><?php endif; ?>

<div class="table-wrap"><table class="data">
<thead><tr><th>User</th><th>Movie</th><th>Rating</th><th>Comment</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
    <td><?= e($r['user_name']) ?></td>
    <td><?= e($r['title']) ?></td>
    <td><span class="stars-display">★ <?= (int)$r['rating'] ?></span></td>
    <td><?= e($r['comment']) ?></td>
    <td><?= $r['approved'] ? '<span class="badge badge-success">visible</span>' : '<span class="badge badge-danger">hidden</span>' ?></td>
    <td class="flex-row">
        <form method="post" style="display:inline;"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <?php if ($r['approved']): ?>
                <button name="action" value="hide" class="btn btn-ghost">Hide</button>
            <?php else: ?>
                <button name="action" value="approve" class="btn btn-primary">Approve</button>
            <?php endif; ?>
        </form>
        <form method="post" style="display:inline;" onsubmit="return confirm('Delete review?');"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button name="action" value="delete" class="btn btn-danger">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-muted" style="text-align:center;">No reviews yet.</td></tr><?php endif; ?>
</tbody></table></div>
<?php admin_render_footer(); ?>
