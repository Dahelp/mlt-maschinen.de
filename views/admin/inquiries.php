<div class="admin-page-heading">
    <div>
        <h1>Запросы</h1>
        <p>Обращения из формы сайта с привязкой к оборудованию.</p>
    </div>
    <span class="header-count"><?=count($inquiries)?> обращений</span>
</div>
<section class="panel">
    <?php if(!$inquiries):?>
    <div class="empty-state">
        <?=icon('inbox')?>
        <h2>Пока нет запросов</h2>
        <p>Когда посетитель отправит форму, обращение появится здесь.</p>
        <a href="/kontakt" class="button button-secondary" target="_blank" rel="noopener">Открыть форму</a>
    </div>
    <?php else:?>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Клиент</th>
                    <th>Машина</th>
                    <th>Статус</th>
                    <th>Получено</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($inquiries as $inquiry):?>
                <tr>
                    <td>
                        <a href="/admin/inquiries/<?=$inquiry['id']?>">
                            <strong><?=e($inquiry['name'])?></strong>
                            <small class="table-secondary"><?=e($inquiry['email'])?></small>
                        </a>
                    </td>
                    <td><?=e($inquiry['machine_title']?:'Общий вопрос')?></td>
                    <td><span class="badge badge-<?=e($inquiry['status'])?>"><?=e(['new'=>'Новый','processing'=>'В работе','closed'=>'Завершён','spam'=>'Спам'][$inquiry['status']])?></span></td>
                    <td class="cell-muted"><?=date_label($inquiry['created_at'])?></td>
                    <td>
                        <a
                            href="/admin/inquiries/<?=$inquiry['id']?>"
                            class="icon-button"
                            aria-label="Открыть запрос"
                        >
                            <?=icon('eye')?>
                        </a>
                    </td>
                </tr>
                <?php endforeach?>
            </tbody>
        </table>
    </div>
    <?php endif?>
</section>
