<?php

namespace App\Libraries;

final class PublicId
{
    public static function asset(): string
    {
        return 'a' . bin2hex(random_bytes(16));
    }

    public static function stockItem(): string
    {
        return 's' . bin2hex(random_bytes(16));
    }
}
