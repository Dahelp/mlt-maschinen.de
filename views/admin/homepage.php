<div class="admin-page-heading">
    <div>
        <h1>Главная страница</h1>
        <p>Баннер, подборка оборудования и демонстрационное видео.</p>
    </div>
    <a class="button button-secondary" href="/" target="_blank" rel="noopener">
        <?= icon('eye') ?>Открыть главную
    </a>
</div>
<?php require ROOT_PATH.'/views/admin/errors.php'; ?>
<form method="post" class="editor-layout" data-editor-form>
    <?= csrf() ?>
    <input type="hidden" name="settings_version" value="<?= e($settings['home_settings_version']??'1') ?>" />
    <div class="editor-main">
        <section class="panel">
            <h2>Hero-баннер</h2>
            <p class="muted">
                Изображение баннера выбирается отдельно от товаров. Смена подборки не меняет баннер.
            </p>
            <label>
                Заголовок
                <input name="hero_title" maxlength="240" required value="<?= e(old('hero_title',$settings['hero_title'])) ?>" />
            </label>
            <label>
                Вступление
                <textarea name="hero_description" maxlength="800" rows="3"><?= e(old('hero_description',$settings['hero_description'])) ?></textarea>
            </label>
            <label>
                Изображение баннера
                <select name="hero_media_id" required data-cover-select>
                    <?php foreach($media as $image): ?>
                    <option value="<?= $image['id'] ?>" <?= selected(old('hero_media_id',$settings['hero_media_id']??0),$image['id']) ?>><?= e($image['original_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <img
                class="cover-preview homepage-banner-preview"
                data-cover-preview
                src="<?= media_url((int)old('hero_media_id',$settings['hero_media_id']??0)) ?>"
                alt="Предпросмотр баннера"
                width="800"
                height="330"
            />
            <label>
                Описание изображения
                <input name="hero_image_alt" maxlength="300" required value="<?= e(old('hero_image_alt',$settings['hero_image_alt']??'')) ?>" />
                <small>
                    Текст для доступности. Иллюстративный баннер не следует описывать как собственный цех
                    компании.
                </small>
            </label>
            <a class="muted-link" href="/admin/media" target="_blank" rel="noopener">
                Загрузить другое изображение в медиатеку
            </a>
        </section>
        <section class="panel">
            <h2>Товары на главной</h2>
            <p class="muted">
                Отметьте машины и задайте порядок. Меньшее число показывается раньше. Черновики и архив на
                сайте не отображаются. Порядок полного каталога не меняется.
            </p>
            <?php $chosen=old('featured_ids',$_SERVER['REQUEST_METHOD']==='POST'?[]:array_column(array_filter($machines,fn($m)=>(bool)$m['featured']),'id'));if(!is_array($chosen))$chosen=[]; ?>
            <div class="table-scroll">
                <table class="admin-table home-selection-table">
                    <thead>
                        <tr>
                            <th>На главной</th>
                            <th>Машина</th>
                            <th>Статус</th>
                            <th>Порядок</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($machines as $machine): ?>
                        <tr>
                            <td>
                                <label class="checkbox-label">
                                    <input
                                        type="checkbox"
                                        name="featured_ids[]"
                                        value="<?= $machine['id'] ?>"
                                        <?= checked(in_array($machine['id'],array_map('intval',$chosen),true)) ?>
                                    />
                                    <span class="sr-only">Показывать <?= e($machine['title']) ?></span>
                                </label>
                            </td>
                            <td>
                                <a class="table-machine" href="/admin/machines/<?= $machine['id'] ?>">
                                    <img src="<?= media_url($machine['cover_id']) ?>" alt="" width="64" height="58" />
                                    <span>
                                        <strong><?= e($machine['title']) ?></strong>
                                        <small><?= e($machine['reference']) ?></small>
                                    </span>
                                </a>
                            </td>
                            <td><span class="badge badge-<?= e($machine['status']) ?>"><?= e(status_label($machine['status'])) ?></span></td>
                            <td>
                                <input
                                    type="hidden"
                                    name="versions[<?= $machine['id'] ?>]"
                                    value="<?= $machine['version'] ?>"
                                />
                                <input
                                    type="number"
                                    name="home_order[<?= $machine['id'] ?>]"
                                    value="<?= e(is_array($_POST['home_order']??null)?($_POST['home_order'][$machine['id']]??$machine['home_order']):$machine['home_order']) ?>"
                                    min="0"
                                    max="9999"
                                    required
                                    aria-label="Порядок <?= e($machine['title']) ?>"
                                />
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel">
            <h2>Видео на главной</h2>
            <label>
                Демонстрационный ролик
                <select name="home_video_id">
                    <option value="0">Без видео</option>
                    <?php foreach($videos as $video): ?>
                    <option value="<?= $video['id'] ?>" <?= selected(old('home_video_id',$settings['home_video_id']??0),$video['id']) ?>><?= e($video['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="checkbox-label">
                <input type="checkbox" name="show_home_video" value="1" <?= checked(old('show_home_video',$_SERVER['REQUEST_METHOD']==='POST'?0:($settings['show_home_video']??0))) ?> />
                Показывать блок видео на главной
            </label>
            <p class="muted">
                Оригинальный MP4 перенесён со старого сайта. Воспроизведение начинается по действию
                посетителя; внешние видеосервисы не используются.
            </p>
        </section>
    </div>
    <aside class="editor-aside">
        <section class="panel publication-panel">
            <h2>Публикация</h2>
            <label>
                Максимум товаров
                <select name="home_product_limit">
                    <?php foreach([3,6,9,12] as $count): ?>
                    <option value="<?= $count ?>" <?= selected(old('home_product_limit',$settings['home_product_limit']??3),$count) ?>><?= $count ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <p class="muted">Если отмечено больше товаров, на главную попадут первые по порядку.</p>
            <button type="submit" class="button"><?= icon('check') ?>Сохранить главную</button>
        </section>
        <section class="panel">
            <h2>Как выбрать подборку</h2>
            <p>
                Отметьте нужные машины, поставьте порядок 10, 20, 30 и сохраните. Новые товары добавляйте в
                разделе «Оборудование».
            </p>
        </section>
    </aside>
</form>
