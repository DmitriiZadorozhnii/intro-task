<?php

namespace app\modules\orders_listing\widgets;

use Yii;
use yii\base\Widget;

class HeaderDropdown extends Widget
{
    /** @var string */
    public string $label = '';

    /** @var string */
    public string $param = '';

    /**
     * @var array
     */
    public array $items = [];

    /** @var string|int|null */
    public string|int|null $current = null;

    /** @var string|null */
    public ?string $allLabel = null;

    /** @var array */
    public array $queryParams = [];

    /**
     * @return string
     */
    public function run(): string
    {
        $current = $this->current === null || $this->current === '' ? null : (string) $this->current;
        $menu = [
            $this->prepareItem(
                $this->allLabel ?? Yii::t('orders', 'All'),
                null,
                $current === null,
                false
            ),
        ];
        foreach ($this->items as $item) {
            $menu[] = $this->prepareItem(
                $item['label'],
                $item['value'],
                (string) $item['value'] === $current,
                (bool) ($item['disabled'] ?? false),
                $item['prefix'] ?? null
            );
        }

        return $this->render('header-dropdown', [
            'id' => $this->getId(),
            'label' => $this->label,
            'items' => $menu,
        ]);
    }

    /**
     * @param string $label
     * @param int|string|null $value
     * @param bool $active
     * @param bool $disabled
     * @param int|string|null $prefix
     * @return array
     */
    private function prepareItem(
        string $label,
        int|string|null $value,
        bool $active,
        bool $disabled,
        int|string|null $prefix = null,
    ): array {
        $params = $this->queryParams;
        unset($params['page']);
        if ($value === null) {
            unset($params[$this->param]);
        } else {
            $params[$this->param] = $value;
        }
        $classes = [];
        if ($active) {
            $classes[] = 'active';
        }
        if ($disabled) {
            $classes[] = 'disabled';
        }

        return [
            'label' => $label,
            'prefix' => $prefix,
            'disabled' => $disabled,
            'class' => implode(' ', $classes),
            'url' => $disabled ? '#' : array_merge(['/orders_listing/order/index'], $params),
        ];
    }
}
