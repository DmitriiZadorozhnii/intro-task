<?php

use yii\helpers\Html;

/** @var string $id */
/** @var string $label */
/** @var bool $isActive */
/** @var string $menuItems */
?>

<div class="dropdown">
    <button
        class="btn btn-th btn-default dropdown-toggle<?= $isActive ? ' active' : '' ?>"
        type="button"
        id="<?= Html::encode($id) ?>"
        data-toggle="dropdown"
        aria-haspopup="true"
        aria-expanded="false"
    >
        <?= Html::encode($label) ?>
        <span class="caret"></span>
    </button>

    <ul class="dropdown-menu" aria-labelledby="<?= Html::encode($id) ?>">
        <?= $menuItems ?>
    </ul>
</div>
