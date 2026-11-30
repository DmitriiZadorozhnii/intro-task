<?php

namespace app\modules\orders_listing\repositories;

use app\modules\orders_listing\models\Service;

class ServiceRepository
{
    /**
     * @return array
     */
    public function getAllServices(): array
    {
        return Service::find()->select(['id', 'name'])->orderBy('id')->asArray()->all();
    }
}
