<?php

final class S extends Proxy {

    private function __construct() {}

    public static $f = [
        '°' => 'deg',
        '¹' => '1', '²' => '2', '³' => '3',
        'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
        'Æ' => 'AE',
        'Ç' => 'C',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'Ð' => 'D',
        'Ñ' => 'N',
        'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
        'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'Ý' => 'Y',
        'Þ' => 'Th',
        'ß' => 'ss',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'æ' => 'ae',
        'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ð' => 'd',
        'ñ' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ý' => 'y', 'ÿ' => 'y',
        'þ' => 'th'
    ];

    public static function apart(string $value, array $raw = [], array $void = []) {
        if ("" === ($s = $value)) {
            return [];
        }
        if (strcspn($s, '&<') === ($limit = strlen($s))) {
            return [[$s, 0]];
        }
        $i = 0;
        $r = [];
        $raw = $raw ? array_flip($raw) : [];
        $void = $void ? array_flip($void) : [];
        while ($i < $limit) {
            $c = $s[$i];
            // <https://www.w3.org/TR/xml#sec-references>
            if ('&' === $c && false !== ($n = strpos($s, ';', $i))) {
                $r[] = [substr($s, $i, $n -= $i - 1), -1];
                $i += $n;
                continue;
            }
            if ('<' === $c) {
                $c = $s[$i + 1] ?? 0;
                if ('!' === $c) {
                    // <https://www.w3.org/TR/xml#sec-comments>
                    if (0 === substr_compare($s, '--', $i + 2, 2) && false !== ($n = strpos($s, '-->', $i))) {
                        $r[] = [substr($s, $i, $n -= $i - 3), 1];
                        $i += $n;
                        continue;
                    }
                    // <https://www.w3.org/TR/xml#sec-cdata-sect>
                    if (0 === substr_compare($s, '[CDATA[', $i + 2, 7) && false !== ($n = strpos($s, ']]>', $i))) {
                        $r[] = [substr($s, $i, $n -= $i - 3), 1];
                        $i += $n;
                        continue;
                    }
                    // <https://www.w3.org/TR/xml#sec-entexpand>
                    // <https://www.w3.org/TR/xml#vc-roottype>
                    $d = 0;
                    $n = 2;
                    while ($i + $n < $limit) {
                        $c = $s[$i + $n++];
                        if ("'" === $c || '"' === $c) {
                            $n += strcspn($s, $c, $i + $n) + 1;
                            continue;
                        }
                        if ('[' === $c) {
                            ++$d;
                        } else if (']' === $c && $d) {
                            --$d;
                        } else if ('>' === $c && !$d) {
                            break;
                        }
                    }
                    $r[] = [substr($s, $i, $n), 1];
                    $i += $n;
                    continue;
                }
                // <https://www.w3.org/TR/xml#sec-pi>
                if ('?' === $c) {
                    $n = 2;
                    while ($i + $n < $limit) {
                        $c = $s[$i + $n++];
                        if ("'" === $c || '"' === $c) {
                            $n += strcspn($s, $c, $i + $n) + 1;
                            continue;
                        }
                        if ('?' === $c && '>' === ($s[$i + $n] ?? 0)) {
                            ++$n;
                            break;
                        }
                    }
                    $r[] = [substr($s, $i, $n), 1];
                    $i += $n;
                    continue;
                }
                // <https://www.w3.org/TR/xml#sec-starttags>
                $n = 1;
                while ($i + $n < $limit) {
                    $c = $s[$i + $n++];
                    if ("'" === $c || '"' === $c) {
                        $n += strcspn($s, $c, $i + $n) + 1;
                        continue;
                    }
                    if ('>' === $c) {
                        break;
                    }
                }
                $v = [substr($s, $i, $n), 2, $n];
                // <https://www.w3.org/TR/xml#d0e2480>
                if ('/' === ($s[$i + $n - 1] ?? 0)) {
                    $v[1] = 1;
                    $v[3] = true;
                } else {
                    if (isset($raw[$k = substr($s, $i + 1, strcspn($s, " \n\r\t>", $i + 1))])) {
                        $eat = $i + $n;
                        while (false !== ($e = strpos($s, '</' . $k, $eat))) {
                            $eat = $e + strlen($k) + 2;
                            $eat += strspn($s, " \n\r\t", $eat);
                            if ('>' === ($s[$eat] ?? 0)) {
                                $r[] = [substr($s, $i, ++$eat - $i), 1, $n, $e - ($i = $eat)];
                                continue 2;
                            }
                            if (false === ($e = strpos($s, '>', $eat))) {
                                break;
                            }
                            ++$e;
                        }
                        $r[] = [substr($s, $i), 1, $n, null];
                        break;
                    }
                    // <https://www.w3.org/TR/2011/WD-html-markup-20110113/syntax.html#void-elements>
                    if (isset($void[$k])) {
                        $v[1] = 1;
                    }
                }
                $r[] = $v;
                $i += $n;
                continue;
            }
            if ($n = strcspn($s, '&<', $i)) {
                $r[] = [substr($s, $i, $n), 0];
                $i += $n;
                continue;
            }
            $r[] = [substr($s, $i), 0];
            break;
        }
        return $r;
    }

