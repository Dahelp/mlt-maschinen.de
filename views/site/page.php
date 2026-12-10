<section class="page-intro shell">
    <nav class="breadcrumbs" aria-label="Brotkrumennavigation">
        <a href="/">Startseite</a>
        <span><?=e($page['title'])?></span>
    </nav>
    <h1><?=str_replace('Präzisionsschleifmaschinen','Präzisions&shy;schleif&shy;maschinen',e($page['title']))?></h1>
    <?php if($page['subtitle']):?>
    <p><?=e($page['subtitle'])?></p>
    <?php endif?>
</section>
<section class="shell content-page <?=$page['image_id']?'with-image':''?>">
    <div class="prose">
        <?=blocks($page['body'])?><?php if(!in_array($page['slug'],['impressum','datenschutz'],true)):?>
        <a href="/kontakt" class="button"><?=icon('mail')?><?=$page['slug']==='fachhaendler'?'Kontakt':'Kontakt aufnehmen'?></a>
        <?php endif?>
    </div>
    <?php if($page['image_id']):?>
    <img src="<?=media_url($page['image_id'])?>" alt="<?=e($page['title'])?>" width="900" height="800" loading="lazy" />
    <?php endif?>
</section>
