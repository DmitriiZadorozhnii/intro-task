<?php

use orders\services\OrderSearch;
use yii\helpers\Html;

/** @var OrderSearch $filter */
/** @var string $searchUrl */
/** @var array<int, string> $searchTypes */
/** @var int $selectedSearchType */
?>

<?= Html::beginForm($searchUrl, 'get', ['class' => 'form-inline']) ?>

    <div class="input-group">
        <?= Html::activeTextInput($filter, 'search', [
            'class' => 'form-control',
            'placeholder' => Yii::t('orders', 'Search orders'),
            'aria-label' => Yii::t('orders', 'Search orders'),
        ]) ?>

        <span class="input-group-btn search-select-wrap">
            <?= Html::dropDownList(
                'search-type',
                $selectedSearchType,
                $searchTypes,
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