    public static function c(string $value, $f = false, string $keep = "") {
        $s = strtr(preg_replace_callback('/([^\p{L}\p{M}\p{N}])([\p{L}\p{M}\p{N}])/u', static function ($m) use ($keep) {
            if (false !== strpos($keep, $m[1])) {
                return $m[1] . $m[2];
            }
            return $m[1] . S::u($m[2]);
        }, S::f($value, $f, $keep) ?? ""), [' ' => ""]);
        return "" !== $s ? $s : null;
    }

    public static function camel(...$lot) {
        return self::c(...$lot);
    }

    public static function e($value, array $lot = []) {
        if (!is_string($s = $value)) {
            return $s;
        }
        if ("" !== $s && '0' === $s[0] && strspn($s, '01234567') === strlen($s)) {
            return octdec($s);
        }
        if (is_numeric($s)) {
            return false !== strpos($s, '.') ? (float) $s : (int) $s;
        }
        if (array_key_exists($s, A::patch([
            'FALSE' => false,
            'NULL' => null,
            'TRUE' => true,
            'false' => false,
            'null' => null,
            'true' => true
        ], $lot))) {
            return $lot[$s];
        }
        return $s;
    }

    public static function f(string $value, $f = true, string $keep = "") {
        $s = strip_tags(html_entity_decode($value, ENT_HTML5 | ENT_QUOTES, 'UTF-8'));
        if (!$f || is_array($f)) {
            $s = $lot ? strtr($s, A::patch(self::$f, false === $f ? [] : (array) $f)) : $s;
        }
        $s = preg_replace('/[^\p{L}\p{M}\p{N}' . S::x($keep) . ']+/u', ' ', $s);
        return "" !== $s ? $s : null;
    }

    public static function filter(...$lot) {
        return self::f(...$lot);
    }

    public static function h(string $value, string $join = '-', $f = false, string $keep = "") {
        $s = strtr(preg_replace_callback('/\p{Lu}/u', static function ($m) use ($join) {
            return $join . self::l($m[0]);
        }, self::f($value, $f, $keep) ?? ""), [
            ' ' => $join,
            ' ' . $join => $join,
            $join . $join => $join
        ]);
        return "" !== $s ? $s : null;
    }

    public static function kebab(string $value, string $join = '-', $f = false) {
        return "" !== ($s = trim(self::h($value, $join, $f) ?? "", $join)) ? $s : null;
    }

    public static function l(string $value) {
        return "" !== ($s = function_exists($f = 'mb_strtolower') ? $f($value) : strtolower($value)) ? $s : null;
    }

    public static function lower(...$lot) {
        return self::l(...$lot);
    }

    public static function n(string $value, $tab = '    ', string $c = ' ') {
        if ("" === ($s = $value)) {
            return null;
        }
        $s = strtr($s, ["\xef\xbb\xbf" => "", "\r\n" => "\n", "\r" => "\n"]);
        if (is_int($tab) && $tab > 0) {
            $s = explode("\n", $s);
            foreach ($s as &$ss) {
                while (false !== ($pad = strstr($ss, "\t", true))) {
                    $ss = $pad . str_repeat($c, $tab - ($n = strlen($pad)) % $tab) . substr($ss, $n + 1);
                }
            }
            unset($ss);
            $s = implode("\n", $s);
        } else if (is_string($tab)) {
            $s = strtr($s, ["\t" => $tab]);
        }
        return "" !== $s ? $s : null;
    }

    public static function p(string $value, $f = false, string $keep = "") {
        $s = strtr(preg_replace_callback('/(^|[^\p{L}\p{M}\p{N}])([\p{L}\p{M}\p{N}])/u', static function ($m) use ($keep) {
            return $m[1] . self::u($m[2]);
        }, self::f($value, $f, $keep) ?? ""), [' ' => ""]);
        return "" !== $s ? $s : null;
    }

