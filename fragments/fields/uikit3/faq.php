<?php

/**
 * Fragment: FAQ – UIkit 3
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
<ul class="<?= rex_escape($class) ?>" uk-accordion>
    <?php foreach ($faqItems as $i => $item): ?>
        <li<?= $i === 0 ? ' class="uk-open"' : '' ?>>
            <a class="uk-accordion-title" href="#"><?= rex_escape($item['question']) ?></a>
            <div class="uk-accordion-content">
                <p><?= rex_escape($item['answer']) ?></p>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
