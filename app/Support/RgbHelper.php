<?php

namespace App\Support;

final class RgbHelper
{
    /**
     * Extract unique RGB codes like "122,122,122" or "0,63,255" from arbitrary text.
     *
     * @return list<string>
     */
    public static function extractFromText(?string $text): array
    {
        if (! $text) {
            return [];
        }

        preg_match_all('/\b(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\b/', $text, $matches, PREG_SET_ORDER);

        $codes = [];
        foreach ($matches as $m) {
            $r = (int) $m[1];
            $g = (int) $m[2];
            $b = (int) $m[3];
            if ($r <= 255 && $g <= 255 && $b <= 255) {
                $code = "{$r},{$g},{$b}";
                if (! in_array($code, $codes, true)) {
                    $codes[] = $code;
                }
            }
        }

        return $codes;
    }

    public static function toHex(string $rgbCode): string
    {
        $parts = array_map('intval', explode(',', str_replace(' ', '', $rgbCode)));
        if (count($parts) !== 3) {
            return '#71717a';
        }
        [$r, $g, $b] = array_map(fn (int $v) => max(0, min(255, $v)), $parts);

        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }
}
