<?php $p=$page??[];?>
<div class="admin-page-heading">
    <div>
        <a href="/admin/pages" class="muted-link">Страницы</a>
        <h1><?=e($p['title']??'Новая страница')?></h1>
    </div>
    <?php if($p):?>
    <a
        class="button button-secondary"
        href="/admin/preview/pages/<?=$p['id']?>"
        target="_blank"
        rel="noopener"
    >
        <?=icon('eye')?>Предпросмотр
    </a>
    <?php endif?>
</div>
<?php require ROOT_PATH.'/views/admin/errors.php';?>
<form method="post" class="editor-layout" data-editor-form>
    <?=csrf()?>
    <input type="hidden" name="version" value="<?=e($p['version']??0)?>" />
    <div class="editor-main">
        <section class="panel">
            <h2>Содержание страницы</h2>
            <label>
                Заголовок
                <input name="title" required maxlength="240" value="<?=e(old('title',$p['title']??''))?>" />
            </label>
            <label>
                Вступление
                <textarea name="subtitle" rows="3" maxlength="800"><?=e(old('subtitle',$p['subtitle']??''))?></textarea>
            </label>
            <label>
                Текст
                <textarea name="body" rows="16" maxlength="30000"><?=e(old('body',$p['body']??''))?></textarea>
                <small>
                    Разделяйте абзацы пустой строкой. Текст выводится безопасно, без выполнения HTML.
                </small>
            </label>
        </section>
        <section class="panel">
            <h2>Адрес и SEO</h2>
            <label>
                URL
                <input
                    name="slug"
                    required
                    pattern="[a-z0-9]+(-[a-z0-9]+)*"
                    maxlength="120"
                    value="<?=e(old('slug',$p['slug']??''))?>"
                />
            </label>
            <label>
                Заголовок для поиска
                <input name="seo_title" maxlength="240" value="<?=e(old('seo_title',$p['seo_title']??''))?>" />
            </label>
            <label>
                Описание для поиска
                <textarea name="seo_description" rows="3" maxlength="500"><?=e(old('seo_description',$p['seo_description']??''))?></textarea>
            </label>
        </section>
    </div>
    <aside class="editor-aside">
        <section class="panel publication-panel">
            <h2>Публикация</h2>
            <label>
                Статус
                <select name="status">
                    <?php foreach(['draft'=>'Черновик','published'=>'Опубликовано','archived'=>'В архиве'] as $k=>$label):?>
                    <option value="<?=$k?>" <?=selected(old('status',$p['status']??'draft'),$k)?>><?=$label?></option>
                    <?php endforeach?>
                </select>
            </label>
            <button class="button" type="submit"><?=icon('check')?>Сохранить</button>
        </section>
        <section class="panel">
            <h2>Изображение</h2>
            <label>
                <span class="sr-only">Изображение страницы</span>
                <select name="image_id" data-cover-select>
                    <option value="">Без изображения</option>
                    <?php foreach($media as $image):?>
                    <option value="<?=$image['id']?>" <?=selected(old('image_id',$p['image_id']??''),$image['id'])?>><?=e($image['original_name'])?></option>
                    <?php endforeach?>
                </select>
            </label>
            <img
                class="cover-preview"
                src="<?=media_url((int)old('image_id',$p['image_id']??0))?>"
                data-cover-preview
                alt="Изображение страницы"
                width="280"
                height="230"
            />
        </section>
    </aside>
</form>
