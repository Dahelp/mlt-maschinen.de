<?php
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
$siteTitle=preg_replace('/\s*\|\s*MLT$/u','',$title??'MLT').' | '.setting('seo_suffix','MLT Maschinenhandel');
$canonical=\Mlt\Config::base().($path==='/'?'/':rtrim($path,'/'));
?>
<!doctype html>
<html lang="de" data-design="silver">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title><?= e($siteTitle) ?></title>
        <meta name="description" content="<?= e($description??setting('home_description')) ?>" />
        <meta name="robots" content="<?= \Mlt\Config::local()?'noindex,nofollow':'index,follow' ?>" />
        <link rel="canonical" href="<?= e($canonical) ?>" />
        <meta property="og:title" content="<?= e($siteTitle) ?>" />
        <meta property="og:description" content="<?= e($description??setting('home_description')) ?>" />
        <meta property="og:type" content="website" />
        <meta property="og:url" content="<?= e($canonical) ?>" />
        <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml" />
        <link rel="preload" href="/assets/fonts/manrope.ttf" as="font" type="font/ttf" crossorigin />
        <link rel="stylesheet" href="/assets/site.css" />
        <link rel="stylesheet" href="/theme.css" />
        <link rel="stylesheet" href="/assets/silver.css?v=<?= e(substr(hash_file('sha256',ROOT_PATH.'/public/assets/silver.css'),0,12)) ?>" />
        <script src="/assets/app.js" defer></script>
    </head>
    <body class="site-silver">
        <a class="skip-link" href="#main">Zum Inhalt</a>
        <header class="site-header">
            <div class="header-inner">
                <a class="brand" href="/" aria-label="MLT Maschinenhandel Startseite">
                    <span class="brand-mark">
                        MLT
                        <span class="brand-square"></span>
                    </span>
                    <span class="brand-copy">
                        Maschinenhandel
                        <br />
                        <span>Präzision im Detail</span>
                    </span>
                </a>
                <button
                    class="menu-toggle icon-button"
                    type="button"
                    data-menu-toggle
                    aria-controls="main-nav"
                    aria-expanded="false"
                    aria-label="Menü öffnen"
                >
                    <?= icon('menu-2') ?>
                </button>
                <nav id="main-nav" aria-label="Hauptnavigation">
                    <a href="/maschinen" <?=($path==='/maschinen'||str_starts_with($path,'/maschinen/'))?' aria-current="page"':''?>>Maschinen</a>
                    <a href="/service" <?=$path==='/service'?' aria-current="page"':''?>>Service</a>
                    <a href="/fachhaendler" <?=$path==='/fachhaendler'?' aria-current="page"':''?>>Fachhändler</a>
                    <a class="button button-small" href="/kontakt">Kontakt</a>
                </nav>
            </div>
        </header>
        <main id="main"><?= $content ?></main>
        <section class="contact-band">
            <div class="contact-band-inner shell">
                <div>
                    <h2>Sprechen wir über Ihre Maschine.</h2>
                    <p>Ob Kauf, Verkauf oder Service: Wir sind persönlich für Sie da.</p>
                </div>
                <a class="button" href="/kontakt">Kontakt</a>
            </div>
        </section>
        <footer class="site-footer">
            <div class="footer-main shell">
                <a class="brand footer-brand" href="/">
                    <span class="brand-mark">
                        MLT
                        <span class="brand-square"></span>
                    </span>
                    <span class="brand-copy">
                        Maschinenhandel
                        <br />
                        <span>Präzision im Detail</span>
                    </span>
                </a>
                <div class="footer-company">
                    <strong><?= e(setting('company')) ?></strong>
                    <span><?= e(setting('address')) ?></span>
                </div>
                <div class="footer-details">
                    <a href="tel:<?= e(telephone(setting('phone'))) ?>"><?= icon('phone') ?><?= e(setting('phone')) ?></a>
                    <a href="mailto:<?= e(setting('email')) ?>"><?= icon('mail') ?><?= e(setting('email')) ?></a>
                </div>
                <div class="footer-legal">
                    <a href="/impressum">Impressum</a>
                    <a href="/datenschutz">Datenschutz</a>
                    <small>© <?= date('Y') ?> MLT</small>
                </div>
            </div>
        </footer>
        <dialog class="gallery-dialog" data-gallery-dialog aria-label="Maschinenfoto">
            <div class="gallery-top">
                <span data-gallery-caption>Maschinenfoto</span>
                <button type="button" class="icon-button" data-gallery-close aria-label="Foto schließen">
                    <?= icon('x') ?>
                </button>
            </div>
            <img alt="" data-gallery-image />
            <div class="gallery-controls">
                <button type="button" class="button button-outline" data-gallery-prev>Vorheriges Foto</button>
                <button type="button" class="button button-outline" data-gallery-next>Nächstes Foto</button>
            </div>
        </dialog>
    </body>
</html>
