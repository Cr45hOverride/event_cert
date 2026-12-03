<?php
declare(strict_types=1);

// Pure-PHP fallbacks when the mbstring extension cannot be enabled on shared hosting.
// Guarded by function_exists() so native mbstring is always used when available.

if (!defined('MB_CASE_UPPER')) {
    define('MB_CASE_UPPER', 0);
}
if (!defined('MB_CASE_LOWER')) {
    define('MB_CASE_LOWER', 1);
}
if (!defined('MB_CASE_TITLE')) {
    define('MB_CASE_TITLE', 2);
}

if (!function_exists('mb_internal_encoding')) {
    function mb_internal_encoding(?string $encoding = null): string|bool
    {
        return $encoding === null ? 'UTF-8' : true;
    }
}

if (!function_exists('mb_list_encodings')) {
    function mb_list_encodings(): array
    {
        return ['UTF-8', 'ISO-8859-1', 'ASCII'];
    }
}

if (!function_exists('mb_substitute_character')) {
    function mb_substitute_character(string|int|null $substitute_character = null): string|int|bool
    {
        return $substitute_character === null ? 'none' : true;
    }
}

if (!function_exists('mb_check_encoding')) {
    function mb_check_encoding(array|string|null $value = null, ?string $encoding = null): bool
    {
        if ($value === null) {
            return true;
        }
        if (is_array($value)) {
            foreach ($value as $v) {
                if (!mb_check_encoding($v, $encoding)) {
                    return false;
                }
            }
            return true;
        }
        return preg_match('//u', (string) $value) === 1;
    }
}

if (!function_exists('mb_detect_encoding')) {
    function mb_detect_encoding(string $string, array|string|null $encodings = null, bool $strict = false): string|false
    {
        return preg_match('//u', $string) === 1 ? 'UTF-8' : 'ISO-8859-1';
    }
}

if (!function_exists('mb_convert_encoding')) {
    function mb_convert_encoding(array|string $string, string $to_encoding, array|string|null $from_encoding = null): array|string|false
    {
        if (is_array($string)) {
            return array_map(static fn ($s) => mb_convert_encoding($s, $to_encoding, $from_encoding), $string);
        }
        $from = is_array($from_encoding) ? ($from_encoding[0] ?? 'UTF-8') : ($from_encoding ?? 'UTF-8');
        if (strcasecmp($from, $to_encoding) === 0) {
            return $string;
        }
        if (function_exists('iconv')) {
            $res = @iconv($from, $to_encoding . '//IGNORE', $string);
            if ($res !== false) {
                return $res;
            }
        }
        return $string;
    }
}

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        if (function_exists('iconv_strlen')) {
            $len = @iconv_strlen($string, $encoding ?? 'UTF-8');
            if ($len !== false) {
                return $len;
            }
        }
        $count = @preg_match_all('/./us', $string);
        return $count === false ? strlen($string) : $count;
    }
}

if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        if (function_exists('iconv_substr')) {
            $sub = @iconv_substr($string, $start, $length ?? mb_strlen($string), $encoding ?? 'UTF-8');
            if ($sub !== false) {
                return $sub;
            }
        }
        return $length === null ? substr($string, $start) : substr($string, $start, $length);
    }
}

if (!function_exists('mb_strpos')) {
    function mb_strpos(string $haystack, string $needle, int $offset = 0, ?string $encoding = null): int|false
    {
        if (function_exists('iconv_strpos')) {
            return @iconv_strpos($haystack, $needle, $offset, $encoding ?? 'UTF-8');
        }
        return strpos($haystack, $needle, $offset);
    }
}

if (!function_exists('mb_stripos')) {
    function mb_stripos(string $haystack, string $needle, int $offset = 0, ?string $encoding = null): int|false
    {
        return mb_strpos(strtolower($haystack), strtolower($needle), $offset, $encoding);
    }
}

if (!function_exists('mb_substr_count')) {
    function mb_substr_count(string $haystack, string $needle, ?string $encoding = null): int
    {
        return substr_count($haystack, $needle);
    }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        return strtolower($string);
    }
}

if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper(string $string, ?string $encoding = null): string
    {
        return strtoupper($string);
    }
}

if (!function_exists('mb_convert_case')) {
    function mb_convert_case(string $string, int $mode, ?string $encoding = null): string
    {
        return match ($mode) {
            MB_CASE_UPPER => strtoupper($string),
            MB_CASE_LOWER => strtolower($string),
            default => ucwords(strtolower($string)),
        };
    }
}

if (!function_exists('mb_ucwords')) {
    function mb_ucwords(string $string): string
    {
        return ucwords($string);
    }
}

if (!function_exists('mb_str_split')) {
    function mb_str_split(string $string, int $length = 1, ?string $encoding = null): array
    {
        if ($length < 1) {
            return [];
        }
        $chars = preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY) ?: str_split($string);
        if ($length === 1) {
            return $chars;
        }
        return array_map(static fn ($chunk) => implode('', $chunk), array_chunk($chars, $length));
    }
}

if (!function_exists('mb_ord')) {
    function mb_ord(string $string, ?string $encoding = null): int|false
    {
        if ($string === '') {
            return false;
        }
        $unpack = unpack('N', mb_convert_encoding($string[0] === "\x00" ? $string : mb_substr($string, 0, 1), 'UCS-4BE', 'UTF-8'));
        return $unpack ? (int) $unpack[1] : ord($string[0]);
    }
}

if (!function_exists('mb_chr')) {
    function mb_chr(int $codepoint, ?string $encoding = null): string|false
    {
        if ($codepoint < 0 || $codepoint > 0x10FFFF) {
            return false;
        }
        return html_entity_decode('&#' . $codepoint . ';', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('mb_encode_numericentity')) {
    function mb_encode_numericentity(string $string, array $map, ?string $encoding = null, bool $hex = false): string
    {
        return preg_replace_callback('/[\x80-\xFF]+/u', static function (array $m) use ($hex): string {
            $out = '';
            $chars = preg_split('//u', $m[0], -1, PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($chars as $ch) {
                $cp = mb_ord($ch);
                if ($cp !== false) {
                    $out .= $hex ? ('&#x' . dechex($cp) . ';') : ('&#' . $cp . ';');
                }
            }
            return $out;
        }, $string) ?? $string;
    }
}

if (!function_exists('mb_decode_numericentity')) {
    function mb_decode_numericentity(string $string, array $map, ?string $encoding = null): string
    {
        return html_entity_decode($string, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('mb_decode_mimeheader')) {
    function mb_decode_mimeheader(string $string): string
    {
        return function_exists('iconv_mime_decode') ? (iconv_mime_decode($string, 0, 'UTF-8') ?: $string) : $string;
    }
}
