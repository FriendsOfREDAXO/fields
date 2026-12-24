<?php
/**
 * Star Rating Fragment (UIkit 3)
 * @var rex_fragment $this
 */
$max = $this->getVar('max', 5);
$max = is_scalar($max) ? (int) $max : 0;
$value = $this->getVar('value', 0);
$value = is_scalar($value) ? (int) $value : 0;
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';
$iconFull = $this->getVar('icon_full', 'star');
$iconFull = is_scalar($iconFull) ? (string) $iconFull : '';
$iconEmpty = $this->getVar('icon_empty', 'star');
$iconEmpty = is_scalar($iconEmpty) ? (string) $iconEmpty : ''; // UIkit often uses same icon but different style or opacity
// UIkit specific: we might need filled vs outlined icons if available, 
// but standard uikit icons package has only 'star'. 
// Often users use FontAwesome with UIkit, but here we assume uikit icons.

?>
<div class="fields-rating uk-flex uk-flex-middle <?= rex_escape($class) ?>" aria-label="<?= $value ?> von <?= $max ?> Sternen" role="img">
    <?php for ($i = 1; $i <= $max; $i++): ?>
        <?php if ($i <= $value): ?>
            <span uk-icon="<?= rex_escape($iconFull) ?>" class="uk-text-warning"></span>
        <?php else: ?>
            <span uk-icon="<?= rex_escape($iconEmpty) ?>" class="uk-text-muted"></span>
        <?php endif; ?>
    <?php endfor; ?>
</div>
