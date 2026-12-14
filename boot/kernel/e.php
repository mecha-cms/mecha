<?php

class E extends Proxy {

    private function __construct() {}

    public function s($value, array $lot = []) {
        $e = $value;
        if (true === $e) {
            return $lot['true'] ?? 'true';
        }
        if (false === $e) {
            return $lot['false'] ?? 'false';
        }
        if (null === $e) {
            return $lot['null'] ?? 'null';
        }
        if (is_string($e)) {
            return $lot[$e] ?? $e;
        }
        if (is_object($e) && !method_exists($e, '__toString')) {
            return serialize($e);
        }
        return (string) $e;
    }

}