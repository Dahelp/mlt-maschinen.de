<div class="admin-page-heading">
    <div>
        <h1>Оборудование</h1>
        <p>Каталог машин, характеристики и статус наличия.</p>
    </div>
    <a href="/admin/machines/new" class="button"><?=icon('plus')?>Добавить машину</a>
</div>
<div class="list-tabs">
    <a href="/admin/machines" <?=!$archive?' aria-current="page"':''?>>Каталог</a>
    <a href="/admin/machines?status=archived" <?=$archive?' aria-current="page"':''?>>Архив</a>
</div>
<section class="panel">
    <form method="get" class="admin-search" action="/admin/machines">
        <?php if($archive):?>
        <input type="hidden" name="status" value="archived" />
        <?php endif?>
        <label>
            <?=icon('search')?>
            <span class="sr-only">Поиск машин</span>
            <input
                type="search"
                name="q"
                placeholder="Название, производитель или артикул"
                value="<?=e(is_string($_GET['q']??null)?$_GET['q']:'')?>"
            />
        </label>
        <button class="button button-secondary" type="submit">Найти</button>
    </form>
    <div class="table-scroll">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Машина</th>
                    <th>Категория</th>
                    <th>Наличие</th>
                    <th>Публикация</th>
                    <th>Изменено</th>
                    <th><span class="sr-only">Действия</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($machines as $m):?>
                <tr>
                    <td>
                        <a class="table-machine" href="/admin/machines/<?=$m['id']?>">
                            <img src="<?=media_url($m['cover_id'])?>" alt="" width="64" height="58" />
                            <span>
                                <strong><?=e($m['title'])?></strong>
                                <small><?=e($m['reference'])?></small>
                            </span>
                        </a>
                    </td>
                    <td><?=e($m['category'])?></td>
                    <td><span class="badge badge-<?=e($m['availability'])?>"><?=e(['available'=>'Доступна','reserved'=>'В резерве','sold'=>'Продана'][$m['availability']])?></span></td>
                    <td><span class="badge badge-<?=e($m['status'])?>"><?=e(status_label($m['status']))?></span></td>
                    <td class="cell-muted"><?=date_label($m['updated_at'])?></td>
                    <td>
                        <a
                            class="icon-button"
                            href="/admin/machines/<?=$m['id']?>"
                            aria-label="Редактировать <?=e($m['title'])?>"
                        >
                            <?=icon('pencil')?>
                        </a>
                    </td>
                </tr>
                <?php endforeach?>
            </tbody>
        </table>
    </div>
    <?php if(!$machines):?>
    <div class="empty-state">
        <?=icon('search')?>
        <h2>Машины не найдены</h2>
        <p>Измените запрос или добавьте первую машину.</p>
    </div>
    <?php endif?>
</section>
