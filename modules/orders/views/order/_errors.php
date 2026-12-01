<?php

use orders\services\OrderSearch;
use yii\helpers\Html;

/** @var OrderSearch $filter */
/** @var string $indexUrl */
?>
<div class="alert alert-danger" role="alert">
    <ul class="list-unstyled m-a-0">
        <?php foreach ($filter->getErrorMessages() as $message): ?>
            <li><?= Html::encode($message) ?></li>
        <?php endforeach ?>
    </ul>
</div>
<p><?= Html::a(Html::encode(Yii::t('orders', 'All orders')), $indexUrl) ?></p>
