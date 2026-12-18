<div class="admin-head">
    <h1>News and Notices</h1>
    <a class="btn btn-accent" href="<?= url('/admin/news/new') ?>">New post</a>
</div>
<?php if ($items): ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Title</th><th>Status</th><th>Published</th><th>Author</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($items as $n): ?>
        <tr>
            <td><a href="<?= url('/news/' . $n['slug']) ?>"><?= e($n['title']) ?></a></td>
            <td><span class="badge <?= $n['status'] === 'published' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst($n['status'])) ?></span></td>
            <td class="small"><?= e(format_date($n['published_at'])) ?: '—' ?></td>
            <td class="small"><?= member_link($n['author_id'], $n['author']) ?></td>
            <td class="nowrap">
                <a class="btn btn-sm" href="<?= url('/admin/news/' . $n['id'] . '/edit') ?>">Edit</a>
                <form method="post" action="<?= url('/admin/news/' . $n['id'] . '/delete') ?>" class="inline-form">
                    <?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="Delete this post?">Delete</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php else: ?>
    <p class="empty">No posts yet.</p>
<?php endif; ?>
