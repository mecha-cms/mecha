<?php

final class A extends Proxy {

    private function __construct() {}

    private static function _patch($a, $b, $deep) {
        foreach ($b as $k => $v) {
            $a[$k] = $deep > 0 && is_array($v) && is_array($a[$k] ?? 0) ? self::_patch($a[$k], $v, $deep - 1) : $v;
        }
        return $a;
    }

    public static function all(array $value, callable $valid, $that = null, $scope = 'static') {
        if (!$value) {
            return true;
        }
        return array_all($value, F::pin($valid, $that, $scope));
    }

    public static function any(array $value, callable $valid, $that = null, $scope = 'static') {
        if (!$value) {
            return false;
        }
        return array_any($value, F::pin($valid, $that, $scope));
    }

    public static function chunk(array $value, int $step = 5, int $at = -1, $keys = false) {
        if ($step < 1) {
            return $value;
        }
        return $at > -1 ? array_slice($value, $at * $step, $step, $keys) : array_chunk($value, $step, $keys);
    }

    public static function drop(array $value, ?callable $valid = null, $that = null, $scope = 'static') {
        if (!$value) {
            return null;
        }
        $valid = F::pin($valid ??= function ($v, $k) {
            return "" === $v || null === $v || [] === $v;
        }, $that, $scope);
        foreach ($value as $k => $v) {
            if (is_array($v)) {
                if ($v = self::drop($v, $valid, $that, $scope)) {
                    $value[$k] = $v;
                } else {
                    unset($value[$k]); // Drop!
                }
            } else {
                if ($valid($v, $k)) {
                    unset($value[$k]); // Drop!
                }
            }
        }
        return $value ?: null;
    }

    public static function e(array $value, array $r = []) {
        foreach ($value as &$v) {
            $v = S::e($v);
        }
        unset($v);
        return $value;
    }

    public static function find(array $value, callable $valid, $that = null, $scope = 'static') {
        return array_find($value, F::pin($valid, $that, $scope));
    }

    public static function first(array $value) {
        return array_first($value);
    }

    public static function get(array $from, string $key, string $join = '.') {
        if (!$from) {
            return null;
        }
        $keys = str_replace(P, $join, explode($join, S::v($key, $join, "", P) ?? ""));
        foreach ($keys as $key) {
            if (!is_array($from) || !array_key_exists($key, $from)) {
                return null;
            }
            $from = $from[$key];
        }
        return $from;
    }

    public static function has(array $from, string $key, string $join = '.') {
        if (!$from) {
            return false;
        }
        $keys = str_replace(P, $join, explode($join, S::v($key, $join, "", P) ?? ""));
        foreach ($keys as $key) {
            if (!is_array($from) || !array_key_exists($key, $from)) {
                return false;
            }
            $from = $from[$key];
        }
        return true;
    }

    public static function is(array $value, callable $valid, $keys = false, $that = null, $scope = 'static') {
        if (!$value) {
            return $value;
        }
        $value = array_filter($value, F::pin($valid, $that, $scope), ARRAY_FILTER_USE_BOTH);
        return $keys ? $value : array_values($value);
    }

    public static function last(array $value) {
        return array_last($value);
    }

    public static function let(array &$from, string $key, string $join = '.') {
        if (!$from) {
            return false;
        }
        $keys = str_replace(P, $join, explode($join, S::v($key, $join, "", P) ?? ""));
        $k = array_pop($keys);
        while ($keys) {
            $key = array_shift($keys);
            if (is_array($from) && array_key_exists($key, $from)) {
                $from =& $from[$key];
            }
        }
        if (is_array($from) && array_key_exists($k, $from)) {
            unset($from[$k]);
            return true;
        }
        return false;
    }

    public static function map(array $value, callable $at, $keys = false, $that = null, $scope = 'static') {
        if (!$value) {
            return $value;
        }
        $k = array_keys($value);
        $v = array_map(F::pin($at, $that, $scope), $value, $k);
        return $keys ? array_combine($k, $v) : $v;
    }

    public static function not(array $value, callable $valid, $keys = false, $that = null, $scope = 'static') {
        if (!$value) {
            return $value;
        }
        $valid = F::pin($valid, $that, $scope);
        $value = array_filter($value, function ($v, $k) use ($valid) {
            return !$valid($v, $k);
        }, ARRAY_FILTER_USE_BOTH);
        return $keys ? $value : array_values($value);
    }

    public static function o(array $value, $safe = true) {
        if (is_array($value)) {
            $value = $safe && array_is_list($value) ? $value : (object) $value;
            foreach ($value as &$v) {
                $v = self::o($v, $safe);
            }
            unset($v);
        }
        return $value;
    }

    public static function patch(array $value, ...$values) {
        $deep = true;
        if (count($values) > 1) {
            $last = last($values);
            if (false === $last || true === $last || is_int($last) && $last >= 0) {
                $deep = array_pop($values);
            }
        }
        if (0 === $deep || false === $deep) {
            return array_replace($value, ...$values);
        }
        if (true === $deep) {
            return array_replace_recursive($value, ...$values);
        }
        foreach ($values as $v) {
            $value = self::_patch($value, $v, $deep);
        }
        return $value;
    }

    public static function pluck(array $from, string $key, $value = null, $keys = false, $that = null, $scope = 'static') {
        if (!$from) {
            return [];
        }
        $deep = false !== strpos(S::v($key, '.', "", P) ?? "", '.');
        return self::map($from, function ($v, $k) use ($deep, $key, $value) {
            if ($deep && is_array($v)) {
                return self::get($v, $key) ?? $value;
            }
            return $v[$key] ?? $value;
        }, $keys, $that, $scope);
    }

    function pop(array &$value, $keys = false) {
        if ($keys) {
            if (!$value) {
                return null;
            }
            $r = $value[$key = array_key_last($value)];
            unset($value[$key]);
            return $r;
        }
        return array_pop($value);
    }

    public static function set(array &$to, string $key, $value = null, string $join = '.') {
        $keys = str_replace(P, $join, explode($join, S::v($key, $join, "", P) ?? ""));
        $k = array_pop($keys);
        while ($keys) {
            $key = array_shift($keys);
            if (!array_key_exists($key, $to)) {
                $to[$key] = [];
            }
            $to =& $to[$key];
        }
        return ($to[$k] = $value);
    }

    public static function shake(array $value, $keys = false) {
        // <https://www.php.net/function.shuffle#94697>
        if ($keys) {
            $keys = array_keys($value);
            $values = [];
            shuffle($keys);
            foreach ($keys as $key) {
                $values[$key] = $value[$key];
            }
            $value = $values;
            unset($keys, $values);
        } else {
            shuffle($value);
        }
        return $value;
    }

    public static function shift(array &$value, $keys = false) {
        if ($keys) {
            if (!$value) {
                return null;
            }
            $r = $value[$key = array_key_first($value)];
            unset($value[$key]);
            return $r;
        }
        return array_shift($value);
    }

}