<?php

foreach ([
    'HTML' => static function (?string $value, $deep = false): ?string {
        return "" !== ($s = htmlspecialchars($value ?? "", ENT_HTML5 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', !!$deep)) ? $s : null;
    },
    'JSON' => static function (?string $value, $array = false) {
        return "" !== ($s = $value = json_decode($value ?? "", $array)) ? $s : null;
    },
    'base64' => static function (?string $value): ?string {
        return "" !== ($s = base64_decode($value ?? "")) ? $s : null;
    },
    'entity' => static function (?string $value): ?string {
        return "" !== ($s = html_entity_decode($value ?? "", ENT_HTML5 | ENT_QUOTES)) ? $s : null;
    },
    'link' => static function (?string $value): ?string {
        return _path($value ?? "");
    },
    'path' => static function (?string $value): ?string {
        return _link($value ?? "");
    },
    'query' => static function (?string $from, $eval = true, $value = true): array {
        return q2a($from ?? "", $eval, $value);
    },
    'serial' => static function (?string $value): ?string {
        return "" !== ($s = unserialize($value ?? "")) ? $s : null;
    }
] as $k => $v) {
    From::_($k, $v);
}

// Alias(es)…
foreach ([
    'html' => 'HTML',
    'json' => 'JSON'
] as $k => $v) {
    From::_($k, From::_($v));
}