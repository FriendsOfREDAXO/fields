<?php

/**
 * Fragment: FAQ – Plain / Framework-independent
 *
 * Verwendet <details>/<summary> für native Accordion-Funktionalität.
 *
 * Variables:
 *   json   – JSON-String der FAQ-Daten [{question, answer}, ...]
 *   class  – zusätzliche CSS-Klasse
 *   schema – true/false, ob Schema.org JSON-LD ausgegeben werden soll (default: true)
 */

/** @var rex_fragment $this */
$json = $this->getVar('json', '');
$json = is_string($json) ? $json : '';
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';
$schema = (bool) $this->getVar('schema', true);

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
<div class="fields-faq <?= rex_escape($class) ?>">
    <?php foreach ($faqItems as $i => $item): ?>
        <details class="fields-faq-item"<?= $i === 0 ? ' open' : '' ?>>
            <summary class="fields-faq-question"><?= rex_escape($item['question']) ?></summary>
            <div class="fields-faq-answer">
                <?= rex_escape($item['answer']) ?>
            </div>
        </details>
    <?php endforeach; ?>
</div>
