<?php
$view->asset('assets/block/blocks.css');
?>
<div class="field field-crud" data-field="<?= $view->esc($field->name()) ?>">
    <div class="field-label text-700"><?= $view->esc($field->label()) ?></div>
    <div class="field-body">
        <?php foreach($positions as $position) { ?>
            <?php if ($title = $field->getPositionTitle($position)) { ?>
                <div class="text-xxs"><?= $view->esc($title) ?></div>
            <?php } ?>
            <div class="blocks mt-xs mb-m">
                <?php foreach($blocksByPosition[$position] ?? [] as $block) { ?>
                    <?= $block->render() ?>
                <?php } ?>
            </div>
        <?php } ?>
    </div>
</div>