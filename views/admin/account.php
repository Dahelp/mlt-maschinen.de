<div class="admin-page-heading">
    <div>
        <h1>Мой аккаунт</h1>
        <p><?=e($user['email'])?></p>
    </div>
</div>
<?php require ROOT_PATH.'/views/admin/errors.php';?>
<form class="panel account-panel" method="post">
    <?=csrf()?>
    <h2>Смена пароля</h2>
    <label>
        Текущий пароль
        <input type="password" name="current_password" autocomplete="current-password" required />
    </label>
    <label>
        Новый пароль
        <input
            type="password"
            name="password"
            autocomplete="new-password"
            minlength="14"
            maxlength="72"
            required
        />
    </label>
    <label>
        Повторите новый пароль
        <input
            type="password"
            name="password_confirm"
            autocomplete="new-password"
            minlength="14"
            maxlength="72"
            required
        />
    </label>
    <p class="muted">
        Не менее 14 символов. После изменения все действующие сессии аккаунта будут завершены.
    </p>
    <button class="button" type="submit"><?=icon('lock')?>Изменить пароль</button>
</form>
