<?php

use orders\dto\OrdersIndexResultDTO;
use orders\enums\order\OrderModeEnum;
use orders\enums\order\OrderStatusEnum;
use orders\helpers\OrdersSummaryHelper;
use orders\widgets\HeaderDropdown;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\LinkPager;

/** @var View $this */
/** @var OrdersIndexResultDTO $result */
/** @var array $serviceDropdown */
/** @var array $modeDropdown */

$dataProvider = $result->dataProvider;
$servicesById = $result->getServicesById();
$formatter = Yii::$app->formatter;
?>

<?= GridView::widget([
    'dataProvider' => $dataProvider,
    'tableOptions' => ['class' => 'table order-table'],
    'summary' => OrdersSummaryHelper::template($dataProvider),
    'summaryOptions' => ['tag' => false],
    'emptyText' => Yii::t('orders', 'No orders found'),
    'layout' => "{items}\n"
        . '<div class="row">'
        . '<div class="col-sm-8"><nav>{pager}</nav></div>'
        . '<div class="col-sm-4 pagination-counters">{summary}</div>'
        . '</div>',
    'pager' => [
        'class' => LinkPager::class,
        'maxButtonCount' => 10,
        'prevPageLabel' => '&laquo;',
        'nextPageLabel' => '&raquo;',
        'hideOnSinglePage' => true,
    ],
    'columns' => [
        [
            'attribute' => 'id',
            'label' => Yii::t('orders', 'ID'),
        ],
        [
            'label' => Yii::t('orders', 'User'),
            'value' => static fn (array $row): string => trim($row['first_name'] . ' ' . $row['last_name']),
        ],
        [
            'attribute' => 'link',
            'label' => Yii::t('orders', 'Link'),
            'contentOptions' => ['class' => 'link'],
        ],
        [
            'attribute' => 'quantity',
            'label' => Yii::t('orders', 'Quantity'),
        ],
        [
            'header' => HeaderDropdown::widget($serviceDropdown),
            'headerOptions' => ['class' => 'dropdown-th'],
            'contentOptions' => ['class' => 'service',],
            'format' => 'raw',
            'value' => static function (array $row) use (
                $servicesById
            ): string {
                $serviceId = $row['service_id'];
                $serviceName = $servicesById[$serviceId]['name'] ?? '';

                return Html::tag('span', Html::encode($serviceId), ['class' => 'label-id']) . ' '
                    . Html::encode($serviceName);
            },
        ],
        [
            'label' => Yii::t('orders', 'Status'),
            'value' => static fn (array $row): string => OrderStatusEnum::labelFor($row['status']),
        ],
        [
            'header' => HeaderDropdown::widget($modeDropdown),
            'headerOptions' => ['class' => 'dropdown-th'],
            'value' => static fn (array $row): string => OrderModeEnum::labelFor($row['mode']),
        ],
        [
            'label' => Yii::t('orders', 'Created'),
            'format' => 'raw',
            'value' => static function (array $row) use (
                $formatter
            ): string {
                $date = $formatter->asDate($row['created_at'], 'php:Y-m-d');
                $time = $formatter->asTime($row['created_at'], 'php:H:i:s');
                return Html::tag('span', Html::encode($date), ['class' => 'nowrap'])
                    . Html::tag('span', Html::encode($time), ['class' => 'nowrap']);
            },
        ],
    ],
]) ?>
