<?php

final class H extends Proxy {

    private function __construct() {}

    private static $c = [null, null];

    public static function ask($key = true) {
        if (null === ($h = self::$c[0])) {
            if (function_exists($f = 'apache_request_headers')) {
                $h = A::e(array_change_key_case((array) $f(), CASE_LOWER));
            }
            foreach ($_SERVER as $k => $v) {
                if (0 === strpos($k, 'HTTP_')) {
                    $h[strtolower(strtr(substr($k, 5), '_', '-'))] = S::e($v);
                }
            }
            self::$c[0] = $h;
        }
        if (is_array($key)) {
            $r = [];
            foreach ($key as $k => $v) {
                is_int($k) ? ($r[$k = strtolower($v)] = $h[$k] ?? null) : ($r[$k = strtolower($k)] = $h[$k] ?? $v);
            }
            return $r;
        }
        if (is_string($key)) {
            return $h[strtolower($key)] ?? null;
        }
        return $h;
    }

    public static function get($key) {
        return self::reply($key);
    }

    public static function has($key) {
        // TODO
    }

    public static function IP() {
        if ($for = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? "") {
            $s = trim(strstr($for, ',', true) ?: $for);
        } else {
            $s = $_SERVER['REMOTE_ADDR'];
        }
        return filter_var($s, FILTER_VALIDATE_IP) ? $s : null;
    }

    public static function kick(?string $to = null, ?int $status = null) {
        $to = Hook::hit('kick', [$to, $status]);
        header('location: ' . ("" === $to ? '/' : ($to ?? '/')), true, $status ?? 301);
        exit;
    }

    public static function let($key) {
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $v && header_remove(strtolower($k));
            }
        } else {
            header_remove(strtolower($k));
        }
    }

    public static function set($key, $value = null) {
        self::$c[1] = null; // Clear cache
        if (is_array($key)) {
            foreach ($key as $k => $v) {
                $k = strtolower($k);
                if (is_array($v)) {
                    foreach ($v as $vv) {
                        header($k . ': ' . E::s($vv), false);
                    }
                    continue;
                }
                header($k . ': ' . E::s($v), true);
            }
        } else {
            header(strtolower($key) . ': ' . E::s($value), false);
        }
    }

    public static function reply($key = true) {
        if (null === ($h = self::$c[1])) {
            if (function_exists($f = 'apache_response_headers')) {
                $h = A::e(array_change_key_case((array) $f(), CASE_LOWER));
            }
            foreach (headers_list() as $v) {
                [$k, $v] = A::patch([null, null], explode(':', $v, 2));
                if (is_string($v)) {
                    $v = S::e(trim($v));
                    if (isset($c[$k = strtolower($k)]) && $v !== $h[$k]) {
                        $h[$k] = (array) $h[$k];
                        $h[$k][] = $v;
                        continue;
                    }
                    $h[$k] = $v;
                }
            }
            self::$c[1] = $h;
        }
        if (is_array($key)) {
            $r = [];
            foreach ($key as $k => $v) {
                is_int($k) ? ($r[$k = strtolower($v)] = $h[$k] ?? null) : ($r[$k = strtolower($k)] = $h[$k] ?? $v);
            }
            return $r;
        }
        if (is_string($key)) {
            return $h[strtolower($key)] ?? null;
        }
        return $h;
    }

    public static function status(?int $value = null) {
        return isset($value) ? http_response_code($value) : http_response_code();
    }

    public static function type(?string $value = null) {
        if (!isset($type)) {
            if (is_string($type = self::ask('content-type') ?? self::reply('content-type'))) {
                return trim(strstr($type . ';', ';', true));
            }
            return null;
        }
        self::set('content-type', trim(strstr($type . ';', ';', true)) . '; charset=utf-8');
    }

}