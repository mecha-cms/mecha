<?php

foreach ([
    'HTML' => static function (?string $value): ?string {
        return "" !== ($s = htmlspecialchars_decode($value ?? "", ENT_HTML5 | ENT_QUOTES | ENT_SUBSTITUTE)) ? $s : null;
    },
    'JSON' => static function ($value, $dent = false): ?string {
        $value = json_encode($value ?? "", JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_UNICODE);
        if (false === $dent) {
            return false !== $value ? $value : null;
        }
        if (is_int($dent)) {
            $dent = str_repeat(' ', $dent);
        }
        $d = $i = 0;
        $limit = strlen($value);
        $s = "";
        while ($i < $limit) {
            $c = $value[$i];
            if ('"' === ($c = $value[$i])) {
                $start = $i++;
                while ($i < $limit) {
                    $i += strcspn($value, '"' . "\\", $i);
                    if ($c === ($value[$i] ?? 0)) {
                        break;
                    }
                    $i += 2;
                }
                $s .= substr($value, $start, ++$i - $start);
                continue;
            }
            if ('[' === $c || '{' === $c) {
                $n = $value[$i + 1] ?? 0;
                if (']' === $n || '}' === $n) {
                    $i += 2;
                    $s .= $c . $n;
                    continue;
                }
                $s .= $c . "\n" . str_repeat($dent, ++$d);
                ++$i;
                continue;
            }
            if (']' === $c || '}' === $c) {
                $s .= "\n" . str_repeat($dent, --$d) . $c;
                ++$i;
                continue;
            }
            if (',' === $c) {
                $s .= $c . "\n" . str_repeat($dent, $d);
                ++$i;
                continue;
            }
            if (':' === $c) {
                $s .= $c . ' ';
                ++$i;
                continue;
            }
            if ($at = strcspn($value, ',:]}')) {
                $i += $at;
                $s .= substr($value, $i, $at);
                continue;
            }
            $s .= $c;
            ++$i;
        }
        return "" !== $s ? $s : null;
    },
    'base64' => static function (?string $value): ?string {
        return "" !== ($s = base64_encode($value ?? "")) ? $s : null;
    },
    'camel' => static function (?string $value, $f = false): ?string {
        return c($value ?? "", $f);
    },
    'entity' => static function (?string $value, $hex = false, int $pad = 4): ?string {
        if ("" === ($value ?? "")) {
            return null;
        }
        $m = function_exists('mb_ord');
        $s = "";
        $value = $m ? mb_str_split($value, 1, 'UTF-8') : str_split($value);
        for ($i = 0, $n = count($value); $i < $n; ++$i) {
            $v = $m ? mb_ord($value[$i], 'UTF-8') : ord($value[$i]);
            if ($hex) {
                $v = dechex($v);
            }
            if ($pad) {
                $v = str_pad($v, $pad, '0', STR_PAD_LEFT);
            }
            $s .= '&#' . ($hex ? 'x' : "") . $v . ';';
        }
        return "" !== $s ? $s : null;
    },
    'kebab' => static function (?string $value, string $join = '-', $f = false): ?string {
        return "" !== ($s = trim(h($value, $join, $f) ?? "", $join)) ? $s : null;
    },
    'link' => static function (?string $value): ?string {
        return _link($value ?? "");
    },
    'lower' => static function (?string $value): ?string {
        return l($value ?? "");
    },
    'pascal' => static function (?string $value, $f = false) {
        return p($value ?? "", $f);
    },
    'path' => static function (?string $value): ?string {
        return _path($value ?? "");
    },
    'query' => static function (?array $value): ?string {
        return a2q($value ?? []);
    },
    'route' => static function (?string $value): ?string {
        return _route($value ?? "");
    },
    'serial' => static function ($value): ?string {
        return "" !== ($s = serialize($value)) ? $s : null;
    },
    'snake' => static function (?string $value, $f = false): ?string {
        return static::kebab($value, '_', $f);
    },
    'text' => static function (?string $value, $keep = []) {
        return w($value ?? "", $keep);
    },
    'upper' => static function (?string $value): ?string {
        return u($value ?? "");
    }
] as $k => $v) {
    To::_($k, $v);
}

// Alias(es)…
foreach ([
    'html' => 'HTML'
] as $k => $v) {
    To::_($k, To::_($v));
}