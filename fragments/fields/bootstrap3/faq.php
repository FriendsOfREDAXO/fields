<?php

/**
 * Fragment: FAQ – Bootstrap 3
 *
 * Variables:
 *   json      – JSON-String der FAQ-Daten [{question, answer}, ...]
 *   class     – zusätzliche CSS-Klasse
 *   schema    – true/false, ob Schema.org JSON-LD ausgegeben werden soll (default: true)
 *   id        – Panel-Group-ID (default: auto)
 */

/** @var rex_fragment $this */
$json = $this->getVar('json', '');
$json = is_string($json) ? $json : '';
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';
$schema = (bool) $this->getVar('schema', true);
$groupId = $this->getVar('id');
$groupId = is_scalar($groupId) ? (string) $groupId : 'fields-faq-' . mt_rand(1000, 9999);

$items = json_decode($json, true);
if (!is_array($items) || count($items) === 0) {
    return;
}

// Einträge normalisieren: Frage und Antwort als String
$faqItems = [];
foreach ($items as $i => $item) {
    $question = is_array($item) ? ($item['question'] ?? '') : '';
    $answer = is_array($item) ? ($item['answer'] ?? '') : '';
    $faqItems[$i] = [
        'question' => is_scalar($question) ? (string) $question : '',
        'answer' => is_scalar($answer) ? (string) $answer : '',
    ];
}

if ($schema) {
    echo rex_yform_value_fields_faq::getSchemaJsonLd($json);
}
?>
<div class="panel-group <?= rex_escape($class) ?>" id="<?= rex_escape($groupId) ?>" role="tablist" aria-multiselectable="true">
    <?php foreach ($faqItems as $i => $item): ?>
        <?php
        $headId = $groupId . '-head-' . $i;
        $bodyId = $groupId . '-body-' . $i;
        ?>
        <div class="panel panel-default">
            <div class="panel-heading" role="tab" id="<?= rex_escape($headId) ?>">
                <h4 class="panel-title">
                    <a role="button" data-toggle="collapse" data-parent="#<?= rex_escape($groupId) ?>"
                       href="#<?= rex_escape($bodyId) ?>" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>"
                       aria-controls="<?= rex_escape($bodyId) ?>"<?= $i !== 0 ? ' class="collapsed"' : '' ?>>
                        <?= rex_escape($item['question']) ?>
                    </a>
                </h4>
            </div>
            <div id="<?= rex_escape($bodyId) ?>" class="panel-collapse collapse<?= $i === 0 ? ' in' : '' ?>"
                 role="tabpanel" aria-labelledby="<?= rex_escape($headId) ?>">
                <div class="panel-body">
                    <?= rex_escape($item['answer']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
