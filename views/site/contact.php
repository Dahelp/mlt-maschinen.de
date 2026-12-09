<section class="page-intro shell">
    <nav class="breadcrumbs" aria-label="Brotkrumennavigation">
        <a href="/">Startseite</a>
        <span>Kontakt</span>
    </nav>
    <h1>
        Ihr Anliegen.
        <br />
        Unser nächstes Gespräch.
    </h1>
    <p>Fragen zur Maschine, zum Service oder zum Verkauf? Beschreiben Sie uns kurz, worum es geht.</p>
</section>
<section class="contact-layout shell">
    <aside class="contact-card">
        <h2>MLT Maschinenhandel</h2>
        <p><?=e(setting('address'))?></p>
        <a href="tel:<?=e(telephone(setting('phone')))?>"><?=icon('phone')?><?=e(setting('phone'))?></a>
        <a href="mailto:<?=e(setting('email'))?>"><?=icon('mail')?><?=e(setting('email'))?></a>
        <div class="contact-note">
            <?=icon('map-pin')?>
            <div>
                <strong>Besichtigung in Dresden</strong>
                <p>Bitte vereinbaren Sie Ihren Besuch vorab mit uns.</p>
            </div>
        </div>
    </aside>
    <form class="contact-form" method="post" action="/kontakt">
        <?=csrf()?><?php $issued=(string)time();?>
        <input type="hidden" name="_issued" value="<?=$issued?>" />
        <input type="hidden" name="_signature" value="<?=e(hash_hmac('sha256',$issued,\Mlt\Security::token()))?>" />
        <input type="hidden" name="machine_id" value="<?=e($machine['id']??0)?>" />
        <div class="honeypot" aria-hidden="true">
            <label>
                Website
                <input name="website" tabindex="-1" autocomplete="off" />
            </label>
        </div>
        <?php if($machine):?>
        <div class="request-context">
            <?=icon('package')?>
            <div>
                <span>Ihre Anfrage zur Maschine</span>
                <strong><?=e($machine['title'])?></strong>
                <small>Referenz <?=e($machine['reference'])?></small>
            </div>
        </div>
        <?php endif?><?php if($errors):?>
        <div class="form-errors" role="alert">
            <strong>Bitte prüfen Sie Ihre Angaben.</strong>
            <ul>
                <?php foreach($errors as $error):?>
                <li><?=e($error)?></li>
                <?php endforeach?>
            </ul>
        </div>
        <?php endif?>
        <div class="form-grid">
            <label>
                Ihr Name
                <span>*</span>
                <input name="name" autocomplete="name" required maxlength="120" value="<?=e(old('name'))?>" />
            </label>
            <label>
                E-Mail
                <span>*</span>
                <input
                    type="email"
                    name="email"
                    autocomplete="email"
                    required
                    maxlength="254"
                    value="<?=e(old('email'))?>"
                />
            </label>
        </div>
        <label>
            Telefon
            <small>optional</small>
            <input type="tel" name="phone" autocomplete="tel" maxlength="80" value="<?=e(old('phone'))?>" />
        </label>
        <label>
            Ihre Nachricht
            <span>*</span>
            <textarea
                name="message"
                rows="6"
                required
                minlength="10"
                maxlength="8000"
                placeholder="Was möchten Sie über die Maschine oder unseren Service wissen?"
            >
<?=e(old('message'))?></textarea>
        </label>
        <label class="checkbox-label">
            <input type="checkbox" name="privacy" value="1" required<?=checked(old('privacy'))?> />
            <span>
                Ich habe die
                <a href="/datenschutz">Datenschutzhinweise</a>
                gelesen und stimme der Verarbeitung meiner Angaben zur Bearbeitung der Anfrage zu.
            </span>
        </label>
        <button class="button" type="submit"><?=icon('mail')?>Anfrage senden</button>
        <p class="form-note">Ihre Anfrage ist unverbindlich. Felder mit * sind erforderlich.</p>
    </form>
</section>
