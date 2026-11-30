<?php

namespace orders\services;

use orders\dto\OrdersIndexResultDTO;
use orders\enums\order\OrderModeEnum;
use orders\enums\order\OrderStatusEnum;
use orders\helpers\OrderUrl;
use orders\models\OrderFilter;
use orders\repositories\OrderRepository;
use orders\repositories\ServiceRepository;
use Yii;
use yii\data\ArrayDataProvider;

class OrderService
{
    private const PAGE_SIZE = 100;

    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly ServiceRepository $serviceRepository,
    ) {
    }

    public function getOrdersByFilters(OrderFilter $filter): OrdersIndexResultDTO
    {
        $criteria = $filter->getCriteria();
        if ($filter->status !== null && $criteria['status'] === null) {
            return new OrdersIndexResultDTO(new ArrayDataProvider(['allModels' => []]), [], [], []);
        }

        $serviceCounts = $this->orderRepository->getServiceCounts($criteria);
        $serviceId = $criteria['serviceId'];
        $totalCount = $serviceId === null
            ? array_sum($serviceCounts)
            : ($serviceCounts[$serviceId] ?? 0);
        $dataProvider = $this->orderRepository->getDataProvider($criteria, self::PAGE_SIZE, $totalCount);

        return new OrdersIndexResultDTO(
            $dataProvider,
            $serviceCounts,
            $this->orderRepository->getModeCounts($criteria),
            $this->serviceRepository->getAllServices(),
        );
    }

    /** @return list<array{label: string, url: string, active: bool}> */
    public function getStatusTabs(OrderFilter $filter): array
    {
        $params = $filter->toQueryParams();
        unset($params['status'], $params['mode'], $params['serviceId']);
        $tabs = [
            [
                'label' => Yii::t('orders', 'All orders'),
                'url' => OrderUrl::index($params),
                'active' => $filter->status === null,
            ],
        ];
        foreach (OrderStatusEnum::cases() as $status) {
            $slug = $status->slug();
            $statusParams = $params;
            $statusParams['status'] = $slug;
            $tabs[] = [
                'label' => $status->label(),
                'url' => OrderUrl::index($statusParams),
                'active' => $filter->status === $slug,
            ];
        }

        return $tabs;
    }

    /**
     * @return array{
     *     label: string,
     *     items: list<array{label: string, prefix: int|null, url: string, active: bool, disabled: bool}>
     * }
     */
    public function getServiceDropdown(OrderFilter $filter, OrdersIndexResultDTO $result): array
    {
        $allLabel = Yii::t('orders', 'All') . ' (' . $result->getTotalOrdersCount() . ')';

        return [
            'label' => Yii::t('orders', 'Service'),
            'items' => $this->prepareDropdownItems(
                $filter,
                $result->getServiceDropdownItems(),
                'serviceId',
                $allLabel
            ),
        ];
    }

    /**
     * @param array<int, int> $modeCounts
     * @return array{
     *     label: string,
     *     items: list<array{label: string, prefix: null, url: string, active: bool, disabled: bool}>
     * }
     */
    public function getModeDropdown(OrderFilter $filter, array $modeCounts): array
    {
        return [
            'label' => Yii::t('orders', 'Mode'),
            'items' => $this->prepareDropdownItems(
                $filter,
                $this->getModeDropdownItems($modeCounts),
                'mode',
                Yii::t('orders', 'All')
            ),
        ];
    }

    /**
     * @param array<int, int> $counts
     * @return list<array{value: string, label: string, count: int, disabled: bool}>
     */
    private function getModeDropdownItems(array $counts): array
    {
        $items = [];
        foreach (OrderModeEnum::cases() as $mode) {
            $count = $counts[$mode->value] ?? 0;
            $items[] = [
                'value' => $mode->name,
                'label' => $mode->label(),
                'count' => $count,
                'disabled' => $count === 0,
            ];
        }

        usort(
            $items,
            static function (array $a, array $b): int {
                return ($b['count'] <=> $a['count']) ?: ($a['value'] <=> $b['value']);
            }
        );
        return $items;
    }

    /**
     * @param list<array{value: int|string, prefix?: int, label: string, count: int, disabled: bool}> $items
     * @return list<array{label: string, prefix: int|null, url: string, active: bool, disabled: bool}>
     */
    private function prepareDropdownItems(
        OrderFilter $filter,
        array $items,
        string $attribute,
        string $allLabel,
    ): array {
        $params = $filter->toQueryParams();
        $currentValue = $params[$attribute] ?? null;
        unset($params[$attribute]);
        $result = [
            [
                'label' => $allLabel,
                'prefix' => null,
                'url' => OrderUrl::index($params),
                'active' => $currentValue === null,
                'disabled' => false,
            ],
        ];
        foreach ($items as $item) {
            $itemParams = $params;
            $itemParams[$attribute] = $item['value'];
            $disabled = (bool) ($item['disabled'] ?? false);
            $result[] = [
                'label' => $item['label'],
                'prefix' => $item['prefix'] ?? null,
                'url' => $disabled ? '#' : OrderUrl::index($itemParams),
                'active' => $currentValue !== null && (string) $currentValue === (string) $item['value'],
                'disabled' => $disabled,
            ];
        }

        return $result;
    }
}
