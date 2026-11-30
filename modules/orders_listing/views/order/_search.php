<?php

use app\modules\orders_listing\enums\order\SearchTypeEnum;
use app\modules\orders_listing\services\OrderService;
use yii\helpers\Html;

/** @var OrderService $filter */
?>

<?= Html::beginForm(
    ['/orders_listing/order/index', 'status' => $filter->status],
    'get',
    ['class' => 'form-inline']
) ?>

    <div class="input-group">
        <?= Html::activeTextInput($filter, 'search', [
            'class' => 'form-control',
            'placeholder' => Yii::t('orders', 'Search orders'),
            'aria-label' => Yii::t('orders', 'Search orders'),
        ]) ?>

        <span class="input-group-btn search-select-wrap">
            <?= Html::dropDownList(
                'search-type',
                $filter->searchType ?? SearchTypeEnum::id->value,
                SearchTypeEnum::options(),
                [
                    'class' => 'form-control search-select',
                    'aria-label' => Yii::t('orders', 'Search type'),
                ]
            ) ?>

            <button type="submit" class="btn btn-default" aria-label="<?= Html::encode(Yii::t('orders', 'Search')) ?>">
                <span class="glyphicon glyphicon-search" aria-hidden="true"></span>
            </button>
        </span>
    </div>

<?= Html::endForm() ?>
