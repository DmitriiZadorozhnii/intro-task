<?php

namespace orders\dto;

use yii\data\DataProviderInterface;

class OrdersIndexResultDTO
{
    /**
     * @param DataProviderInterface $dataProvider
     * @param array<int, int> $serviceCounts
     * @param array<int, int> $modeCounts
     * @param list<array{id: int|numeric-string, name: string}> $services
     */
    public function __construct(
        public readonly DataProviderInterface $dataProvider,
        public readonly array $serviceCounts,
        public readonly array $modeCounts,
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
     * @return list<array{value: int, prefix: int, label: string, count: int, disabled: bool}>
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
     * @return array<int, array{id: int|numeric-string, name: string}>
     */
    public function getServicesById(): array
    {
        return array_column($this->services, null, 'id');
    }
}
