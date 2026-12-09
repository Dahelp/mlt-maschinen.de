<section class="page-intro shell">
    <nav class="breadcrumbs" aria-label="Brotkrumennavigation">
        <a href="/">Startseite</a>
        <span>Maschinen</span>
    </nav>
    <h1>
        Die richtige Technik.
        <br />
        Für Ihre Produktion.
    </h1>
    <p>
        Gebrauchte Maschinen für Milch, Lebensmittel und Verpackung. Persönlich beraten, mit transparenten
        technischen Angaben.
    </p>
</section>
<section class="shell catalog-page">
    <form class="catalog-filter" method="get" action="/maschinen">
        <label class="search-field">
            <?=icon('search')?>
            <span class="sr-only">Maschinen durchsuchen</span>
            <input
                type="search"
                name="q"
                value="<?=e($query)?>"
                placeholder="Hersteller, Modell oder Maschinentyp"
            />
        </label>
        <label class="select-field">
            <span class="sr-only">Kategorie</span>
            <select name="kategorie">
                <option value="">Alle Kategorien</option>
                <?php foreach($categories as $c):?>
                <option <?=selected($c,$category)?>><?=e($c)?></option>
                <?php endforeach?>
            </select>
        </label>
        <button class="button" type="submit"><?=icon('filter')?>Auswahl anzeigen</button>
    </form>
    <div class="results-bar">
        <span><?=count($machines)?> <?=count($machines)===1?'Maschine':'Maschinen'?></span>
        <?php if($query||$category):?>
        <a href="/maschinen">Filter zurücksetzen</a>
        <?php else:?>
        <span>Preis und Verfügbarkeit auf Anfrage</span>
        <?php endif?>
    </div>
    <div class="catalog-grid"><?php foreach($machines as $machine):require ROOT_PATH.'/views/site/machine-card.php';endforeach?></div>
    <?php if(!$machines):?>
    <div class="empty-state">
        <?=icon('search')?>
        <h2>Keine passende Maschine gefunden?</h2>
        <p>Ändern Sie Ihre Auswahl oder sprechen Sie uns direkt an.</p>
        <a class="button" href="/kontakt">Kontakt aufnehmen</a>
    </div>
    <?php endif?>
</section>
