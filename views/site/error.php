<section class="shell confirmation">
    <span class="error-code"><?=e($code)?></span>
    <h1><?=$code===404?'Hier geht es nicht weiter.':'Die Anfrage konnte nicht verarbeitet werden.'?></h1>
    <p><?=e($message)?></p>
    <a class="button" href="/">Zur Startseite</a>
</section>
