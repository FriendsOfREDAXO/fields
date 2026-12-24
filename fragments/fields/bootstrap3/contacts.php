<?php

/**
 * Fragment: Contacts – Bootstrap 3
 *
 * Variablen:
 * - json: string (JSON der Kontakte)
 * - class: string (zusätzliche CSS-Klasse)
 *
 * Beispiel:
 * $fragment = new rex_fragment();
 * $fragment->setVar('json', $dataset->getValue('contacts'));
 * echo $fragment->parse('fields/bootstrap3/contacts.php');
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
<div class="row <?= rex_escape($class) ?>">
    <?php foreach ($contacts as $contact): $c = $normalize($contact); ?>
        <div class="col-sm-6 col-md-4">
            <div class="panel panel-default fields-contact-card">
                <?php if ($filled($c['avatar'])): ?>
                    <div class="panel-heading text-center" style="padding:0;">
                        <img src="<?= rex_escape(rex_url::media($c['avatar'])) ?>"
                             alt="<?= rex_escape($c['firstname'] . ' ' . $c['lastname']) ?>"
                             class="img-responsive" style="width:100%;" />
                    </div>
                <?php endif; ?>
                <div class="panel-body">
                    <?php if ($filled($c['company_logo'])): ?>
                        <img src="<?= rex_escape(rex_url::media($c['company_logo'])) ?>"
                             alt="<?= rex_escape($c['company']) ?>"
                             class="img-responsive" style="max-height:40px; margin-bottom:10px;" />
                    <?php endif; ?>

                    <h4 class="panel-title">
                        <?= rex_escape($c['firstname'] . ' ' . $c['lastname']) ?>
                    </h4>

                    <?php if ($filled($c['function'])): ?>
                        <p class="text-muted"><?= rex_escape($c['function']) ?></p>
                    <?php endif; ?>

                    <?php if ($filled($c['company'])): ?>
                        <p><strong><?= rex_escape($c['company']) ?></strong></p>
                    <?php endif; ?>

                    <ul class="list-unstyled">
                        <?php if ($filled($c['phone'])): ?>
                            <li><i class="fa fa-phone"></i> <a href="tel:<?= rex_escape($c['phone']) ?>"><?= rex_escape($c['phone']) ?></a></li>
                        <?php endif; ?>
                        <?php if ($filled($c['mobile'])): ?>
                            <li><i class="fa fa-mobile"></i> <a href="tel:<?= rex_escape($c['mobile']) ?>"><?= rex_escape($c['mobile']) ?></a></li>
                        <?php endif; ?>
                        <?php if ($filled($c['email'])): ?>
                            <li><i class="fa fa-envelope"></i> <a href="mailto:<?= rex_escape($c['email']) ?>"><?= rex_escape($c['email']) ?></a></li>
                        <?php endif; ?>
                        <?php if ($filled($c['homepage']) && \FriendsOfRedaxo\Fields\FieldsUrl::isSafe($c['homepage'])): ?>
                            <li><i class="fa fa-globe"></i> <a href="<?= rex_escape($c['homepage']) ?>" target="_blank" rel="noopener"><?= rex_escape($hostLabel($c['homepage'])) ?></a></li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($filled($c['street']) || $filled($c['city'])): ?>
                        <address>
                            <?php if ($filled($c['street'])): ?><?= rex_escape($c['street']) ?><br /><?php endif; ?>
                            <?php if ($filled($c['zip']) || $filled($c['city'])): ?>
                                <?= rex_escape($c['zip'] . ' ' . $c['city']) ?><br />
                            <?php endif; ?>
                            <?php if ($filled($c['country'])): ?><?= rex_escape($c['country']) ?><?php endif; ?>
                        </address>
                    <?php endif; ?>

                    <?php $socials = is_array($contact) && isset($contact['social']) && is_array($contact['social']) ? $contact['social'] : [];
                    if (count($socials) > 0): ?>
                        <div class="fields-contact-social">
                            <?php foreach ($socials as $social):
                                $socialUrl = is_array($social) && is_scalar($social['url'] ?? null) ? (string) $social['url'] : '';
                                if (!\FriendsOfRedaxo\Fields\FieldsUrl::isSafe($socialUrl)) {
                                    continue;
                                }
                                $socialPlatform = is_array($social) && is_scalar($social['platform'] ?? null) ? (string) $social['platform'] : ''; ?>
                                <a href="<?= rex_escape($socialUrl) ?>" target="_blank" rel="noopener noreferrer"
                                   title="<?= rex_escape($socialPlatform) ?>">
                                    <?= rex_escape($socialPlatform) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
