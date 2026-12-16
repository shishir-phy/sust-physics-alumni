<?php use App\Core\View; ?>
<section class="section section-tight">
    <div class="container container-narrow">
        <p><a href="<?= url('/feed') ?>">&larr; Community</a></p>
        <?php View::partial('feed-post', ['post' => $post, 'user' => $user, 'back' => '/feed/' . $post['id'], 'full' => true]); ?>
    </div>
</section>
