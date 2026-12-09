<?php if ($video): ?>
<section class="machine-video" aria-label="<?= e($video['title']) ?>">
    <div class="video-picture">
        <video controls playsinline preload="none" poster="<?= media_url($video['poster_id']) ?>" aria-label="<?= e($video['title']) ?>">
            <source src="/video/<?= $video['id'] ?>" type="video/mp4" />
            <p>
                Ihr Browser unterstützt dieses Video nicht.
                <a href="/video/<?= $video['id'] ?>">Video öffnen</a>
            </p>
        </video>
        <button type="button" class="video-play" data-video-play hidden aria-label="Video abspielen"><?= icon('player-play') ?><span>Video abspielen</span></button>
        <p class="video-error" data-video-error role="status" hidden>Das Video konnte nicht gestartet werden. Bitte nutzen Sie die Wiedergabesteuerung.</p>
    </div>
    <div class="video-copy">
        <h3><?= e($video['title']) ?></h3>
        <p>
            Das Demonstrationsvideo zeigt die Verpackungsmaschine bei der Arbeit. Ausstattung und aktuelle
            Verfügbarkeit klären wir persönlich mit Ihnen.
        </p>
        <?php if($video['machine_slug']??null): ?>
        <a class="text-link" href="/maschinen/<?= e($video['machine_slug']) ?>">Maschinendetails</a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
