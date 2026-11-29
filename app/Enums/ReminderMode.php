<?php

namespace App\Enums;

enum ReminderMode: string
{
    /** Use every enabled reminder rule marked as default. */
    case Default = 'default';

    /** Use only the rules chosen for this product. */
    case Custom = 'custom';

    /** Never notify for this product. */
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::Default => 'Default',
            self::Custom => 'Custom',
            self::Off => 'Off',
        };
    }
}
