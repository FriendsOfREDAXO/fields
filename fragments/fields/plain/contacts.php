<?php

/**
 * Fragment: Contacts – Plain / Framework-independent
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
<div class="fields-contacts <?= rex_escape($class) ?>">
    <?php foreach ($contacts as $contact): $c = $normalize($contact); ?>
        <article class="fields-contact-card">
            <?php if ($filled($c['avatar'])): ?>
                <div class="fields-contact-avatar">
                    <img src="<?= rex_escape(rex_url::media($c['avatar'])) ?>"
                         alt="<?= rex_escape($c['firstname'] . ' ' . $c['lastname']) ?>" />
                </div>
            <?php endif; ?>

            <div class="fields-contact-body">
                <?php if ($filled($c['company_logo'])): ?>
                    <img src="<?= rex_escape(rex_url::media($c['company_logo'])) ?>"
                         alt="<?= rex_escape($c['company']) ?>"
                         class="fields-contact-logo" />
                <?php endif; ?>

                <h3 class="fields-contact-name">
                    <?= rex_escape($c['firstname'] . ' ' . $c['lastname']) ?>
                </h3>

                <?php if ($filled($c['function'])): ?>
                    <p class="fields-contact-function"><?= rex_escape($c['function']) ?></p>
                <?php endif; ?>

                <?php if ($filled($c['company'])): ?>
                    <p class="fields-contact-company"><?= rex_escape($c['company']) ?></p>
                <?php endif; ?>

                <ul class="fields-contact-info">
                    <?php if ($filled($c['phone'])): ?>
                        <li><a href="tel:<?= rex_escape($c['phone']) ?>"><?= rex_escape($c['phone']) ?></a></li>
                    <?php endif; ?>
                    <?php if ($filled($c['mobile'])): ?>
                        <li><a href="tel:<?= rex_escape($c['mobile']) ?>"><?= rex_escape($c['mobile']) ?></a></li>
                    <?php endif; ?>
                    <?php if ($filled($c['email'])): ?>
                        <li><a href="mailto:<?= rex_escape($c['email']) ?>"><?= rex_escape($c['email']) ?></a></li>
                    <?php endif; ?>
                    <?php if ($filled($c['homepage']) && \FriendsOfRedaxo\Fields\FieldsUrl::isSafe($c['homepage'])): ?>
                        <li><a href="<?= rex_escape($c['homepage']) ?>" target="_blank" rel="noopener"><?= rex_escape($hostLabel($c['homepage'])) ?></a></li>
                    <?php endif; ?>
                </ul>

                <?php if ($filled($c['street']) || $filled($c['city'])): ?>
                    <address class="fields-contact-address">
                        <?php if ($filled($c['street'])): ?><?= rex_escape($c['street']) ?><br><?php endif; ?>
                        <?= rex_escape(trim($c['zip'] . ' ' . $c['city'])) ?>
                        <?php if ($filled($c['country'])): ?><br><?= rex_escape($c['country']) ?><?php endif; ?>
                    </address>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>
