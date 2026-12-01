<?php

namespace orders\widgets;

use yii\base\Widget;
use yii\helpers\Html;

class HeaderDropdown extends Widget
{
    /** @var string */
    public string $label = '';

    public bool $isActive = false;

    /** @var array */
    public array $items = [];

    /**
     * @return string
     */
    public function run(): string
    {
        $menuItems = [];
        foreach ($this->items as $item) {
            $menuItems[] = $this->renderItem($item);
        }

        return $this->render('header-dropdown', [
            'id' => $this->getId(),
            'label' => $this->label,
            'isActive' => $this->isActive,
            'menuItems' => implode("\n", $menuItems),
        ]);
    }

    /** @param array{label: string, prefix: int|string|null, url: string, active: bool, disabled: bool} $item */
    private function renderItem(array $item): string
    {
        $label = Html::encode($item['label']);
        if ($item['prefix'] !== null) {
            $prefix = Html::tag('span', Html::encode($item['prefix']), ['class' => 'label-id']);
            $label = $prefix . ' ' . $label;
        }
        $itemOptions = [];
        $linkOptions = [];
        if ($item['active']) {
            Html::addCssClass($itemOptions, 'active');
        }
        if ($item['disabled']) {
            Html::addCssClass($itemOptions, 'disabled');
            $linkOptions = ['tabindex' => '-1', 'aria-disabled' => 'true'];
        }
        $link = Html::a($label, $item['url'], $linkOptions);

        return Html::tag('li', $link, $itemOptions);
    }
}
