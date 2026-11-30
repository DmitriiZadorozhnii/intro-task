<?php

namespace orders\models;

use orders\enums\order\OrderModeEnum;
use orders\enums\order\OrderStatusEnum;
use orders\enums\order\SearchTypeEnum;
use Yii;
use yii\base\Model;

class OrderFilter extends Model
{
    public const SCENARIO_LISTING = 'listing';

    public mixed $status = null;
    public mixed $search = null;
    public mixed $searchType = null;
    public mixed $serviceId = null;
    public mixed $mode = null;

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
                'except' => self::SCENARIO_LISTING,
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
}
