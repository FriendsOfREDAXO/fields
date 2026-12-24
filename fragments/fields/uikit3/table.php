<?php
/** @var rex_fragment $this */
$data = $this->getVar('json');
if (is_string($data)) {
    $data = json_decode($data, true);
}

if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows']) || [] === $data['rows']) {
    return;
}

// Zeilen normalisieren: jede Zelle als String
/** @var array<array-key, array<array-key, string>> $rows */
$rows = [];
foreach ($data['rows'] as $rowKey => $rawRow) {
    $row = [];
    if (is_array($rawRow)) {
        foreach ($rawRow as $cellKey => $rawCell) {
            $row[$cellKey] = is_scalar($rawCell) ? (string) $rawCell : '';
        }
    }
    $rows[$rowKey] = $row;
}

// Spaltendefinitionen normalisieren
/** @var array<array-key, string> $colTypes */
$colTypes = [];
/** @var array<array-key, string> $colHeaderTypes */
$colHeaderTypes = [];
$rawCols = $data['cols'] ?? [];
if (is_array($rawCols)) {
    foreach ($rawCols as $colKey => $colDef) {
        if (!is_array($colDef)) {
            continue;
        }
        $colTypeValue = $colDef['type'] ?? null;
        if (is_scalar($colTypeValue)) {
            $colTypes[$colKey] = (string) $colTypeValue;
        }
        $colHeaderTypeValue = $colDef['header_type'] ?? null;
        if (is_scalar($colHeaderTypeValue)) {
            $colHeaderTypes[$colKey] = (string) $colHeaderTypeValue;
        }
    }
}

$caption = $data['caption'] ?? '';
$caption = is_scalar($caption) ? (string) $caption : '';
$hasHeaderRow = (bool) ($data['has_header_row'] ?? false);
$hasHeaderCol = (bool) ($data['has_header_col'] ?? false);
?>

<div class="uk-overflow-auto">
    <table class="uk-table uk-table-divider uk-table-responsive">
        <?php if ('' !== $caption && '0' !== $caption): ?>
            <caption><?= rex_escape($caption) ?></caption>
        <?php endif; ?>

        <?php
        $headerRows = [];
        $bodyRows = $rows;
        
        if ($hasHeaderRow) {
            $headerRows[] = array_shift($bodyRows);
        }
        ?>

        <?php if ([] !== $headerRows): ?>
        <thead>
            <?php foreach ($headerRows as $rowIndex => $row): ?>
            <tr>
                <?php foreach ($row as $colIndex => $cell): ?>
                    <?php
                    $align = $colHeaderTypes[$colIndex] ?? 'text';
                    $alignClass = '';
                    if ($align === 'center') $alignClass = 'uk-text-center';
                    elseif ($align === 'number' || $align === 'right') $alignClass = 'uk-text-right';
                    ?>
                    <th class="<?= $alignClass ?>"><?= nl2br(rex_escape($cell)) ?></th>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </thead>
        <?php endif; ?>

        <tbody>
            <?php foreach ($bodyRows as $rowIndex => $row): ?>
            <tr>
                <?php foreach ($row as $colIndex => $cell): ?>
                    <?php
                    $isHeaderCol = ($colIndex === 0 && $hasHeaderCol);
                    $type = $isHeaderCol ? 'text' : ($colTypes[$colIndex] ?? 'text');
                    
                    $align = $type;
                    $alignClass = '';
                    if ($align === 'center') $alignClass = 'uk-text-center';
                    elseif ($align === 'number' || $align === 'right') $alignClass = 'uk-text-right';
                    
                    $tag = $isHeaderCol ? 'th' : 'td';
                    ?>
                    <<?=$tag?> class="<?= $alignClass ?>">
                        <?php
                        if ($type === 'media') {
                            $media = rex_media::get($cell);
                            if (null !== $media) {
                                if ($media->isImage()) {
                                    echo '<img src="' . $media->getUrl() . '" alt="' . rex_escape($media->getTitle()) . '" style="max-height: 100px;">';
                                } else {
                                    echo '<a href="' . $media->getUrl() . '" target="_blank" class="uk-icon-link" uk-icon="file-text"> ' . rex_escape($media->getFileName()) . '</a>';
                                }
                            } else {
                                echo rex_escape($cell);
                            }
                        } elseif ($type === 'link') {
                            $linkId = (int) $cell;
                            if ($linkId > 0) {
                                $art = rex_article::get($linkId);
                                if (null !== $art) {
                                    echo '<a href="' . $art->getUrl() . '" class="uk-link">' . rex_escape($art->getName()) . '</a>';
                                } else {
                                    echo 'Art. #' . $linkId;
                                }
                            } else {
                                echo rex_escape($cell);
                            }
                        } elseif ($type === 'textarea') {
                             echo nl2br(rex_escape($cell));
                        } else {
                            echo nl2br(rex_escape($cell));
                        }
                        ?>
                    </<?=$tag?>>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
