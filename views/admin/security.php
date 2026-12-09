<div class="admin-page-heading">
    <div>
        <h1>Безопасность</h1>
        <p>Доступ команды, резервные копии и журнал действий.</p>
    </div>
    <form method="post" action="/admin/backup">
        <?=csrf()?>
        <button class="button" type="submit"><?=icon('archive')?>Резервная копия</button>
    </form>
</div>
<?php require ROOT_PATH.'/views/admin/errors.php';?>
<section class="panel">
    <h2>Доступ команды</h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Пользователь</th>
                    <th>E-mail</th>
                    <th>Роль</th>
                    <th>Последний вход</th>
                    <th>Доступ</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u):?>
                <tr>
                    <td><?=e($u['name'])?></td>
                    <td><?=e($u['email'])?></td>
                    <td><?=$u['role']==='owner'?'Владелец':'Редактор'?></td>
                    <td><?=date_label($u['last_login'])?:'Ещё не входил'?></td>
                    <td>
                        <?php if($u['role']==='editor'):?>
                        <form method="post">
                            <?=csrf()?>
                            <input type="hidden" name="action" value="toggle_user" />
                            <input type="hidden" name="user_id" value="<?=$u['id']?>" />
                            <button class="text-button" type="submit"><?=$u['active']?'Отключить':'Включить'?></button>
                        </form>
                        <?php else:?>Владелец<?php endif?>
                    </td>
                </tr>
                <?php endforeach?>
            </tbody>
        </table>
    </div>
    <details class="add-editor">
        <summary>Добавить редактора</summary>
        <form method="post" class="form-grid">
            <?=csrf()?>
            <label>
                Имя
                <input name="name" required maxlength="100" autocomplete="off" />
            </label>
            <label>
                E-mail
                <input name="email" type="email" required maxlength="254" autocomplete="off" />
            </label>
            <label>
                Начальный пароль
                <input
                    name="password"
                    type="password"
                    required
                    minlength="14"
                    maxlength="72"
                    autocomplete="new-password"
                />
            </label>
            <div>
                <p class="muted">
                    Редактор управляет контентом и запросами. Настройки, доступ команды и резервные копии
                    доступны только владельцу.
                </p>
                <button type="submit" class="button"><?=icon('plus')?>Добавить редактора</button>
            </div>
        </form>
    </details>
</section>
<section class="panel">
    <h2>Защита приложения</h2>
    <div class="security-grid">
        <div>
            <?=icon('shield-check')?>
            <strong>Формы и доступ</strong>
            <p>CSRF-токены, ограничение попыток входа, проверка ролей, ограниченное время сессии.</p>
        </div>
        <div>
            <?=icon('photo')?>
            <strong>Загрузка файлов</strong>
            <p>
                Проверка формата и размера. Изображения перекодируются в WebP и хранятся вне публичной папки.
            </p>
        </div>
        <div>
            <?=icon('lock')?>
            <strong><?=\Mlt\Config::local()?'Локальный режим':'Боевой режим'?></strong>
            <p><?=\Mlt\Config::local()?'Доступ только с этого компьютера. Индексация и внешние сервисы отключены.':'Доступ по HTTPS. Конфигурация, база, сессии и резервные копии хранятся вне публичной папки.'?></p>
        </div>
    </div>
</section>
<section class="panel">
    <h2>Проверка почты</h2>
    <p>Тестовое письмо на info@mlt-lifestyle.com. Обращения клиентов всегда сохраняются в CMS независимо от почтовой доставки.</p>
    <form method="post">
        <?=csrf()?>
        <input type="hidden" name="action" value="mail_test" />
        <button class="button" type="submit"><?=icon('mail')?>Отправить тестовое письмо</button>
    </form>
</section>
<section class="panel">
    <h2>Журнал действий</h2>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Когда</th>
                    <th>Кто</th>
                    <th>Действие</th>
                    <th>Объект</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($events as $event):?>
                <tr>
                    <td><?=date_label($event['created_at'])?></td>
                    <td><?=e($event['name']??'Система')?></td>
                    <td><code><?=e($event['action'])?></code></td>
                    <td><?=e($event['entity'])?></td>
                </tr>
                <?php endforeach?>
            </tbody>
        </table>
    </div>
    <?php if(!$events):?>
    <p class="muted">Журнал пока пуст.</p>
    <?php endif?>
</section>
