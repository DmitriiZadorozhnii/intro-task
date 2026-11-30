<?php

namespace orders\repositories;

use orders\models\Service;

class ServiceRepository
{
    /**
     * @return list<array{id: int|numeric-string, name: string}>
     */
    public function getAllServices(): array
    {
        return Service::find()->select(['id', 'name'])->orderBy('id')->asArray()->all();
    }
}
