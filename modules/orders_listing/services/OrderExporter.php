<?php

namespace app\modules\orders_listing\services;

use app\modules\orders_listing\enums\order\OrderModeEnum;
use app\modules\orders_listing\enums\order\OrderStatusEnum;
use app\modules\orders_listing\helpers\CsvHelper;
use app\modules\orders_listing\repositories\OrderRepository;
use app\modules\orders_listing\repositories\ServiceRepository;
use Generator;
use Yii;

class OrderExporter
{
    private const BATCH_SIZE = 1000;

    /**
     * @param OrderRepository $orderRepository
     * @param ServiceRepository $serviceRepository
     */
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly ServiceRepository $serviceRepository,
    ) {
    }

    /**
     * @return string
     */
    public function getFileName(): string
    {
        return 'orders_' . date('Y-m-d_H-i-s') . '.csv';
    }

    /**
     * @param array $criteria
     * @return Generator
     */
    public function stream(array $criteria): Generator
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

        $servicesById = array_column($this->serviceRepository->getAllServices(), null, 'id');
        $formatter = Yii::$app->formatter;
        foreach ($this->orderRepository->iterateByFilters($criteria, self::BATCH_SIZE) as $order) {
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
