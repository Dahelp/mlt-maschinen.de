<?php $m=$machine??[];$gallery=old('gallery',$_SERVER['REQUEST_METHOD']==='POST'?[]:($m['gallery']??[]));if(!is_array($gallery))$gallery=[];?>
<div class="admin-page-heading">
    <div>
        <a class="muted-link" href="/admin/machines">Оборудование</a>
        <h1><?=e($m['title']??'Новая машина')?></h1>
    </div>
    <?php if($m):?>
    <a
        class="button button-secondary"
        href="/admin/preview/machines/<?=$m['id']?>"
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
    <input type="hidden" name="version" value="<?=e($m['version']??0)?>" />
    <div class="editor-main">
        <section class="panel">
            <h2>Основная информация</h2>
            <label>
                Название машины
                <input name="title" required maxlength="240" value="<?=e(old('title',$m['title']??''))?>" />
            </label>
            <div class="form-grid">
                <label>
                    Производитель
                    <input name="manufacturer" maxlength="240" value="<?=e(old('manufacturer',$m['manufacturer']??''))?>" />
                </label>
                <label>
                    Модель
                    <input name="model" maxlength="200" value="<?=e(old('model',$m['model']??''))?>" />
                </label>
                <label>
                    Артикул
                    <input name="reference" maxlength="100" value="<?=e(old('reference',$m['reference']??''))?>" />
                </label>
                <label>
                    Категория
                    <input
                        name="category"
                        maxlength="160"
                        list="machine-categories"
                        value="<?=e(old('category',$m['category']??''))?>"
                    />
                    <datalist id="machine-categories">
                        <?php foreach(['Prozesstechnik','Abfülltechnik','Verpackungstechnik','Schneidtechnik','Kontrolltechnik'] as $c):?>
                        <option value="<?=$c?>"><?php endforeach?></option>
                    </datalist>
                </label>
                <label>
                    Год выпуска
                    <input name="year" maxlength="30" value="<?=e(old('year',$m['year']??''))?>" />
                </label>
                <label>
                    Состояние
                    <input name="condition_text" maxlength="300" value="<?=e(old('condition_text',$m['condition_text']??''))?>" />
                </label>
            </div>
            <label>
                Краткое описание
                <textarea name="excerpt" rows="3" maxlength="1000"><?=e(old('excerpt',$m['excerpt']??''))?></textarea>
                <small>Отображается в карточке каталога.</small>
            </label>
            <label>
                Подробное описание
                <textarea name="description" rows="9" maxlength="16000"><?=e(old('description',$m['description']??''))?></textarea>
                <small>Абзацы разделяются пустой строкой. HTML не выполняется.</small>
            </label>
        </section>
        <section class="panel">
            <h2>Технические характеристики</h2>
            <p class="muted">Один параметр в строке: название | значение.</p>
            <label>
                <span class="sr-only">Характеристики</span>
                <textarea name="specs" rows="10" class="spec-editor" placeholder="Leistung | 600 kg/h">
