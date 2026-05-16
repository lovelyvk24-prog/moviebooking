<?php
// /admin/_layout.php — included by admin pages for sidebar
function admin_render_header($title, $active='dashboard') {
    render_header('Admin · ' . $title);
    ?>
    <div class="admin-layout">
        <aside class="admin-sidebar">
            <h3 style="padding:10px 12px; font-size:1rem;">Admin</h3>
            <a href="<?= e(base_url('admin/index.php')) ?>" class="<?= $active==='dashboard'?'active':'' ?>">Dashboard</a>
            <a href="<?= e(base_url('admin/movies.php')) ?>" class="<?= $active==='movies'?'active':'' ?>">Movies</a>
            <a href="<?= e(base_url('admin/theatres.php')) ?>" class="<?= $active==='theatres'?'active':'' ?>">Theatres &amp; Screens</a>
            <a href="<?= e(base_url('admin/showtimes.php')) ?>" class="<?= $active==='showtimes'?'active':'' ?>">Showtimes</a>
            <a href="<?= e(base_url('admin/bookings.php')) ?>" class="<?= $active==='bookings'?'active':'' ?>">Bookings</a>
            <a href="<?= e(base_url('admin/reviews.php')) ?>" class="<?= $active==='reviews'?'active':'' ?>">Reviews</a>
        </aside>
        <section>
    <?php
}
function admin_render_footer() {
    echo '</section></div>';
    render_footer();
}
