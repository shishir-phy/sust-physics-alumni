<p><a href="<?= url('/admin/committee') ?>">&larr; Committees</a></p>
<h1>List of committee posts</h1>
<p class="muted">The standard posts, in the order they appear. Changing this list only affects committees you fill from now on: committees already entered keep their own posts. Untick “EC post” for advisers or honorary posts (they are listed but get no EC access).</p>
<form method="post" action="<?= url('/admin/committee/positions') ?>" class="card form">
    <?= csrf_field() ?>
    <div class="table-wrap">
    <table class="table positions-table">
        <thead><tr><th>Post</th><th>Order</th><th>EC post</th><th>Delete</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><input type="text" name="pos[<?= (int) $r['id'] ?>][title]" value="<?= e($r['title']) ?>" maxlength="100" aria-label="Post"></td>
                <td><input type="number" name="pos[<?= (int) $r['id'] ?>][sort_order]" value="<?= (int) $r['sort_order'] ?>" class="input-narrow" aria-label="Order"></td>
                <td><input type="checkbox" name="pos[<?= (int) $r['id'] ?>][is_ec]" value="1"<?= $r['is_ec'] ? ' checked' : '' ?> aria-label="EC post"></td>
                <td><input type="checkbox" name="pos[<?= (int) $r['id'] ?>][delete]" value="1" aria-label="Delete"></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($i = 0; $i < 3; $i++): ?>
            <tr>
                <td><input type="text" name="new[<?= $i ?>][title]" maxlength="100" placeholder="New post" aria-label="New post"></td>
                <td><input type="number" name="new[<?= $i ?>][sort_order]" value="<?= (count($rows) + $i + 1) * 10 ?>" class="input-narrow" aria-label="Order"></td>
                <td><input type="checkbox" name="new[<?= $i ?>][is_ec]" value="1" checked aria-label="EC post"></td>
                <td></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>
    </div>
    <div class="row-actions"><button class="btn btn-accent" type="submit">Save the list</button></div>
</form>
