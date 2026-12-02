<?php

namespace App\Enums;

enum Visibility: string
{
    /** Readable without login. */
    case Public = 'public';

    /** Readable for every logged-in user. */
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => __('Public'),
            self::Private => __('Private (login required)'),
        };
    }
}
