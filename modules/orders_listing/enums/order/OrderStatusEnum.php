<?php

namespace app\modules\orders_listing\enums\order;

use Yii;

enum OrderStatusEnum: int
{
    case Pending = 0;
    case In_progress = 1;
    case Completed = 2;
    case Canceled = 3;
    case Error = 4;

    /**
     * @return array<string, int>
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
    public function slug(): string
    {
        return match ($this) {
            self::Pending => 'pending',
            self::In_progress => 'inprogress',
            self::Completed => 'completed',
            self::Canceled => 'canceled',
            self::Error => 'error',
        };
    }

    /**
     * @return array
     */
    public static function getSlugs(): array
    {
        return array_map(
            static fn (self $status): string => $status->slug(),
            self::cases()
        );
    }

    /**
     * @param string $slug
     * @return int|null
     */
    public static function getValueBySlug(string $slug): ?int
    {
        foreach (self::cases() as $status) {
            if ($status->slug() === $slug) {
                return $status->value;
            }
        }

        return null;
    }

    /**
     * @return string
     */
    public function label(): string
    {
        return Yii::t('orders', match ($this) {
            self::Pending => 'Pending',
            self::In_progress => 'In progress',
            self::Completed => 'Completed',
            self::Canceled => 'Canceled',
            self::Error => 'Error',
        });
    }

    /**
     * @param int|string|null $value
     * @return string
     */
    public static function labelFor(int|string|null $value): string
    {
        if ($value === null) {
            return '';
        }

        return self::tryFrom((int) $value)?->label() ?? (string) $value;
    }
}
