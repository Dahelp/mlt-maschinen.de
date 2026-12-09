<div class="admin-page-heading">
    <div>
        <h1>Страницы</h1>
        <p>Информация о компании, услуги и юридические тексты.</p>
    </div>
    <a href="/admin/pages/new" class="button"><?=icon('plus')?>Новая страница</a>
</div>
<div class="list-tabs">
    <a href="/admin/pages" <?=!$archive?' aria-current="page"':''?>>Страницы</a>
    <a href="/admin/pages?status=archived" <?=$archive?' aria-current="page"':''?>>Архив</a>
</div>
<section class="panel">
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Страница</th>
                    <th>URL</th>
                    <th>Статус</th>
                    <th>Изменено</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($pages as $page):?>
                <tr>
                    <td>
                        <a href="/admin/pages/<?=$page['id']?>"><strong><?=e($page['title'])?></strong></a>
                    </td>
                    <td class="cell-muted">/<?=e($page['slug'])?></td>
                    <td><span class="badge badge-<?=e($page['status'])?>"><?=e(status_label($page['status']))?></span></td>
                    <td class="cell-muted"><?=date_label($page['updated_at'])?></td>
                    <td>
                        <a
                            class="icon-button"
                            href="/admin/pages/<?=$page['id']?>"
                            aria-label="Редактировать <?=e($page['title'])?>"
                        >
                            <?=icon('pencil')?>
                        </a>
                    </td>
                </tr>
                <?php endforeach?>
            </tbody>
        </table>
    </div>
</section>