    public static function pair(string $value) {
        $i = strspn($s = $value, $c = " \n\r\t");
        $limit = strlen($s);
        $r = [];
        if ($i >= $limit) {
            return $r;
        }
        while ($i < $limit) {
            if (0 === ($n = strcspn($s, $c . '=', $i))) {
                break;
            }
            $k = substr($s, $i, $n);
            $i += $n;
            $i += strspn($s, $c, $i);
            if ($i >= $limit || '=' !== $s[$i]) {
                $r[$k] = true;
                continue;
            }
            ++$i;
            if ($i >= $limit || false !== strpos($c, $s[$i])) {
                $r[$k] = "";
                $i += strspn($s, $c, $i);
                continue;
            }
            if ($i < $limit) {
                $q = $s[$i];
                if ("'" === $q || '"' === $q) {
                    ++$i;
                    // Attribute value is left open for some reason until the end of the stream
                    if (false === ($n = strpos($s, $q, $i))) {
                        $r[$k] = substr($s, $i);
                        return $r;
                    }
                    $r[$k] = substr($s, $i, $n - $i);
                    $i = $n + 1;
                    $i += strspn($s, $c, $i);
                    continue;
                }
            }
            if ($n = strcspn($s, $c, $i)) {
                $r[$k] = substr($s, $i, $n);
                $i += $n;
            } else {
                $r[$k] = "";
            }
            $i += strspn($s, $c, $i);
        }
        return $r;
    }

    public static function pascal(...$lot) {
        return self::p(...$lot);
    }

    public static function step(string $value, string $join = '.', int $dir = 1) {
        $value = self::v($value, $join, "", P) ?? "";
        if (false === strpos($value, $join)) {
            return ["" => $value];
        }
        $limit = count($values = explode($join, $value));
        $r = [];
        if (-1 === $dir) {
            for ($i = $limit - 1; $i >= 0; --$i) {
                $r[implode($join, array_slice($values, 0, $i))] ??= implode($join, array_slice($values, $i));
            }
        } else {
            for ($i = $limit; $i >= 1; --$i) {
                $r[implode($join, array_slice($values, $i))] ??= implode($join, array_slice($values, 0, $i));
            }
        }
        return $r;
    }

    public static function t(string $value, string $open = '"', ?string $close = null) {
        if ("" === ($s = $value)) {
            return $s;
        }
        if ("" !== $open && 0 === strpos($s, $open)) {
            $s = substr($s, strlen($open));
        }
        $close ??= $open;
        if ("" !== $close && $close === substr($s, $end = -strlen($close))) {
            $s = substr($s, 0, $end);
        }
        return "" !== $s ? $s : null;
    }

    public static function trim(...$lot) {
        return self::t(...$lot);
    }

    public static function u(...$lot) {
        return self::upper(...$lot);
    }

    public static function upper(string $value) {
        return "" !== ($s = function_exists($f = 'mb_strtoupper') ? $f($value) : strtoupper($value)) ? $s : null;
    }

    public static function v(string $value, string $c = "'", string $d = '!#$()*+-.:<=>?[]^{|}', ?string $e = null) {
        $c .= $d;
        if ("" === ($s = $value) || false === strpos($s, "\\")) {
            return "" !== $s ? $s : null;
        }
        static $m = [];
        if (!isset($m[$c . $e])) {
            $limit = strlen($c);
            $r = ["\\\\" => "\\"];
            for ($i = 0; $i < $limit; ++$i) {
                $r["\\" . $c[$i]] = $e ?? $c[$i];
            }
            $m[$c . $e] = $r;
        }
        return "" !== ($s = strtr($s, $m[$c . $e])) ? $s : null;
    }

    public static function w(string $value, array $keep = [], $break = false) {
        // Assume HTML input
        if (($s = self::n($value, 0) ?? "") && ($keep || strcspn($s, " &<\f\n\r\t\v") !== strlen($s))) {
            $keep = is_string($keep) ? explode(',', $keep) : (array) $keep;
            $s = strip_tags(html_entity_decode($s, ENT_HTML5 | ENT_QUOTES, 'UTF-8'), $keep);
            $s = trim(preg_replace('/' . ($break ? '[ \f\t\v]+' : '\s+') . '/', ' ', $s));
            return "" !== $s ? $s : null;
        }
        // Assume path input
        $s = trim(rawurldecode(preg_replace('/[-]+/', ' ', trim($s, '#-.@_~'))));
        return "" !== $s ? $s : null;
    }

    public static function x(string $value, string $c = "'", string $d = '!#$()*+-.:<=>?[]^{|}', ?string $e = null) {
        $c .= $d;
        if ("" === ($s = $value) || strcspn($s, $c . "\\") === strlen($s)) {
            return "" !== $s ? $s : null;
        }
        static $m = [];
        if (!isset($m[$c . $e])) {
            $limit = strlen($c);
            $r = ["\\" => "\\\\"];
            for ($i = 0; $i < $limit; ++$i) {
                $r[$c[$i]] = "\\" . $c[$i];
            }
            $m[$c . $e] = $r;
        }
        return "" !== ($s = strtr($s, $m[$c . $e])) ? $s : null;
    }

}