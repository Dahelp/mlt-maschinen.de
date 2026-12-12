<section class="shell product-page">
    <nav class="breadcrumbs" aria-label="Brotkrumennavigation">
        <a href="/">Startseite</a>
        <a href="/maschinen">Maschinen</a>
        <span><?=e($machine['title'])?></span>
    </nav>
    <div class="product-intro">
        <div class="product-gallery" data-gallery>
            <button
                class="product-cover"
                type="button"
                data-gallery-item
                data-image="<?=media_url($machine['cover_id'])?>"
                data-alt="<?=e($machine['title'])?>"
                aria-label="Foto von <?=e($machine['title'])?> vergrößern"
            >
                <img
                    src="<?=media_url($machine['cover_id'])?>"
                    alt="<?=e($machine['title'])?>"
                    width="1000"
                    height="900"
                    fetchpriority="high"
                />
                <span class="enlarge-label"><?=icon('plus')?>Foto vergrößern</span>
            </button>
            <div class="product-thumbnails">
                <?php foreach($gallery as $image):?>
                <button
                    type="button"
                    data-gallery-item
                    data-image="<?=media_url($image['id'])?>"
                    data-alt="<?=e($image['alt'])?>"
                    aria-label="<?=e($image['alt'])?> vergrößern"
                >
                    <img
                        src="<?=media_url($image['id'])?>"
                        alt="<?=e($image['alt'])?>"
                        width="160"
                        height="140"
                        loading="lazy"
                    />
                </button>
                <?php endforeach?>
            </div>
        </div>
        <div class="product-summary">
            <div class="product-category">
                <span><?=e($machine['category'])?></span>
                <span class="availability availability-<?=e($machine['availability'])?>"><?=e(status_label($machine['availability']))?></span>
            </div>
            <h1><?=e($machine['title'])?></h1>
            <p class="product-lead"><?=e($machine['excerpt'])?></p>
            <dl class="product-facts">
                <?php if(trim($machine['manufacturer']) !== ''): ?>
                <div>
                    <dt>Hersteller</dt>
                    <dd><?=e($machine['manufacturer'])?></dd>
                </div>
                <?php endif; ?>
                <div>
                    <dt>Modell</dt>
                    <dd><?=e($machine['model'])?></dd>
                </div>
                <div>
                    <dt>Zustand / Ausführung</dt>
                    <dd><?=e($machine['condition_text'])?></dd>
                </div>
                <?php if($machine['year']):?>
                <div>
                    <dt>Baujahr</dt>
                    <dd><?=e($machine['year'])?></dd>
                </div>
                <?php endif?>
                <div>
                    <dt>Referenz</dt>
                    <dd><?=e($machine['reference'])?></dd>
                </div>
            </dl>
            <div class="product-inquiry">
                <strong>Preis auf Anfrage</strong>
                <p>Wir klären Verfügbarkeit und Lieferumfang persönlich mit Ihnen.</p>
                <a class="button" href="/kontakt?maschine=<?=$machine['id']?>">
                    <?=icon('mail')?>Diese Maschine anfragen
                </a>
                <a class="product-phone" href="tel:<?=e(telephone(setting('phone')))?>"><?=icon('phone')?><?=e(setting('phone'))?></a>
            </div>
        </div>
    </div>
    <div class="product-details">
        <section>
            <h2>Über diese Maschine</h2>
            <div class="prose"><?=blocks($machine['description'])?></div>
        </section>
        <section>
            <h2>Technische Daten</h2>
            <dl class="spec-grid">
                <?php foreach($machine['specs'] as $spec):?>
                <div>
                    <dt><?=e($spec['label'])?></dt>
                    <dd><?=e($spec['value'])?></dd>
                </div>
                <?php endforeach?>
            </dl>
        </section>
    </div>
    <?php $video=$video??\Mlt\Repository::video($machine['video_id']??null); if($video): ?>
    <div class="product-video-section">
        <h2>Die Maschine im Einsatz</h2>
        <?php require ROOT_PATH.'/views/site/video.php'; ?>
    </div>
    <?php endif; ?>
</section>
