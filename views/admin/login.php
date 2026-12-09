<main class="auth-layout">
    <section class="auth-story">
        <a href="/" class="auth-brand">
            MLT
            <span class="brand-square"></span>
        </a>
        <div>
            <span class="auth-label">MLT Studio</span>
            <h1>
                Хорошая техника.
                <br />
                Точное управление.
            </h1>
            <p>Оборудование, страницы и обращения клиентов в одной рабочей среде.</p>
        </div>
        <span class="auth-foot">MLT Maschinenhandel GmbH</span>
    </section>
    <section class="auth-form-panel">
        <div class="auth-form-wrap">
            <span class="auth-kicker"><?=icon('lock')?>Доступ для команды</span>
            <h2>Вход в управление</h2>
            <p>Введите данные своей учётной записи.</p>
            <?php $notice=flash();if($notice):?>
            <div class="notice" role="status"><?=e($notice['text'])?></div>
            <?php endif?><?php if($error):?>
            <div class="form-errors" role="alert"><?=e($error)?></div>
            <?php endif?>
            <form method="post" action="/admin/login">
                <?=csrf()?>
                <label>
                    E-mail
                    <input
                        type="email"
                        name="email"
                        autocomplete="username"
                        required
                        autofocus
                        maxlength="254"
                        value="<?=e(old('email'))?>"
                    />
                </label>
                <label>
                    Пароль
                    <input
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        maxlength="1024"
                    />
                </label>
                <button class="button" type="submit"><?=icon('lock')?>Войти</button>
            </form>
            <div class="auth-help">
                <strong>Не удаётся войти?</strong>
                <p>
                    Обратитесь к владельцу проекта. Восстановление доступа выполняется локально через команду
                    управления.
                </p>
            </div>
            <a href="/" class="muted-link">Открыть сайт</a>
        </div>
    </section>
</main>
