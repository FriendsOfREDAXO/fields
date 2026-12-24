<?php

/**
 * @var rex_yform_value_fields_table $this
 * @psalm-scope-this rex_yform_value_fields_table
 */

// Constraints / Policies (vor dem Default-Block lesen, damit der leere Zustand sie respektiert)
// Leere/falsy Werte fallen wie bei `?:` auf den Default zurück
$intOrDefault = static fn (mixed $element, int $default): int => is_scalar($element) && (bool) $element ? (int) $element : $default;
$stringOrDefault = static fn (mixed $element, string $default): string => is_scalar($element) && (bool) $element ? (string) $element : $default;

$minCols = $intOrDefault($this->getElement('min_cols'), 1);
$maxCols = $intOrDefault($this->getElement('max_cols'), 999);
$minRows = $intOrDefault($this->getElement('min_rows'), 1);
$maxRows = $intOrDefault($this->getElement('max_rows'), 999);

$value = $this->getValue();
if (!is_string($value) || $value === '') {
    $defaultCols = max(1, min($minCols, $maxCols));
    $defaultRows = max(1, min($minRows, $maxRows));
    $data = [
        'caption' => '',
        'has_header_row' => true,
        'has_header_col' => false,
        'cols' => array_fill(0, $defaultCols, ['type' => 'text']), // { type: 'text'|'number' }
        'rows' => array_fill(0, $defaultRows, array_fill(0, $defaultCols, '')),
    ];
} else {
    $data = json_decode($value, true);
    if (!is_array($data)) {
        $data = [];
    }
    // Migration: Falls cols noch nicht existiert
    $firstRow = is_array($data['rows'] ?? null) ? ($data['rows'][0] ?? null) : null;
    if (!isset($data['cols']) && is_array($firstRow)) {
        $data['cols'] = array_fill(0, count($firstRow), ['type' => 'text']);
    }
}

$id = $this->getFieldId();
$name = $this->getFieldName();
$notice = $this->getElement('notice');
$caption = $data['caption'] ?? '';
$caption = is_scalar($caption) ? (string) $caption : '';

$headerRowPolicy = $stringOrDefault($this->getElement('header_row_policy'), 'user'); // user, yes, no
$headerColPolicy = $stringOrDefault($this->getElement('header_col_policy'), 'user'); // user, yes, no
$enableMedia = (bool)$this->getElement('enable_media');
$enableLink = (bool)$this->getElement('enable_link');
$enableTextarea = (bool)$this->getElement('enable_textarea');

// Enforce Policies in Initial Data (if new/empty or forced)
if ($headerRowPolicy === 'yes') $data['has_header_row'] = true;
if ($headerRowPolicy === 'no') $data['has_header_row'] = false;
if ($headerColPolicy === 'yes') $data['has_header_col'] = true;
if ($headerColPolicy === 'no') $data['has_header_col'] = false;

// Pass Config to JS
$config = [
    'minCols' => $minCols,
    'maxCols' => $maxCols,
    'minRows' => $minRows,
    'maxRows' => $maxRows,
    'headerRowPolicy' => $headerRowPolicy, // user, yes, no
    'headerColPolicy' => $headerColPolicy,  // user, yes, no
    'enableMedia' => $enableMedia,
    'enableLink' => $enableLink,
    'enableTextarea' => $enableTextarea
];


?>
<div class="<?= $this->getHTMLClass() ?> fields-table-wrapper" id="<?= $this->getHTMLId() ?>" data-fields-table>
    <label class="control-label"><?= $this->getLabel() ?></label>
    
    <div class="panel panel-default">
        <div class="panel-heading">
            <div class="form-horizontal">
                <div class="form-group" style="margin-bottom:0">
                    <label class="col-sm-2 control-label" for="<?= $id ?>_caption">Tabellen-Überschrift (Caption)</label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control fields-table-caption" id="<?= $id ?>_caption" value="<?= rex_escape($caption) ?>" placeholder="Beschriftung für Screenreader (wichtig für Barrierefreiheit)">
                    </div>
                </div>
            </div>
        </div>
        <div class="panel-body" style="overflow-x: auto;">
            <div class="form-inline" style="margin-bottom: 10px;">
                <?php if ($headerRowPolicy === 'user'): ?>
                <div class="checkbox">
                    <label>
                        <input type="checkbox" class="fields-table-config" data-config="has_header_row" <?= (bool) ($data['has_header_row'] ?? false) ? 'checked' : '' ?>>
                        Erste Zeile ist Kopfzeile
                    </label>
                </div>
                <?php else: ?>
                    <input type="hidden" class="fields-table-config" data-config="has_header_row" value="<?= (bool) ($data['has_header_row'] ?? false) ? '1' : '0' ?>">
                <?php endif; ?>

                <?php if ($headerColPolicy === 'user'): ?>
                <div class="checkbox" style="margin-left: 15px;">
                    <label>
                        <input type="checkbox" class="fields-table-config" data-config="has_header_col" <?= (bool) ($data['has_header_col'] ?? false) ? 'checked' : '' ?>>
                        Erste Spalte ist Kopfspalte
                    </label>
                </div>
                <?php else: ?>
                    <input type="hidden" class="fields-table-config" data-config="has_header_col" value="<?= (bool) ($data['has_header_col'] ?? false) ? '1' : '0' ?>">
                <?php endif; ?>
            </div>

            <table class="table table-bordered table-striped fields-table-editor">
                <thead>
                    <!-- Rendered by JS -->
                </thead>
                <tbody>
                    <!-- Rendered by JS -->
                </tbody>
            </table>
            
            <div class="btn-group">
                <button type="button" class="btn btn-default btn-xs fields-table-add-row" title="Zeile hinzufügen"><i class="rex-icon fa-plus"></i> Zeile +</button>
                <button type="button" class="btn btn-default btn-xs fields-table-add-col" title="Spalte hinzufügen"><i class="rex-icon fa-plus"></i> Spalte +</button>
            </div>
        </div>
    </div>

    <input type="hidden" name="<?= $name ?>" class="fields-table-value" value="<?= rex_escape(json_encode($data)) ?>">

    <?php if ($notice): ?>
        <p class="help-block small"><?= rex_i18n::translate($notice, false) ?></p>
    <?php endif; ?>
    <script type="template" id="<?= $id ?>_data">
        <?= json_encode([
            'rows' => $data['rows'] ?? [],
            'cols' => $data['cols'] ?? [],
            'config' => $config
        ], JSON_HEX_TAG | JSON_HEX_AMP) ?>
    </script>
</div>

