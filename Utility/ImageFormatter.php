<?php

namespace Utility;

class ImageFormatter
{
    public static function formatName(string $originalName, int $userId): string
    {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        return 'post_' . time() . '_' . $userId . '.' . $ext;
    }
}