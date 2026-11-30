<?php

namespace orders\helpers;

use Yii;

final class OrderUrl
{
    private const INDEX_ROUTE = 'orders/order/index';
    private const EXPORT_ROUTE = 'orders/order/export';

    /**
     * @param array<string, scalar|null> $params
     * @return string
     */
    public static function index(array $params = []): string
    {
        return Yii::$app->urlManager->createUrl(array_merge([self::INDEX_ROUTE], $params));
    }

    /**
     * @param array<string, scalar|null> $params
     * @return string
     */
    public static function export(array $params = []): string
    {
        return Yii::$app->urlManager->createUrl(array_merge([self::EXPORT_ROUTE], $params));
    }
}
