<?php
$view->asset('assets/block/blocks.css');
?>
<div class="field field-crud" data-field="<?= $view->esc($field->name()) ?>">
    <div class="field-label text-700"><?= $view->esc($field->label()) ?></div>
    <div class="field-body">
        <div class="blocks">
            <?php foreach($blocks as $block) { ?>
                <?= $block->render() ?>
            <?php } ?>
        </div>
    </div>
</div>