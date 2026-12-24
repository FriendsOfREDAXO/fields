<?php
/**
 * Star Rating Fragment (Bootstrap 3)
 * @var rex_fragment $this
 */
$max = $this->getVar('max', 5);
$max = is_scalar($max) ? (int) $max : 0;
$value = $this->getVar('value', 0);
$value = is_scalar($value) ? (int) $value : 0;
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';
$iconFull = $this->getVar('icon_full', 'fa fa-star');
$iconFull = is_scalar($iconFull) ? (string) $iconFull : '';
$iconEmpty = $this->getVar('icon_empty', 'fa fa-star-o');
$iconEmpty = is_scalar($iconEmpty) ? (string) $iconEmpty : '';
$color = $this->getVar('color', '#ffc107');
$color = is_scalar($color) ? (string) $color : ''; // Default warning color-ish

?>
<div class="fields-rating <?= rex_escape($class) ?>" aria-label="<?= $value ?> von <?= $max ?> Sternen" role="img">
    <?php for ($i = 1; $i <= $max; $i++): ?>
        <?php if ($i <= $value): ?>
            <i class="<?= rex_escape($iconFull) ?>" style="color: <?= rex_escape($color) ?>;" aria-hidden="true"></i>
        <?php else: ?>
            <i class="<?= rex_escape($iconEmpty) ?>" style="color: #ccc;" aria-hidden="true"></i>
        <?php endif; ?>
    <?php endfor; ?>
    <span class="sr-only"><?= $value ?>/<?= $max ?></span>
</div>
