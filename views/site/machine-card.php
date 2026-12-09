<article class="machine-card">
    <a class="machine-image" href="/maschinen/<?=e($machine['slug'])?>">
        <img src="<?=media_url($machine['cover_id'])?>" alt="<?=e($machine['title'].' Lebensmittelmaschine')?>" width="700" height="600" loading="lazy" />
    </a>
    <div class="machine-card-body">
        <div class="machine-meta">
            <span><?=e($machine['category'])?></span>
            <span class="availability availability-<?=e($machine['availability'])?>"><?=e(status_label($machine['availability']))?></span>
        </div>
        <h3><a href="/maschinen/<?=e($machine['slug'])?>"><?=e($machine['title'])?></a></h3>
        <p><?=e($machine['excerpt'])?></p>
        <div class="machine-card-bottom">
            <span><?=e($machine['condition_text'])?></span>
            <a class="card-link" href="/maschinen/<?=e($machine['slug'])?>" aria-label="Details zu <?=e($machine['title'])?>">
                <?=icon('plus')?>
                <span>Details</span>
            </a>
        </div>
    </div>
</article>
