<div class="admin-page-heading">
    <div>
        <a href="/admin/inquiries" class="muted-link">Все запросы</a>
        <h1><?=e($inquiry['name'])?></h1>
        <p><?=date_label($inquiry['created_at'])?></p>
    </div>
</div>
<div class="editor-layout">
    <section class="panel inquiry-message">
        <span class="section-label">Обращение клиента</span>
        <h2><?=e($inquiry['machine_title']?:'Общий вопрос')?></h2>
        <dl class="contact-data">
            <div>
                <dt>E-mail</dt>
                <dd><a href="mailto:<?=e($inquiry['email'])?>"><?=e($inquiry['email'])?></a></dd>
            </div>
            <div>
                <dt>Телефон</dt>
                <dd><?=e($inquiry['phone']?:'Не указан')?></dd>
            </div>
        </dl>
        <div class="message-body"><?=blocks($inquiry['message'])?></div>
        <p class="muted">Уведомление: <?=e(['inbox'=>'сохранено во входящих','sending'=>'передача в почту','submitted'=>'передано почтовому серверу','failed'=>'не отправлено; обращение сохранено'][$inquiry['notification_state']??'inbox'])?></p>
        <?php if($inquiry['machine_id']):?>
        <a class="button button-secondary" href="/admin/machines/<?=$inquiry['machine_id']?>">Открыть машину</a>
        <?php endif?>
    </section>
    <aside>
        <form class="panel" method="post">
            <?=csrf()?>
            <h2>Обработка запроса</h2>
            <label>
                Статус
                <select name="status">
                    <?php foreach(['new'=>'Новый','processing'=>'В работе','closed'=>'Завершён','spam'=>'Спам'] as $key=>$label):?>
                    <option value="<?=$key?>" <?=selected($inquiry['status'],$key)?>><?=$label?></option>
                    <?php endforeach?>
                </select>
            </label>
            <label>
                Внутренняя заметка
                <textarea name="notes" rows="7" maxlength="10000"><?=e($inquiry['notes'])?></textarea>
                <small>Не отображается на сайте.</small>
            </label>
            <button class="button" type="submit"><?=icon('check')?>Сохранить</button>
        </form>
    </aside>
</div>
