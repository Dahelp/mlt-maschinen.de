<div class="admin-page-heading">
    <div>
        <span class="section-label">Рабочее пространство</span>
        <h1>Всё под контролем.</h1>
        <p>Состояние каталога и последние обращения.</p>
    </div>
    <a class="button" href="/admin/machines/new"><?=icon('plus')?>Добавить машину</a>
</div>
<div class="stat-grid">
    <?php foreach([['Опубликовано машин',$counts['machines'],'settings-cog','/admin/machines'],['Новые запросы',$counts['inquiries'],'inbox','/admin/inquiries'],['Изображений',$counts['media'],'photo','/admin/media'],['Черновиков',$counts['drafts'],'file-text','/admin/machines']] as [$label,$value,$ico,$link]):?>
    <a href="<?=$link?>" class="stat-tile">
        <div>
            <?=icon($ico)?>
            <span><?=$label?></span>
        </div>
        <strong><?=$value?></strong>
    </a>
    <?php endforeach?>
</div>
<div class="dashboard-grid">
    <section class="panel">
        <div class="panel-heading">
            <h2>Последние запросы</h2>
            <a href="/admin/inquiries">Все запросы</a>
        </div>
        <?php if($recent):?>
        <div class="inquiry-rows">
            <?php foreach($recent as $inquiry):?>
            <a href="/admin/inquiries/<?=$inquiry['id']?>">
                <span class="inquiry-initial"><?=e(mb_substr($inquiry['name'],0,1))?></span>
                <div>
                    <strong><?=e($inquiry['name'])?></strong>
                    <p><?=e($inquiry['machine_title']?:'Общий вопрос')?></p>
                </div>
                <time><?=date_label($inquiry['created_at'])?></time>
            </a>
            <?php endforeach?>
        </div>
        <?php else:?>
        <div class="empty-state">
            <?=icon('inbox')?>
            <h3>Здесь появятся обращения</h3>
            <p>Запросы из формы сайта автоматически сохраняются в CMS.</p>
            <a class="button button-secondary" href="/kontakt" target="_blank" rel="noopener">
                Посмотреть форму
            </a>
        </div>
        <?php endif?>
    </section>
    <section class="panel quick-actions">
        <h2>Продолжить работу</h2>
        <a href="/admin/machines">
            <?=icon('settings-cog')?>
            <span>
                <strong>Управление каталогом</strong>
                <small>Характеристики, наличие и фотографии</small>
            </span>
        </a>
        <a href="/admin/pages">
            <?=icon('files')?>
            <span>
                <strong>Страницы сайта</strong>
                <small>Тексты, изображения и SEO</small>
            </span>
        </a>
        <a href="/admin/media">
            <?=icon('photo')?>
            <span>
                <strong>Медиатека</strong>
                <small>Локальные изображения в формате WebP</small>
            </span>
        </a>
    </section>
</div>
<section class="panel environment-panel">
    <div>
        <?=icon('info-circle')?>
        <div>
            <h2><?=\Mlt\Config::local()?'Локальная разработка':'Сайт опубликован'?></h2>
            <p>
                <?=\Mlt\Config::local()?'Сайт закрыт от индексации. Запросы сохраняются в CMS, внешняя отправка писем отключена.':'Сайт доступен по HTTPS. Обращения сохраняются во входящих; статус почтового уведомления виден в карточке обращения.'?>
            </p>
        </div>
    </div>
    <span class="environment-tag"><?=\Mlt\Config::local()?'Только на этом компьютере':'mlt-maschinen.de'?></span>
</section>
<section class="panel">
    <div class="panel-heading">
        <h2>Последние изменения</h2>
        <a href="/admin/security">Журнал действий</a>
    </div>
    <?php foreach($activity as $item):?>
    <div class="activity-row">
        <?=icon('clock')?>
        <span>
            <?=e($item['action'])?>
            <small><?=e($item['entity'])?></small>
        </span>
        <span><?=e($item['name']??'Система')?></span>
        <time><?=date_label($item['created_at'])?></time>
    </div>
    <?php endforeach?><?php if(!$activity):?>
    <p class="muted">Изменения будут отображаться после начала работы.</p>
    <?php endif?>
</section>
