<?php

namespace orders\controllers;

use orders\services\OrderExporter;
use orders\services\OrderSearch;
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
     * @param OrderExporter $orderExporter
     * @param array<string, mixed> $config
     */
    public function __construct(
        $id,
        $module,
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
        $orderSearch = new OrderSearch();
        $orderSearch->scenario = OrderSearch::SCENARIO_LISTING_EXPORT;
        $orderSearch->load(Yii::$app->request->queryParams);
        if ($status !== null) {
            $orderSearch->status = $status;
        }

        return $this->render('index', $orderSearch->getOrdersList());
    }

    /**
     * @param string|null $status
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionExport(?string $status = null): Response
    {
        $orderSearch = new OrderSearch();
        $orderSearch->scenario = OrderSearch::SCENARIO_LISTING_EXPORT;
        $orderSearch->load(Yii::$app->request->queryParams);
        if ($status !== null) {
            $orderSearch->status = $status;
        }
        if (!$orderSearch->validate()) {
            throw new BadRequestHttpException(
                implode('; ', $orderSearch->getErrorMessages())
            );
        }
        $response = Yii::$app->response;
        $response->format = Response::FORMAT_RAW;
        $response->setDownloadHeaders($this->orderExporter->getFileName(), 'text/csv; charset=UTF-8');
        $response->stream = fn (): Generator => $this->orderExporter->stream($orderSearch);

        return $response;
    }
}
