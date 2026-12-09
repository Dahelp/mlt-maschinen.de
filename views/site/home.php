<section class="hybrid-hero" aria-labelledby="hero-title">
    <img
        class="hero-background"
        src="<?= media_url((int)setting('hero_media_id')) ?>"
        alt="<?= e(setting('hero_image_alt')) ?>"
        width="1942"
        height="809"
        fetchpriority="high"
    />
    <div class="hero-panel">
        <div class="hero-copy">
            <h1 id="hero-title"><?php $heroLines = explode('. ', setting('hero_title','Gute Technik. Neue Möglichkeiten.'), 2); ?><?= e($heroLines[0]) ?><?php if (isset($heroLines[1])): ?>.<br /><?= e($heroLines[1]) ?><?php endif; ?></h1>
            <p><?= e(setting('hero_description')) ?></p>
            <div class="hero-actions">
                <a class="button" href="/maschinen">Maschinen entdecken</a>
                <a class="button button-outline" href="/kontakt">Kontakt</a>
            </div>
        </div>
    </div>
</section>
<div class="expertise-band">
    <section class="expertise-strip shell" aria-label="Unsere Leistungen">
        <div>
            <?= icon('building-factory-2') ?>
            <span>
                <strong>Maschinenhandel</strong>
                Gebrauchte Technik für die Lebensmittelproduktion
            </span>
        </div>
        <div>
            <?= icon('tools') ?>
            <span>
                <strong>Werkstatt &amp; Service</strong>
                Prüfung, Instandsetzung und Anpassung
            </span>
        </div>
        <div>
            <?= icon('map-pin') ?>
            <span>
                <strong>Besichtigung in Dresden</strong>
                Maschinen vor Ort ansehen und persönlich besprechen
            </span>
        </div>
    </section>
</div>
<section class="catalog-section homepage-catalog shell">
    <div class="section-heading">
        <h2>Bereit für Ihren nächsten Einsatz.</h2>
        <p>
            Ausgewählte Lebensmittelmaschinen aus unserem Sortiment.
            <br />
            Mit den Details, die für Ihre Entscheidung zählen.
        </p>
    </div>
    <?php if(!$machines): ?>
    <p class="catalog-empty">
        Unser aktuelles Angebot finden Sie im Maschinenkatalog. Gerne helfen wir Ihnen bei der Suche.
    </p>
    <?php endif; ?>
    <div class="featured-grid"><?php foreach($machines as $machine): require ROOT_PATH.'/views/site/machine-card.php'; endforeach; ?></div>
    <a class="text-link catalogue-all" href="/maschinen">Alle Maschinen ansehen</a>
</section>
<div class="service-band">
    <section class="service-section shell">
        <div class="service-photo">
            <img
                src="<?= media_url((int)setting('workshop_media')) ?>"
                alt="Arbeiten an der Steuerung einer Lebensmittelmaschine"
                width="900"
                height="600"
                loading="lazy"
            />
        </div>
        <div class="service-copy">
            <h2>
                Technik erhalten.
                <br />
                Möglichkeiten schaffen.
            </h2>
            <p>
                Wir reparieren, überholen und passen Lebensmittel- und Verpackungsmaschinen an. Mit
                technischem Verständnis und einem klaren Blick auf Ihren Einsatz.
            </p>
            <a class="button" href="/service">Unser Service</a>
        </div>
    </section>
</div>
<?php if($video): ?>
<section class="home-video-section shell">
    <h2>Technik in Bewegung.</h2>
    <?php require ROOT_PATH.'/views/site/video.php'; ?>
</section>
<?php endif; ?>
<section class="contact-band">
    <div class="contact-band-inner shell">
        <div>
            <h2>Sprechen wir über Ihre Maschine.</h2>
            <p>Ob Kauf, Verkauf oder Service: Wir sind persönlich für Sie da.</p>
        </div>
        <a class="button" href="/kontakt">Kontakt</a>
    </div>
</section>
