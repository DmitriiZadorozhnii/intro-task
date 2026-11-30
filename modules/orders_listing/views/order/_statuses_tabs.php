<?php

use app\modules\orders_listing\services\OrderService;
use yii\helpers\Html;
use yii\web\View;

/** @var View $this */
/** @var OrderService $filter */
/** @var array $statusTabs */
?>

<ul class="nav nav-tabs p-b">
    <?php foreach ($statusTabs as $tab): ?>
        <li<?= $tab['active'] ? ' class="active"' : '' ?>>
            <?= Html::a(Html::encode($tab['label']), $tab['url']) ?>
        </li>
    <?php endforeach ?>

    <li class="pull-right custom-search">
        <?= $this->render('_search', ['filter' => $filter]) ?>
    </li>
    <li class="pull-right export-li">
        <?= Html::a(
            Html::tag('span', '', [
                'class' => 'glyphicon glyphicon-download-alt',
                'aria-hidden' => 'true',
            ])
            . ' '
            . Html::encode(Yii::t('orders', 'Save result')),
            array_merge(['/orders_listing/order/export'], $filter->toQueryParams()),
            ['class' => 'export']
        ) ?>
    </li>
</ul>
