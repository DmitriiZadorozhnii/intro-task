<?php

namespace app\modules\orders_listing\services;

use app\modules\orders_listing\dto\OrdersIndexResultDTO;
use app\modules\orders_listing\enums\order\OrderModeEnum;
use app\modules\orders_listing\enums\order\OrderStatusEnum;
use app\modules\orders_listing\enums\order\SearchTypeEnum;
use app\modules\orders_listing\repositories\OrderRepository;
use app\modules\orders_listing\repositories\ServiceRepository;
use Yii;
use yii\base\Model;

class OrderService extends Model
{
    private const PAGE_SIZE = 100;

    /** @var mixed */
    public mixed $status = null;

    /** @var mixed */
    public mixed $search = null;

    /** @var mixed */
    public mixed $searchType = null;

    /** @var mixed */
    public mixed $serviceId = null;

    /** @var mixed */
    public mixed $mode = null;

    /**
     * @param OrderRepository $orderRepository
     * @param ServiceRepository $serviceRepository
     * @param array $config
     */
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly ServiceRepository $serviceRepository,
        array $config = [],
    ) {
        parent::__construct($config);
    }

    /**
     * @return string
     */
    public function formName(): string
    {
        return '';
    }

    /**
     * @return array
     */
    public function attributeLabels(): array
    {
        return [
            'status' => Yii::t('orders', 'Status'),
            'search' => Yii::t('orders', 'Search'),
            'searchType' => Yii::t('orders', 'Search type'),
            'serviceId' => Yii::t('orders', 'Service'),
            'mode' => Yii::t('orders', 'Mode'),
        ];
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        $idInvalid = Yii::t('orders', 'Order ID must be a positive integer');

        return [
            [['status', 'search', 'mode', 'serviceId', 'searchType'], 'trim', 'skipOnArray' => true],
            [['status', 'search', 'mode', 'serviceId', 'searchType'], 'default', 'value' => null],

            ['status', 'string', 'max' => 30],
            ['status', 'in', 'range' => OrderStatusEnum::getSlugs()],

            ['searchType',
                'default',
                'value' => SearchTypeEnum::id->value,
                'when' => fn (): bool => $this->search !== null,
            ],
            ['searchType', 'integer'],
            ['searchType', 'in', 'range' => SearchTypeEnum::getValues()],

            [
                'search',
                'integer',
                'min' => 1,
                'max' => PHP_INT_MAX,
                'message' => $idInvalid,
                'tooSmall' => $idInvalid,
                'when' => fn (): bool => $this->isIdSearch(),
            ],
            [
                'search',
                'string',
                'max' => 610,
                'message' => Yii::t('orders', 'Search query must be a string'),
                'tooLong' => Yii::t('orders', 'Search query must not exceed {max} characters'),
                'when' => fn (): bool => !$this->isIdSearch(),
            ],

            ['serviceId', 'integer', 'min' => 1, 'max' => PHP_INT_MAX],

            ['mode', 'string', 'max' => 30],
            ['mode', 'in', 'range' => OrderModeEnum::getNames()],
        ];
    }

    /**
     * @param mixed $data
     * @param string|null $formName
     * @return bool
     */
    public function load($data, $formName = null): bool
    {
        if (!is_array($data)) {
            return false;
        }
        if (array_key_exists('search-type', $data)) {
            $data['searchType'] = $data['search-type'];
        }

        return parent::load($data, $formName);
    }

    /**
     * @return array
     */
    public function getErrorMessages(): array
    {
        return array_values($this->getFirstErrors());
    }

    /**
     * @return OrdersIndexResultDTO
     */
    public function getOrdersByFilters(): OrdersIndexResultDTO
    {
        $criteria = $this->getCriteria();
        $serviceCounts = $this->orderRepository->getServiceCounts($criteria);
        $serviceId = $criteria['serviceId'];
        $totalCount = $serviceId === null ? (int) array_sum($serviceCounts) : ($serviceCounts[$serviceId] ?? 0);
        $dataProvider = $this->orderRepository->getDataProvider($criteria, self::PAGE_SIZE, $totalCount);

        return new OrdersIndexResultDTO(
            $dataProvider,
            $serviceCounts,
            $this->serviceRepository->getAllServices(),
        );
    }

    /**
     * @return array
     */
    public function getModeDropdownItems(): array
    {
        $counts = $this->orderRepository->getModeCounts($this->getCriteria());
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
     * @return array
     */
    public function getStatusTabs(): array
    {
        $params = $this->toQueryParams();
        unset($params['status'], $params['mode'], $params['serviceId']);
        $tabs = [
            [
                'label' => Yii::t('orders', 'All orders'),
                'url' => array_merge(['/orders_listing/order/index'], $params),
                'active' => $this->status === null,
            ],
        ];
        foreach (OrderStatusEnum::cases() as $status) {
            $tabs[] = [
                'label' => $status->label(),
                'url' => array_merge(['/orders_listing/order/index'], $params, ['status' => $status->slug()]),
                'active' => $this->status === $status->slug(),
            ];
        }

        return $tabs;
    }

    /**
     * @return array
     */
    public function getCriteria(): array
    {
        $searchType = $this->searchType !== null ? (int) $this->searchType : null;
        $search = $this->search !== null ? (string) $this->search : null;
        if ($search !== null && $searchType === SearchTypeEnum::id->value) {
            $search = (string) (int) $search;
        }

        return [
            'status' => $this->status !== null ? OrderStatusEnum::getValueBySlug($this->status) : null,
            'mode' => $this->mode !== null ? OrderModeEnum::getValueByName($this->mode) : null,
            'serviceId' => $this->serviceId !== null ? (int) $this->serviceId : null,
            'search' => $search,
            'searchType' => $searchType,
        ];
    }

    /**
     * @return array
     */
    public function toQueryParams(): array
    {
        return array_filter([
            'status' => $this->status,
            'search' => $this->search,
            'search-type' => $this->search !== null ? $this->searchType : null,
            'serviceId' => $this->serviceId,
            'mode' => $this->mode,
        ], static fn ($value): bool => is_scalar($value) && $value !== '');
    }

    /**
     * @return bool
     */
    private function isIdSearch(): bool
    {
        return $this->search !== null
            && is_scalar($this->searchType)
            && (int) $this->searchType === SearchTypeEnum::id->value;
    }
}
