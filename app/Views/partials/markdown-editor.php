<?php /** @var string $name @var string $value @var string $label @var int $rows */ $id = 'md-' . e($name); ?>
<div class="md-editor" data-md-editor data-preview-url="<?= url('/admin/markdown-preview') ?>">
    <div class="md-head">
        <span class="md-label"><?= e($label) ?></span>
        <div class="md-tabs" role="tablist">
            <button type="button" class="active" data-md-tab="write">Write</button>
            <button type="button" data-md-tab="preview">Preview</button>
        </div>
    </div>
    <div class="md-toolbar" data-md-toolbar>
        <button type="button" data-md="bold" title="Bold"><b>B</b></button>
        <button type="button" data-md="italic" title="Italic"><i>I</i></button>
        <button type="button" data-md="h2" title="Heading">H</button>
        <button type="button" data-md="ul" title="Bulleted list">• List</button>
        <button type="button" data-md="ol" title="Numbered list">1. List</button>
        <button type="button" data-md="link" title="Link">Link</button>
        <button type="button" data-md="table" title="Table">Table</button>
        <label class="md-upload" title="Replace the text with a Markdown (.md) file">
            Upload .md file <input type="file" accept=".md,.markdown,.txt,text/markdown,text/plain" data-md-file hidden>
        </label>
    </div>
    <textarea id="<?= $id ?>" name="<?= e($name) ?>" rows="<?= (int) ($rows ?? 14) ?>" data-md-input><?= $value ?></textarea>
    <div class="md-preview prose prose-justify" data-md-preview hidden></div>
    <small class="muted">Markdown: **bold**, *italic*, # heading, - list, 1. list, [text](https://link), tables with | pipes |. A blank line starts a new paragraph.</small>
</div>
