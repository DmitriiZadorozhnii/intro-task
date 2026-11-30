<?php

namespace app\modules\orders_listing\repositories;

use app\modules\orders_listing\enums\order\SearchTypeEnum;
use app\modules\orders_listing\models\Order;
use app\modules\orders_listing\models\User;
use Generator;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class OrderRepository
{
    /**
     * @param array $criteria
     * @param int $pageSize
     * @param int $totalCount
     * @return ActiveDataProvider
     */
    public function getDataProvider(
        array $criteria,
        int $pageSize,
        int $totalCount,
    ): ActiveDataProvider {
        $query = $this->buildListQuery($criteria)->orderBy(['orders.id' => SORT_DESC]);

        return new ActiveDataProvider([
            'query' => $query,
            'pagination' => [
                'pageSize' => $pageSize,
                'pageSizeParam' => false,
            ],
            'totalCount' => $totalCount,
            'sort' => false,
        ]);
    }

    /**
     * @param array $criteria
     * @return array<int, int> [service_id => count]
     */
    public function getServiceCounts(array $criteria): array
    {
        $query = $this->buildBaseQuery();

        $this->applyCommonFilters($query, $criteria);
        $this->applyModeFilter($query, $criteria);

        $rows = $query->select(['orders.service_id', 'cnt' => 'COUNT(*)'])->groupBy('orders.service_id')->all();
        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['service_id']] = (int) $row['cnt'];
        }

        return $counts;
    }

    /**
     * @param array $criteria
     * @return array<int, int> [mode => count]
     */
    public function getModeCounts(array $criteria): array
    {
        $query = $this->buildBaseQuery();

        $this->applyCommonFilters($query, $criteria);
        $this->applyServiceFilter($query, $criteria);

        $rows = $query->select(['orders.mode', 'cnt' => 'COUNT(*)'])->groupBy('orders.mode')->all();
        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['mode']] = (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * @param array $criteria
     * @param int $batchSize
     * @return Generator
     */
    public function iterateByFilters(array $criteria, int $batchSize = 1000): Generator
    {
        $lastId = null;
        do {
            $query = $this->buildListQuery($criteria)->orderBy(['orders.id' => SORT_DESC])->limit($batchSize);
            if ($lastId !== null) {
                $query->andWhere(['<', 'orders.id', $lastId]);
            }
            $rows = $query->all();
            foreach ($rows as $row) {
                yield $row;
            }

            $lastId = $rows !== [] ? $rows[array_key_last($rows)]['id'] : null;
        } while (count($rows) === $batchSize);
    }

    /**
     * @return Query
     */
    private function buildBaseQuery(): Query
    {
        return (new Query())
            ->from(['orders' => Order::tableName()])
            ->innerJoin(['users' => User::tableName()], 'orders.user_id = users.id');
    }

    /**
     * @param array $criteria
     * @return Query
     */
    private function buildListQuery(array $criteria): Query
    {
        $query = $this->buildBaseQuery()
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

        $this->applyCommonFilters($query, $criteria);
        $this->applyModeFilter($query, $criteria);
        $this->applyServiceFilter($query, $criteria);

        return $query;
    }

    /**
     * @param Query $query
     * @param array $criteria
     * @return void
     */
    private function applyCommonFilters(Query $query, array $criteria,): void
    {
        $query->andFilterWhere(['orders.status' => $criteria['status'],]);
        $search = $criteria['search'];
        if ($search === null || $search === '') {
            return;
        }
        switch ($criteria['searchType']) {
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
    private function applyUsernameSearch(
        Query $query,
        string $search,
    ): void {
        $parts = preg_split('/\s+/u', trim($search), 2, PREG_SPLIT_NO_EMPTY);
        $query->andWhere(['like', 'users.first_name', $parts[0]]);
        if (isset($parts[1])) {
            $query->andWhere(['like', 'users.last_name', $parts[1]]);
        }
    }

    /**
     * @param Query $query
     * @param array $criteria
     * @return void
     */
    private function applyModeFilter(
        Query $query,
        array $criteria,
    ): void {
        $query->andFilterWhere(['orders.mode' => $criteria['mode']]);
    }

    /**
     * @param Query $query
     * @param array $criteria
     * @return void
     */
    private function applyServiceFilter(
        Query $query,
        array $criteria,
    ): void {
        $query->andFilterWhere(['orders.service_id' => $criteria['serviceId']]);
    }
}
