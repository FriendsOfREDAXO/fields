<?php
/**
 * Star Rating Fragment (Plain HTML / CSS)
 * @var rex_fragment $this
 */
$max = $this->getVar('max', 5);
$max = is_scalar($max) ? (int) $max : 0;
$value = $this->getVar('value', 0);
$value = is_scalar($value) ? (int) $value : 0;
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';
$charFull = $this->getVar('char_full', '★');
$charFull = is_scalar($charFull) ? (string) $charFull : '';
$charEmpty = $this->getVar('char_empty', '☆');
$charEmpty = is_scalar($charEmpty) ? (string) $charEmpty : '';
?>
<span class="fields-rating <?= rex_escape($class) ?>" aria-label="<?= $value ?> of <?= $max ?> stars" role="img">
    <?php for ($i = 1; $i <= $max; $i++): ?>
        <span class="star <?= ($i <= $value) ? 'filled' : 'empty' ?>">
            <?= rex_escape(($i <= $value) ? $charFull : $charEmpty) ?>
        </span>
    <?php endfor; ?>
</span>

<style>
.fields-rating .star.filled { color: gold; }
.fields-rating .star.empty { color: #ccc; }
</style>
