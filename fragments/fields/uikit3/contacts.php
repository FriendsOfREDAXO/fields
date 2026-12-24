<?php

/**
 * Fragment: Contacts – UIkit 3
 */

/** @var rex_fragment $this */
$json = $this->getVar('json', '');
$json = is_string($json) ? $json : '';
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';

$contacts = json_decode($json, true);
if (!is_array($contacts) || count($contacts) === 0) {
    return;
}

/**
 * Liefert alle Kontaktfelder als Strings (fehlende/nicht skalare Werte als '').
 *
 * @return array<string, string>
 */
$normalize = static function (mixed $contact): array {
    $keys = ['avatar', 'company_logo', 'firstname', 'lastname', 'function', 'company', 'phone', 'mobile', 'email', 'homepage', 'street', 'zip', 'city', 'country'];
    $result = [];
    foreach ($keys as $key) {
        $value = is_array($contact) ? ($contact[$key] ?? '') : '';
        $result[$key] = is_scalar($value) ? (string) $value : '';
    }
    return $result;
};

// entspricht !empty() für Strings
$filled = static function (string $value): bool {
    return '' !== $value && '0' !== $value;
};

$hostLabel = static function (string $url) use ($filled): string {
    $host = parse_url($url, PHP_URL_HOST);
    return is_string($host) && $filled($host) ? $host : $url;
};
?>
<div class="uk-grid uk-grid-match uk-child-width-1-2@m uk-child-width-1-3@l <?= rex_escape($class) ?>" uk-grid>
    <?php foreach ($contacts as $contact): $c = $normalize($contact); ?>
        <div>
            <div class="uk-card uk-card-default">
                <?php if ($filled($c['avatar'])): ?>
                    <div class="uk-card-media-top">
                        <img src="<?= rex_escape(rex_url::media($c['avatar'])) ?>"
                             alt="<?= rex_escape($c['firstname'] . ' ' . $c['lastname']) ?>" />
                    </div>
                <?php endif; ?>
                <div class="uk-card-body">
                    <?php if ($filled($c['company_logo'])): ?>
                        <img src="<?= rex_escape(rex_url::media($c['company_logo'])) ?>"
                             alt="<?= rex_escape($c['company']) ?>"
                             style="max-height:40px; margin-bottom:10px;" />
                    <?php endif; ?>

                    <h3 class="uk-card-title">
                        <?= rex_escape($c['firstname'] . ' ' . $c['lastname']) ?>
                    </h3>

                    <?php if ($filled($c['function'])): ?>
                        <p class="uk-text-meta"><?= rex_escape($c['function']) ?></p>
                    <?php endif; ?>

                    <?php if ($filled($c['company'])): ?>
                        <p class="uk-text-bold"><?= rex_escape($c['company']) ?></p>
                    <?php endif; ?>

                    <ul class="uk-list">
                        <?php if ($filled($c['phone'])): ?>
                            <li><span uk-icon="icon: receiver"></span> <a href="tel:<?= rex_escape($c['phone']) ?>"><?= rex_escape($c['phone']) ?></a></li>
                        <?php endif; ?>
                        <?php if ($filled($c['mobile'])): ?>
                            <li><span uk-icon="icon: phone"></span> <a href="tel:<?= rex_escape($c['mobile']) ?>"><?= rex_escape($c['mobile']) ?></a></li>
                        <?php endif; ?>
                        <?php if ($filled($c['email'])): ?>
                            <li><span uk-icon="icon: mail"></span> <a href="mailto:<?= rex_escape($c['email']) ?>"><?= rex_escape($c['email']) ?></a></li>
                        <?php endif; ?>
                        <?php if ($filled($c['homepage']) && \FriendsOfRedaxo\Fields\FieldsUrl::isSafe($c['homepage'])): ?>
                            <li><span uk-icon="icon: world"></span> <a href="<?= rex_escape($c['homepage']) ?>" target="_blank" rel="noopener"><?= rex_escape($hostLabel($c['homepage'])) ?></a></li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($filled($c['street']) || $filled($c['city'])): ?>
                        <div class="uk-text-small">
                            <span uk-icon="icon: location"></span>
                            <?php if ($filled($c['street'])): ?><?= rex_escape($c['street']) ?>, <?php endif; ?>
                            <?= rex_escape(trim($c['zip'] . ' ' . $c['city'])) ?>
                            <?php if ($filled($c['country'])): ?>, <?= rex_escape($c['country']) ?><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
