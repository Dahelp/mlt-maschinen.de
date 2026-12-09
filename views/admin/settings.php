<div class="admin-page-heading">
    <div>
        <h1>Настройки сайта</h1>
        <p>Контакты, главная страница и фирменный цвет.</p>
    </div>
</div>
<?php require ROOT_PATH.'/views/admin/errors.php';?>
<form method="post" class="editor-layout" data-editor-form>
    <?=csrf()?>
    <div class="editor-main">
        <section class="panel">
            <h2>Компания и контакты</h2>
            <?php foreach(['company'=>'Название компании','email'=>'E-mail','phone'=>'Телефон','mobile'=>'Мобильный телефон','address'=>'Адрес'] as $key=>$label):?>
            <label>
                <?=$label?>
                <input
                    name="<?=$key?>"
                    <?=$key==='email'?' type="email"':''?>
                    value="<?=e(old($key,$settings[$key]??''))?>"
                    maxlength="800"
                    required
                />
            </label>
            <?php endforeach?>
        </section>
        <section class="panel">
            <h2>Главная страница</h2>
            <label>
                Основной заголовок
                <input name="hero_title" required value="<?=e(old('hero_title',$settings['hero_title']))?>" maxlength="240" />
            </label>
            <label>
                Вступление
                <textarea name="hero_description" rows="3" maxlength="800"><?=e(old('hero_description',$settings['hero_description']))?></textarea>
            </label>
            <label>
                SEO-заголовок
                <input name="home_title" value="<?=e(old('home_title',$settings['home_title']))?>" maxlength="240" />
            </label>
            <label>
                SEO-описание
                <textarea name="home_description" rows="3" maxlength="800"><?=e(old('home_description',$settings['home_description']))?></textarea>
            </label>
            <label>
                Подпись в заголовках страниц
                <input name="seo_suffix" value="<?=e(old('seo_suffix',$settings['seo_suffix']))?>" maxlength="200" />
            </label>
        </section>
    </div>
    <aside class="editor-aside">
        <section class="panel publication-panel">
            <h2>Оформление</h2>
            <label>
                Акцентный цвет
                <input type="color" name="accent_color" value="<?=e(old('accent_color',$settings['accent_color']))?>" />
            </label>
            <p class="muted">Текущая палитра: Black, Silver, Dark Gray, Tiffany Green и White.</p>
            <div class="palette-preview" aria-label="Цветовая палитра">
                <span></span>
                <span></span>
                <span></span>
                <span></span>
                <span></span>
            </div>
            <button class="button" type="submit"><?=icon('check')?>Сохранить настройки</button>
        </section>
        <section class="panel">
            <h2>Доставка запросов</h2>
            <p><?=\Mlt\Config::get('contact_delivery','inbox')==='mail'?'Обращения сохраняются в CMS; уведомления передаются почтовому серверу для info@mlt-lifestyle.com.':'Обращения сохраняются в CMS. Отправка писем наружу отключена.'?></p>
            <a href="/admin/inquiries" class="muted-link">Открыть входящие</a>
        </section>
    </aside>
</form>
