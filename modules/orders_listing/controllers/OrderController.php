<?php

namespace app\modules\orders_listing\controllers;

use app\modules\orders_listing\services\OrderExporter;
use app\modules\orders_listing\services\OrderService;
use Generator;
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
     * @param array $config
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
        $this->loadFilters($status);
        $result = null;
        $modeItems = [];
        if ($this->orderService->validate()) {
            $result = $this->orderService->getOrdersByFilters();
            $modeItems = $this->orderService->getModeDropdownItems();
        }

        return $this->render('index', [
            'filter' => $this->orderService,
            'result' => $result,
            'statusTabs' => $this->orderService->getStatusTabs(),
            'modeItems' => $modeItems,
        ]);
    }

    /**
     * @param string|null $status
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionExport(?string $status = null): Response
    {
        $this->loadFilters($status);
        if (!$this->orderService->validate()) {
            throw new BadRequestHttpException(
                implode('; ', $this->orderService->getErrorMessages())
            );
        }
        $criteria = $this->orderService->getCriteria();
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->setDownloadHeaders($this->orderExporter->getFileName(), 'text/csv; charset=UTF-8');
        $response->stream = fn (): Generator => $this->orderExporter->stream($criteria);

        return $response;
    }

    /**
     * @param string|null $status
     * @return void
     */
    private function loadFilters(?string $status): void
    {
        $params = Yii::$app->request->queryParams;
        if ($status !== null) {
            $params['status'] = $status;
        }

        $this->orderService->load($params);
    }
}
