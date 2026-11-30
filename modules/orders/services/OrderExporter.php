<?php

namespace orders\services;

use orders\enums\order\OrderModeEnum;
use orders\enums\order\OrderStatusEnum;
use orders\helpers\CsvHelper;
use orders\repositories\OrderRepository;
use orders\repositories\ServiceRepository;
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
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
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
