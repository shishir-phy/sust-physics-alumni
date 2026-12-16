<?php /** Bold + emoji buttons for the textarea in the same form ([data-text-tools] is wired up in app.js). @var bool $compact */ ?>
<span class="text-tools<?= !empty($compact) ? ' text-tools-compact' : '' ?>" data-text-tools>
    <button type="button" class="tt-btn" data-tt-bold title="Bold (Ctrl+B)" aria-label="Bold"><strong>B</strong></button>
    <span class="tt-emoji">
        <button type="button" class="tt-btn" data-tt-emoji-toggle title="Emoji" aria-label="Emoji" aria-expanded="false">😊</button>
        <span class="tt-emoji-panel" role="listbox" aria-label="Emoji" hidden data-tt-emoji-panel></span>
    </span>
</span>
