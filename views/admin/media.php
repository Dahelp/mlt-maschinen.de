<div class="admin-page-heading">
    <div>
        <h1>Медиатека</h1>
        <p>Фотографии оборудования. Без внешних хранилищ и CDN.</p>
    </div>
    <span class="header-count"><?=count($media)?> изображений</span>
</div>
<?php require ROOT_PATH.'/views/admin/errors.php';?>
<section class="panel upload-panel">
    <div>
        <?=icon('photo')?>
        <h2>Загрузить изображение</h2>
        <p>JPEG, PNG или WebP до 8 МБ. Файл проверяется, оптимизируется и сохраняется в WebP.</p>
    </div>
    <form method="post" enctype="multipart/form-data" class="upload-form">
        <?=csrf()?>
        <label>
            Изображение
            <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required />
        </label>
        <label>
            Описание фотографии
            <input name="alt" maxlength="300" placeholder="Например: Stephan UM 80E, вид спереди" required />
        </label>
        <button type="submit" class="button"><?=icon('plus')?>Загрузить</button>
    </form>
</section>
<div class="media-grid">
    <?php foreach($media as $image):?>
    <article class="media-item">
        <img src="<?=media_url($image['id'])?>" alt="<?=e($image['alt'])?>" width="320" height="240" loading="lazy" />
        <div>
            <strong title="<?=e($image['original_name'])?>"><?=e($image['original_name'])?></strong>
            <span><?=$image['width']?> × <?=$image['height']?> px · <?=round($image['bytes']/1024)?> КБ</span>
            <details>
                <summary>Описание и доступность</summary>
                <form method="post">
                    <?=csrf()?>
                    <input type="hidden" name="action" value="alt" />
                    <input type="hidden" name="media_id" value="<?=$image['id']?>" />
                    <label>
                        Alt-текст
                        <input name="alt" maxlength="300" value="<?=e($image['alt'])?>" />
                    </label>
                    <button class="button button-secondary" type="submit">Сохранить</button>
                </form>
            </details>
        </div>
    </article>
    <?php endforeach?>
</div>
