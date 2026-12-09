<?php if(!empty($errors)):?>
<div class="form-errors" role="alert">
    <strong>Не удалось сохранить изменения</strong>
    <ul>
        <?php foreach($errors as $error):?>
        <li><?=e($error)?></li>
        <?php endforeach?>
    </ul>
</div>
<?php endif?>
