<?php

namespace app\modules\orders_listing\enums\order;

use Yii;

enum OrderModeEnum: int
{
    case Manual = 0;
    case Auto = 1;

    /**
     * @return array
     */
    public static function toArray(): array
    {
        return array_column(self::cases(), 'value', 'name');
    }

    /**
     * @return array
     */
    public static function getNames(): array
    {
        return array_column(self::cases(), 'name');
    }

    /**
     * @param string $name
     * @return int|null
     */
    public static function getValueByName(string $name): ?int
    {
        return self::toArray()[$name] ?? null;
    }

    /**
     * @return string
     */
    public function label(): string
    {
        return Yii::t('orders', match ($this) {
            self::Manual => 'Manual',
            self::Auto => 'Auto',
        });
    }

    /**
     * @param int|string|null $value
     * @return string
     */
    public static function labelFor(int|string|null $value): string
    {
        return self::tryFrom((int) $value)?->label() ?? (string) $value;
    }
}
