<?php

namespace orders\services;

use orders\enums\order\OrderModeEnum;
use orders\enums\order\OrderStatusEnum;
use orders\helpers\CsvHelper;
use orders\entities\GetOrdersByParamsEntity;
use Generator;
use Yii;

class OrderExporter
{
    private const BATCH_SIZE = 1000;

    /**
     * @return string
     */
    public function getFileName(): string
    {
        return 'orders_' . date('Y-m-d_H-i-s') . '.csv';
    }

    /**
     * @param OrderSearch $orderSearch
     * @return Generator
     */
    public function stream(OrderSearch $orderSearch): Generator
    {
        // XXX: UTF-8
        yield "\xEF\xBB\xBF";

        yield CsvHelper::encodeRow([
            Yii::t('orders', 'ID'),
            Yii::t('orders', 'User'),
            Yii::t('orders', 'Link'),
            Yii::t('orders', 'Quantity'),
            Yii::t('orders', 'Service ID'),
            Yii::t('orders', 'Service Name'),
            Yii::t('orders', 'Status'),
            Yii::t('orders', 'Mode'),
            Yii::t('orders', 'Created'),
        ]);

        $servicesById = array_column($orderSearch->getAllServices(), null, 'id');
        $formatter = Yii::$app->formatter;
        $requestParamsArr = $orderSearch->getRequestParamsArr();
        $entity = new GetOrdersByParamsEntity(
            $requestParamsArr['status'],
            $requestParamsArr['mode'],
            $requestParamsArr['serviceId'],
            $requestParamsArr['search'],
            $requestParamsArr['searchType'],
        );
        foreach ($orderSearch->getIterateOrdersRows($entity, self::BATCH_SIZE) as $order) {
            $serviceId = (int) $order['service_id'];

            yield CsvHelper::encodeRow([
                $order['id'],
                trim((string) $order['first_name'] . ' ' . (string) $order['last_name']),
                $order['link'],
                $order['quantity'],
                $serviceId,
                $servicesById[$serviceId]['name'] ?? '',
                OrderStatusEnum::labelFor($order['status']),
                OrderModeEnum::labelFor($order['mode']),
                $formatter->asDatetime($order['created_at'], 'php:Y-m-d H:i:s'),
            ]);
        }
    }
}
