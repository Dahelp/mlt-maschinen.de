<?php $current=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);$counts=\Mlt\Repository::counts();$notice=flash();?>
<!doctype html>
<html lang="ru">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <meta name="robots" content="noindex,nofollow" />
        <title><?=e($title)?> · MLT Studio</title>
        <link rel="icon" href="/assets/favicon.svg" />
        <link rel="stylesheet" href="/assets/admin.css" />
        <link rel="stylesheet" href="/theme.css" />
        <script src="/assets/admin.js" defer></script>
    </head>
    <body class="admin-body">
        <a class="skip-link" href="#admin-main">К содержимому</a>
        <aside class="admin-sidebar" id="admin-sidebar">
            <a class="admin-brand" href="/admin">
                <span>
                    MLT
                    <span class="brand-square"></span>
                </span>
                <small>Управление сайтом</small>
            </a>
            <nav aria-label="Разделы управления">
                <?php foreach([['/admin','layout-dashboard','Обзор'],['/admin/homepage','grid-dots','Главная страница'],['/admin/machines','settings-cog','Оборудование'],['/admin/pages','files','Страницы'],['/admin/media','photo','Медиатека'],['/admin/inquiries','inbox','Запросы']] as [$url,$ico,$label]):?>
                <a href="<?=$url?>" <?=($url==='/admin'?$current===$url:str_starts_with($current,$url))?' aria-current="page"':''?>>
                    <?=icon($ico)?>
                    <span><?=$label?></span>
                    <?php if($url==='/admin/inquiries'&&$counts['inquiries']):?>
                    <span class="nav-count"><?=$counts['inquiries']?></span>
                    <?php endif?>
                </a>
                <?php endforeach?><?php if($user['role']==='owner'):?>
                <div class="nav-divider"></div>
                <a href="/admin/settings" <?=$current==='/admin/settings'?' aria-current="page"':''?>><?=icon('settings')?>Настройки</a>
                <a href="/admin/security" <?=$current==='/admin/security'?' aria-current="page"':''?>><?=icon('shield-check')?>Безопасность</a>
                <?php endif?>
            </nav>
            <div class="sidebar-bottom">
                <a href="/" target="_blank" rel="noopener"><?=icon('eye')?>Открыть сайт</a>
                <div class="admin-identity">
                    <span class="initial-avatar"><?=e(mb_substr($user['name'],0,1))?></span>
                    <a href="/admin/account">
                        <strong><?=e($user['name'])?></strong>
                        <small><?=$user['role']==='owner'?'Владелец':'Редактор'?></small>
                    </a>
                    <form method="post" action="/admin/logout">
                        <?=csrf()?>
                        <button type="submit" class="text-button" aria-label="Выйти">Выйти</button>
                    </form>
                </div>
            </div>
        </aside>
        <div class="admin-workspace">
            <header class="admin-topbar">
                <button
                    class="icon-button admin-menu-toggle"
                    data-admin-menu
                    aria-controls="admin-sidebar"
                    aria-expanded="false"
                    aria-label="Разделы управления"
                >
                    <?=icon('menu-2')?>
                </button>
                <span>MLT / <?=e($title)?></span>
                <div class="topbar-context"><?=icon('lock')?><?=\Mlt\Config::local()?'Локальная среда':'Боевой сайт · HTTPS'?></div>
            </header>
            <main id="admin-main" class="admin-main">
                <?php if($notice):?>
                <div class="notice notice-<?=e($notice['kind'])?>" role="status">
                    <?=icon('circle-check')?><?=e($notice['text'])?>
                </div>
                <?php endif?><?=$content?>
            </main>
            <footer class="admin-footer">
                <span>MLT Studio</span>
                <span>Контент, оборудование и запросы в одном месте</span>
            </footer>
        </div>
    </body>
</html>
