<?php

namespace app\modules\orders_listing\dto;

use yii\data\ActiveDataProvider;

class OrdersIndexResultDTO
{
    /**
     * @param ActiveDataProvider $dataProvider
     * @param array<int, int> $serviceCounts
     * @param array $services
     */
    public function __construct(
        public readonly ActiveDataProvider $dataProvider,
        public readonly array $serviceCounts,
        public readonly array $services,
    ) {
    }

    /**
     * @return int
     */
    public function getTotalOrdersCount(): int
    {
        return (int) array_sum($this->serviceCounts);
    }

    /**
     * @return array
     */
    public function getServiceDropdownItems(): array
    {
        $items = [];

        foreach ($this->services as $service) {
            $id = (int) $service['id'];
            $count = $this->serviceCounts[$id] ?? 0;

            $items[] = [
                'value' => $id,
                'prefix' => $id,
                'label' => $service['name'] . ' (' . $count . ')',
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
     * @return array
     */
    public function getServicesById(): array
    {
        return array_column($this->services, null, 'id');
    }
}
