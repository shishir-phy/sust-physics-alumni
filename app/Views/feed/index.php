<?php
use App\Core\Feed;
use App\Core\View;
$opts = App\Core\Session::get('_old', [])['poll_options'] ?? [];
$opts = array_slice(array_pad(is_array($opts) ? array_map('strval', $opts) : [], 4, ''), 0, Feed::MAX_POLL_OPTIONS);
$back = '/feed' . ($mine ? '?mine=1' : '') . ($p['page'] > 1 ? ($mine ? '&' : '?') . 'page=' . $p['page'] : '');
?>
<section class="page-head">
    <div class="container container-narrow">
        <div class="admin-head">
            <div>
                <h1>Community</h1>
                <p class="lead">Share news, photos, links and questions with fellow members.</p>
            </div>
            <div class="btn-row">
                <a class="btn<?= $mine ? '' : ' btn-outline-active' ?>" href="<?= url('/feed') ?>">All posts</a>
                <a class="btn<?= $mine ? ' btn-outline-active' : '' ?>" href="<?= url('/feed?mine=1') ?>">My posts</a>
            </div>
        </div>
    </div>
</section>
<section class="section section-tight">
    <div class="container container-narrow">
        <form method="post" action="<?= url('/feed') ?>" enctype="multipart/form-data" class="card composer form" data-composer>
            <?= csrf_field() ?>
            <div class="composer-top">
                <?php View::partial('avatar', ['photo' => $user['photo'], 'name' => $user['full_name'], 'size' => 'sm']); ?>
                <textarea name="body" rows="3" maxlength="5000" placeholder="What would you like to share, <?= e(explode(' ', $user['full_name'])[0]) ?>?" data-autogrow><?= old('body', '') ?></textarea>
            </div>
            <div class="composer-previews" data-image-previews></div>
            <ul class="composer-files" data-pdf-list hidden></ul>
            <fieldset class="composer-poll" data-poll-fields<?= old('add_poll') ? '' : ' hidden' ?>>
                <input type="hidden" name="add_poll" value="<?= old('add_poll') ? '1' : '' ?>" data-poll-flag>
                <label>Poll question
                    <input type="text" name="poll_question" maxlength="300" value="<?= old('poll_question', '') ?>" placeholder="e.g. Which date suits you for the next get-together?">
                </label>
                <div data-poll-options>
                    <?php foreach ($opts as $i => $o): ?>
                        <input type="text" name="poll_options[]" maxlength="150" value="<?= e($o) ?>" placeholder="Option <?= $i + 1 ?>">
                    <?php endforeach; ?>
                </div>
                <button type="button" class="link-button small" data-poll-add>+ Add option</button>
                <div class="grid-2">
                    <label class="check"><input type="checkbox" name="poll_multiple" value="1"<?= old('poll_multiple') ? ' checked' : '' ?>> People can choose more than one</label>
                    <label>Closes <small class="muted">(optional)</small>
                        <input type="datetime-local" name="poll_closes_at" value="<?= old('poll_closes_at', '') ?>">
                    </label>
                </div>
            </fieldset>
            <div class="composer-bar">
                <?php View::partial('text-tools'); ?>
                <label class="composer-tool">
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M21 19V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2ZM8.5 13.5l2.5 3 3.5-4.5 4.5 6H5l3.5-4.5Z"/></svg>
                    Photos
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple hidden data-image-input data-max="<?= Feed::MAX_IMAGES ?>">
                </label>
                <label class="composer-tool">
                    <?= icon('file-pdf', 20) ?>
                    PDF
                    <input type="file" name="attachments[]" accept="application/pdf,.pdf" multiple hidden data-pdf-input data-max="<?= Feed::MAX_PDFS ?>" data-max-mb="<?= e(App\Core\Attachments::maxMb()) ?>">
                </label>
                <button type="button" class="composer-tool" data-poll-toggle>
                    <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M3 13h4v8H3v-8Zm7-10h4v18h-4V3Zm7 6h4v12h-4V9Z"/></svg>
                    Poll
                </button>
                <span class="muted small composer-hint">Links get a preview card. Up to <?= Feed::MAX_IMAGES ?> photos and <?= Feed::MAX_PDFS ?> PDFs (<?= e(App\Core\Attachments::maxMb()) ?> MB each).</span>
                <button class="btn btn-accent" type="submit">Post</button>
            </div>
        </form>

        <?php if (!$posts): ?>
            <div class="card empty"><p class="muted"><?= $mine ? 'You haven’t posted yet.' : 'No posts yet. Be the first to say hello!' ?></p></div>
        <?php endif; ?>
        <?php foreach ($posts as $post): ?>
            <?php View::partial('feed-post', ['post' => $post, 'user' => $user, 'back' => $back]); ?>
        <?php endforeach; ?>
        <?php View::partial('pager', ['p' => $p]); ?>
    </div>
</section>
