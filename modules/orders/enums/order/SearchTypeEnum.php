<?php

namespace orders\enums\order;

use Yii;

enum SearchTypeEnum: int
{
    case id = 1;
    case link = 2;
    case username = 3;

    /**
     * @return array<string, int>
     */
    public static function toArray(): array
    {
        return array_column(self::cases(), 'value', 'name');
    }

    /**
     * @return list<int>
     */
    public static function getValues(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return string
     */
    public function label(): string
    {
        return Yii::t('orders', match ($this) {
            self::id => 'Order ID',
            self::link => 'Link',
            self::username => 'Username',
        });
    }

    /**
     * @return array<int, string> [value => label]
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
