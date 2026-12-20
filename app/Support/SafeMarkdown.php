<?php

namespace App\Support;

use Illuminate\Support\Str;

final class SafeMarkdown
{
    public static function render(?string $markdown): string
    {
        if (! $markdown || trim($markdown) === '') {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