<?=e(old('specs',implode("\n",array_map(fn($s)=>$s['label'].' | '.$s['value'],$m['specs']??[]))))?></textarea>
            </label>
        </section>
        <section class="panel">
            <h2>Фотогалерея</h2>
            <p class="muted">
                Выберите фотографии из медиатеки. Их порядок соответствует порядку в медиатеке.
            </p>
            <details class="media-selector">
                <summary>
                    Выбрать фотографии
                    <span><?=count($gallery)?> выбрано</span>
                </summary>
                <div class="media-picker-grid">
                    <?php foreach($media as $image):?>
                    <label class="media-choice">
                        <input type="checkbox" name="gallery[]" value="<?=$image['id']?>" <?=checked(in_array($image['id'],array_map('intval',$gallery),true))?> />
                        <img
                            src="<?=media_url($image['id'])?>"
                            alt="<?=e($image['alt'])?>"
                            width="140"
                            height="110"
                            loading="lazy"
                        />
                        <span><?=e($image['original_name'])?></span>
                    </label>
                    <?php endforeach?>
                </div>
            </details>
            <a class="muted-link" href="/admin/media" target="_blank" rel="noopener">
                Загрузить изображения в медиатеку
            </a>
        </section>
        <section class="panel">
            <h2>Видео машины</h2>
            <label>
                Демонстрационный ролик
                <select name="video_id">
                    <option value="0">Без видео</option>
                    <?php foreach(\Mlt\Repository::videos() as $clip): ?>
                    <option value="<?= $clip['id'] ?>" <?= selected(old('video_id',$m['video_id']??0),$clip['id']) ?>><?= e($clip['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="muted">
                Выберите перенесённый ролик. Видео появится под характеристиками машины. Его показ на главной
                настраивается отдельно.
            </p>
        </section>
        <section class="panel">
            <h2>Адрес и SEO</h2>
            <label>
                URL машины
                <div class="input-prefix">
                    <span>/maschinen/</span>
                    <input
                        name="slug"
                        required
                        pattern="[a-z0-9]+(-[a-z0-9]+)*"
                        maxlength="120"
                        value="<?=e(old('slug',$m['slug']??''))?>"
                    />
                </div>
                <small>При смене адреса создаётся постоянное перенаправление со старого URL.</small>
            </label>
            <label>
                Заголовок для поиска
                <input name="seo_title" maxlength="240" value="<?=e(old('seo_title',$m['seo_title']??''))?>" />
            </label>
            <label>
                Описание для поиска
                <textarea name="seo_description" rows="3" maxlength="500"><?=e(old('seo_description',$m['seo_description']??''))?></textarea>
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
                    <option value="<?=$k?>" <?=selected(old('status',$m['status']??'draft'),$k)?>><?=$label?></option>
                    <?php endforeach?>
                </select>
            </label>
            <label>
                Наличие
                <select name="availability">
                    <?php foreach(['available'=>'Доступна','reserved'=>'В резерве','sold'=>'Продана'] as $k=>$label):?>
                    <option value="<?=$k?>" <?=selected(old('availability',$m['availability']??'available'),$k)?>><?=$label?></option>
                    <?php endforeach?>
                </select>
            </label>
            <label class="checkbox-label">
                <input type="checkbox" name="featured" value="1" <?=checked(old('featured',$_SERVER['REQUEST_METHOD']==='POST'?0:($m['featured']??0)))?> />
                Показывать на главной
            </label>
            <label>
                Порядок в каталоге
                <input type="number" name="sort_order" min="0" max="9999" value="<?=e(old('sort_order',$m['sort_order']??0))?>" />
            </label>
            <a class="muted-link" href="/admin/homepage">Настроить подборку и порядок на главной</a>
            <button type="submit" class="button" name="action" value="save"><?=icon('check')?>Сохранить</button>
            <?php if($m):?>
            <p class="muted small">Изменено <?=date_label($m['updated_at'])?></p>
            <button
                class="text-button danger"
                type="submit"
                name="action"
                value="archive"
                data-confirm="Переместить машину в архив? Страница станет недоступна на сайте."
            >
                <?=icon('archive')?>В архив
            </button>
            <?php endif?>
        </section>
        <section class="panel">
            <h2>Обложка</h2>
            <label>
                <span class="sr-only">Изображение обложки</span>
                <select name="cover_id" data-cover-select>
                    <option value="">Без обложки</option>
                    <?php foreach($media as $image):?>
                    <option value="<?=$image['id']?>" <?=selected(old('cover_id',$m['cover_id']??''),$image['id'])?>><?=e($image['original_name'])?></option>
                    <?php endforeach?>
                </select>
            </label>
            <img
                class="cover-preview"
                data-cover-preview
                src="<?=media_url((int)old('cover_id',$m['cover_id']??0))?>"
                alt="Предпросмотр обложки"
                width="280"
                height="230"
            />
        </section>
        <?php if($revisions):?>
        <section class="panel">
            <h2>История изменений</h2>
            <?php foreach($revisions as $revision):?>
            <div class="revision">
                <strong><?=date_label($revision['created_at'])?></strong>
                <span><?=e($revision['name']??'Система')?></span>
            </div>
            <?php endforeach?>
        </section>
        <?php endif?>
    </aside>
</form>
