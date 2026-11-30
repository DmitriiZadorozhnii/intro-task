<?php

use app\modules\orders_listing\dto\OrdersIndexResultDTO;
use app\modules\orders_listing\enums\order\OrderModeEnum;
use app\modules\orders_listing\enums\order\OrderStatusEnum;
use app\modules\orders_listing\helpers\OrdersSummaryHelper;
use app\modules\orders_listing\services\OrderService;
use app\modules\orders_listing\widgets\HeaderDropdown;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\web\View;
use yii\widgets\LinkPager;

/** @var View $this */
/** @var OrderService $filter */
/** @var OrdersIndexResultDTO $result */
/** @var array $modeItems */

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
            'value' => static fn (array $row): string => trim(
                $row['first_name'] . ' ' . $row['last_name']
            ),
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
            'header' => HeaderDropdown::widget([
                'label' => Yii::t('orders', 'Service'),
                'param' => 'serviceId',
                'current' => $filter->serviceId,
                'allLabel' => Yii::t('orders', 'All') . ' (' . $result->getTotalOrdersCount() . ')',
                'items' => $result->getServiceDropdownItems(),
                'queryParams' => $filter->toQueryParams(),
            ]),
            'headerOptions' => ['class' => 'dropdown-th'],
            'contentOptions' => ['class' => 'service'],
            'format' => 'raw',
            'value' => static fn (array $row): string =>
                Html::tag('span', Html::encode($row['service_id']), ['class' => 'label-id'])
                . ' '
                . Html::encode($servicesById[$row['service_id']]['name'] ?? ''),
        ],
        [
            'label' => Yii::t('orders', 'Status'),
            'value' => static fn (array $row): string => OrderStatusEnum::labelFor($row['status']),
        ],
        [
            'header' => HeaderDropdown::widget([
                'label' => Yii::t('orders', 'Mode'),
                'param' => 'mode',
                'current' => $filter->mode,
                'items' => $modeItems,
                'queryParams' => $filter->toQueryParams(),
            ]),
            'headerOptions' => ['class' => 'dropdown-th'],
            'value' => static fn (array $row): string => OrderModeEnum::labelFor($row['mode']),
        ],
        [
            'label' => Yii::t('orders', 'Created'),
            'format' => 'raw',
            'value' => static fn (array $row): string =>
                Html::tag(
                    'span',
                    Html::encode($formatter->asDate($row['created_at'], 'php:Y-m-d')),
                    ['class' => 'nowrap']
                )
                . Html::tag(
                    'span',
                    Html::encode($formatter->asTime($row['created_at'], 'php:H:i:s')),
                    ['class' => 'nowrap']
                ),
        ],
    ],
]) ?>
