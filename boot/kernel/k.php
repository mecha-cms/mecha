<?php

final class K extends Proxy {

    private function __construct() {}

    public static function first(array $value) {
        return array_key_first($value);
    }

    public static function last(array $value) {
        return array_key_last($value);
    }

    public static function name(string $value) {
        $s = implode(D, map(explode(P, strtr($value, "/\\", P . P)), static function ($v) use ($f) {
            return strtr(S::h($v, '-', $f, '_') ?? "", ['__' => '.']);
        }));
        return "" !== $s ? $s : null;
    }

}