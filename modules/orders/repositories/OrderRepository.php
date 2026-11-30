<?php

namespace orders\repositories;

use orders\enums\order\SearchTypeEnum;
use orders\models\Order;
use orders\models\User;
use Generator;
use yii\data\ActiveDataProvider;
use yii\db\Query;

class OrderRepository
{
    /**
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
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
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
     * @return array<int, int> [service_id => count]
     */
    public function getServiceCounts(array $criteria): array
    {
        $query = $this->buildBaseQuery($criteria)
            ->andFilterWhere(['orders.mode' => $criteria['mode']]);

        return $this->countByColumn($query, 'orders.service_id');
    }

    /**
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
     * @return array<int, int> [mode => count]
     */
    public function getModeCounts(array $criteria): array
    {
        $query = $this->buildBaseQuery($criteria)
            ->andFilterWhere(['orders.service_id' => $criteria['serviceId']]);

        return $this->countByColumn($query, 'orders.mode');
    }

    /** @return array<int, int> */
    private function countByColumn(Query $query, string $column): array
    {
        $rows = $query
            ->select(['value' => $column, 'count' => 'COUNT(*)'])
            ->groupBy($column)
            ->all();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['value']] = (int) $row['count'];
        }

        return $counts;
    }

    /**
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
     * @param int $batchSize
     * @return Generator
     */
    public function iterateByFilters(array $criteria, int $batchSize = 1000): Generator
    {
        $lastId = null;
        do {
            $query = $this->buildListQuery($criteria)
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
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
     * @return Query
     */
    private function buildBaseQuery(array $criteria): Query
    {
        $query = (new Query())
            ->from(['orders' => Order::tableName()])
            ->innerJoin(['users' => User::tableName()], 'orders.user_id = users.id')
            ->andFilterWhere(['orders.status' => $criteria['status']]);

        $this->applySearch($query, $criteria);

        return $query;
    }

    /**
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
     * @return Query
     */
    private function buildListQuery(array $criteria): Query
    {
        return $this->buildBaseQuery($criteria)
            ->andFilterWhere([
                'orders.mode' => $criteria['mode'],
                'orders.service_id' => $criteria['serviceId'],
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
     * @param Query $query
     * @param array{status: ?int, mode: ?int, serviceId: ?int, search: ?string, searchType: ?int} $criteria
     * @return void
     */
    private function applySearch(Query $query, array $criteria): void
    {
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
}
