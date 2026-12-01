<?php

namespace orders\services;

use orders\enums\order\OrderModeEnum;
use orders\enums\order\OrderStatusEnum;
use orders\enums\order\SearchTypeEnum;
use orders\helpers\OrderUrl;
use orders\entities\GetOrdersByParamsEntity;
use yii\base\Model;
use orders\models\Order;
use orders\models\User;
use orders\models\Service;
use Generator;
use Yii;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class OrderSearch extends Model
{
    private const PAGE_SIZE = 100;

    public const SCENARIO_LISTING_VIEW = 'listing_view';
    public const SCENARIO_LISTING_EXPORT = 'listing_export';

    public mixed $status = null;
    public mixed $search = null;
    public mixed $searchType = null;
    public mixed $serviceId = null;
    public mixed $mode = null;

    /** @return array<string, list<string>> */
    public function scenarios(): array
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_LISTING_EXPORT] = $scenarios[self::SCENARIO_DEFAULT];

        return $scenarios;
    }

    public function formName(): string
    {
        return '';
    }

    /** @return array<string, string> */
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

    /** @return list<array{0: string|list<string>, 1: string, ...<string, mixed>}> */
    public function rules(): array
    {
        $idInvalid = Yii::t('orders', 'Order ID must be a positive integer');

        return [
            [['status', 'search', 'mode', 'serviceId', 'searchType'], 'trim', 'skipOnArray' => true],
            [['status', 'search', 'mode', 'serviceId', 'searchType'], 'default', 'value' => null],

            ['status', 'string'],
            [
                'status',
                'in',
                'range' => OrderStatusEnum::getSlugs(),
                'except' => self::SCENARIO_LISTING_VIEW,
                'strict' => true,
                'message' => Yii::t('orders', 'Unknown order status'),
            ],

            [
                'searchType',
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

    /** @return list<string> */
    public function getErrorMessages(): array
    {
        return array_values($this->getFirstErrors());
    }

    /** @return array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} */
    public function getRequestParamsArr(): array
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

    /** @return array{status?: scalar, search?: scalar, 'search-type'?: scalar, serviceId?: scalar, mode?: scalar} */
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

    private function isIdSearch(): bool
    {
        return $this->search !== null
            && is_scalar($this->searchType)
            && (int) $this->searchType === SearchTypeEnum::id->value;
    }

    /** @return array<string, mixed> */
    public function getOrdersList(): array
    {
        $this->scenario = self::SCENARIO_LISTING_VIEW;
        $viewData = ['filter' => $this, 'indexUrl' => OrderUrl::index()];
        if (!$this->validate()) {
            return $viewData;
        }

        $requestParamsArr = $this->getRequestParamsArr();
        $entity = new GetOrdersByParamsEntity(
            $requestParamsArr['status'],
            $requestParamsArr['mode'],
            $requestParamsArr['serviceId'],
            $requestParamsArr['search'],
            $requestParamsArr['searchType'],
        );
        if ($this->status !== null && $entity->getStatus() === null) {
            return $viewData + $this->buildListViewData(
                null,
                0,
                [],
                [],
                [],
            );
        }
        $serviceCounts = $this->getServiceCounts($entity);
        $modeCounts = $this->getModeCounts($entity);
        $services = $this->getAllServices();
        if ($entity->getServiceId() === null) {
            $totalCount = array_sum($serviceCounts);
        } else {
            $totalCount = $serviceCounts[$entity->getServiceId()] ?? 0;
        }
        $getOrdersQuery = $this->getOrdersListQuery($entity);

        return $viewData + $this->buildListViewData(
            $getOrdersQuery,
            $totalCount,
            $services,
            $serviceCounts,
            $modeCounts,
        );
    }

    /**
     * @param Query|null $query
     * @param int $totalCount
     * @param list<array{id: int|numeric-string, name: string}> $services
     * @param array<int, int> $serviceCounts
     * @param array<int, int> $modeCounts
     * @return array<string, mixed>
     */
    private function buildListViewData(
        ?Query $query,
        int $totalCount,
        array $services,
        array $serviceCounts,
        array $modeCounts,
    ): array {
        return [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query ?? (new Query())->emulateExecution(),
                'pagination' => [
                    'pageSize' => self::PAGE_SIZE,
                    'pageSizeParam' => false,
                ],
                'totalCount' => $totalCount,
                'sort' => false,
            ]),
            'servicesById' => array_column($services, null, 'id'),
            'statusTabs' => $this->getStatusTabs(),
            'serviceDropdown' => $this->getServiceDropdown($services, $serviceCounts),
            'modeDropdown' => $this->getModeDropdown($modeCounts),
            'searchForm' => [
                'filter' => $this,
                'searchUrl' => OrderUrl::index(['status' => $this->status]),
                'searchTypes' => SearchTypeEnum::options(),
                'selectedSearchType' => (int) ($this->searchType ?? SearchTypeEnum::id->value),
            ],
            'exportUrl' => OrderUrl::export($this->toQueryParams()),
        ];
    }

    /** @return list<array{label: string, url: string, active: bool}> */
    private function getStatusTabs(): array
    {
        $params = $this->toQueryParams();
        unset($params['status'], $params['mode'], $params['serviceId']);
        $tabs = [
            [
                'label' => Yii::t('orders', 'All orders'),
                'url' => OrderUrl::index($params),
                'active' => $this->status === null,
            ],
        ];
        foreach (OrderStatusEnum::cases() as $status) {
            $slug = $status->slug();
            $statusParams = $params;
            $statusParams['status'] = $slug;
            $tabs[] = [
                'label' => $status->label(),
                'url' => OrderUrl::index($statusParams),
                'active' => $this->status === $slug,
            ];
        }

        return $tabs;
    }

    /**
     * @param list<array{id: int|numeric-string, name: string}> $services
     * @param array<int, int> $counts
     * @return array{
     *     label: string,
     *     isActive: bool,
     *     items: list<array{label: string, prefix: int|null, url: string, active: bool, disabled: bool}>
     * }
     */
    private function getServiceDropdown(array $services, array $counts): array
    {
        $allLabel = Yii::t('orders', 'All') . ' (' . array_sum($counts) . ')';

        return [
            'label' => Yii::t('orders', 'Service'),
            'isActive' => $this->serviceId !== null,
            'items' => $this->prepareDropdownItems(
                $this->getServiceDropdownItems($services, $counts),
                'serviceId',
                $allLabel
            ),
        ];
    }

    /**
     * @param array<int, int> $modeCounts
     * @return array{
     *     label: string,
     *     isActive: bool,
     *     items: list<array{label: string, prefix: null, url: string, active: bool, disabled: bool}>
     * }
     */
    private function getModeDropdown(array $modeCounts): array
    {
        return [
            'label' => Yii::t('orders', 'Mode'),
            'isActive' => $this->mode !== null,
            'items' => $this->prepareDropdownItems(
                $this->getModeDropdownItems($modeCounts),
                'mode',
                Yii::t('orders', 'All')
            ),
        ];
    }

    /**
     * @param list<array{id: int|numeric-string, name: string}> $services
     * @param array<int, int> $counts
     * @return list<array{value: int, prefix: int, label: string, count: int, disabled: bool}>
     */
    private function getServiceDropdownItems(array $services, array $counts): array
    {
        $items = [];
        foreach ($services as $service) {
            $id = (int) $service['id'];
            $count = $counts[$id] ?? 0;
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
    private function prepareDropdownItems(array $items, string $attribute, string $allLabel): array
    {
        $params = $this->toQueryParams();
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

    /**
     * @param GetOrdersByParamsEntity $entity
     * @return Query
     */
    public function getOrdersListQuery(GetOrdersByParamsEntity $entity): Query
    {
        return $this->buildFilteredQuery($entity)
            ->orderBy(['orders.id' => SORT_DESC])
            ->andFilterWhere([
                'orders.mode' => $entity->getMode(),
                'orders.service_id' => $entity->getServiceId(),
            ])
            ->select([
                'orders.id',
                'orders.link',
                'orders.quantity',
                'orders.status',
                'orders.mode',
                'orders.created_at',
                'orders.service_id',
                'users.first_name',
                'users.last_name',
            ]);
    }

    /**
     * @param GetOrdersByParamsEntity $entity
     * @param int $batchSize
     * @return Generator
     */
    public function getIterateOrdersRows(GetOrdersByParamsEntity $entity, int $batchSize = 1000): Generator
    {
        $lastId = null;
        do {
            $query = $this->getOrdersListQuery($entity)
                ->orderBy(['orders.id' => SORT_DESC])
                ->limit($batchSize);
            if ($lastId !== null) {
                $query->andWhere(['<', 'orders.id', $lastId]);
            }
            $rows = $query->all();
            foreach ($rows as $row) {
                $lastId = $row['id'];
                yield $row;
            }
        } while (count($rows) === $batchSize);
    }

    /**
     * @param GetOrdersByParamsEntity $entity
     * @return array<int, int> [service_id => count]
     */
    public function getServiceCounts(GetOrdersByParamsEntity $entity): array
    {
        $rows = $this->buildFilteredQuery($entity)
            ->andFilterWhere(['orders.mode' => $entity->getMode()])
            ->select(['service_id' => 'orders.service_id', 'count' => 'COUNT(*)'])
            ->groupBy('orders.service_id')
            ->all();

        return array_map('intval', array_column($rows, 'count', 'service_id'));
    }

    /**
     * @param GetOrdersByParamsEntity $entity
     * @return array<int, int> [mode => count]
     */
    public function getModeCounts(GetOrdersByParamsEntity $entity): array
    {
        $rows = $this->buildFilteredQuery($entity)
            ->andFilterWhere(['orders.service_id' => $entity->getServiceId()])
            ->select(['mode' => 'orders.mode', 'count' => 'COUNT(*)'])
            ->groupBy('orders.mode')
            ->all();

        return array_map('intval', array_column($rows, 'count', 'mode'));
    }

    /**
     * @param GetOrdersByParamsEntity $entity
     * @return Query
     */
    private function buildFilteredQuery(GetOrdersByParamsEntity $entity): Query
    {
        $query = (new Query())
            ->from(['orders' => Order::tableName()])
            ->innerJoin(['users' => User::tableName()], 'orders.user_id = users.id')
            ->andFilterWhere(['orders.status' => $entity->getStatus()]);

        $this->applySearch($query, $entity);

        return $query;
    }

    /**
     * @param Query $query
     * @param GetOrdersByParamsEntity $entity
     * @return void
     */
    private function applySearch(Query $query, GetOrdersByParamsEntity $entity): void
    {
        $search = $entity->getSearch();
        if ($search === null || $search === '') {
            return;
        }
        switch ($entity->getSearchType()) {
            case SearchTypeEnum::id->value:
                $query->andWhere(['orders.id' => $search]);
                break;
            case SearchTypeEnum::link->value:
                $query->andWhere(['orders.link' => $search]);
                break;
            case SearchTypeEnum::username->value:
                $this->applyUsernameSearch($query, $search);
                break;
        }
    }

    /**
     * @param Query $query
     * @param string $search
     * @return void
     */
    private function applyUsernameSearch(Query $query, string $search): void
    {
        $parts = preg_split('/\s+/u', trim($search), 2, PREG_SPLIT_NO_EMPTY);
        $query->andWhere(['like', 'users.first_name', $parts[0]]);
        if (isset($parts[1])) {
            $query->andWhere(['like', 'users.last_name', $parts[1]]);
        }
    }

    /**
     * @return list<array{id: int|numeric-string, name: string}>
     */
    public function getAllServices(): array
    {
        return Service::find()->select(['id', 'name'])->orderBy('id')->asArray()->all();
    }
}
