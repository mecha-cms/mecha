<?php

final class O extends Proxy {

    private function __construct() {}

    public static function name(string $value) {
        $s = implode(D, A::map(explode(P, strtr($value, "/\\", P . P)), static function ($v) use ($f) {
            return ltrim(strtr(S::h($v, '-', $f, '_') ?? "", [
                '_-' => '_',
                '__-' => '.',
                '__' => '.'
            ]), '-');
        }));
        return "" !== $s ? $s : null;
    }

    public static function pin(object $object, $that = null, $scope = 'static') {
        if (is_string($that)) {
            $scope = $that;
            $that = null;
        }
        return $that ? $object->bindTo($that, $scope) : $object;
    }

}