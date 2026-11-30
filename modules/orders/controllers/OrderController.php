<?php

namespace orders\controllers;

use orders\enums\order\SearchTypeEnum;
use orders\services\OrderExporter;
use orders\services\OrderService;
use Generator;
use orders\helpers\OrderUrl;
use orders\models\OrderFilter;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;

class OrderController extends Controller
{
    /**
     * @param string $id
     * @param \yii\base\Module $module
     * @param OrderService $orderService
     * @param OrderExporter $orderExporter
     * @param array<string, mixed> $config
     */
    public function __construct(
        $id,
        $module,
        private readonly OrderService $orderService,
        private readonly OrderExporter $orderExporter,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    /**
     * @param string|null $status
     * @return string
     */
    public function actionIndex(?string $status = null): string
    {
        $filter = $this->loadFilters($status);
        $filter->scenario = OrderFilter::SCENARIO_LISTING;
        $indexUrl = OrderUrl::index();
        $this->view->params['ordersIndexUrl'] = $indexUrl;
        if (!$filter->validate()) {
            return $this->render('_errors', [
                'filter' => $filter,
                'indexUrl' => $indexUrl,
            ]);
        }
        $result = $this->orderService->getOrdersByFilters($filter);

        return $this->render('index', [
            'result' => $result,
            'statusTabs' => $this->orderService->getStatusTabs($filter),
            'serviceDropdown' => $this->orderService->getServiceDropdown($filter, $result),
            'modeDropdown' => $this->orderService->getModeDropdown($filter, $result->modeCounts),
            'searchForm' => [
                'filter' => $filter,
                'searchUrl' => OrderUrl::index(['status' => $filter->status]),
                'searchTypes' => SearchTypeEnum::options(),
                'selectedSearchType' => (int) ($filter->searchType ?? SearchTypeEnum::id->value),
            ],
            'exportUrl' => OrderUrl::export($filter->toQueryParams()),
        ]);
    }

    /**
     * @param string|null $status
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionExport(?string $status = null): Response
    {
        $filter = $this->loadFilters($status);
        if (!$filter->validate()) {
            throw new BadRequestHttpException(
                implode('; ', $filter->getErrorMessages())
            );
        }
        $criteria = $filter->getCriteria();
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->setDownloadHeaders($this->orderExporter->getFileName(), 'text/csv; charset=UTF-8');
        $response->stream = fn (): Generator => $this->orderExporter->stream($criteria);

        return $response;
    }

    /**
     * @param string|null $status
     * @return OrderFilter
     */
    private function loadFilters(?string $status): OrderFilter
    {
        $params = Yii::$app->request->queryParams;
        if ($status !== null) {
            $params['status'] = $status;
        }
        $filter = new OrderFilter();
        $filter->load($params);

        return $filter;
    }
}
