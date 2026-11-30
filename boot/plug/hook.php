<?php

function hook(...$lot) {
    return count($lot) < 2 ? Hook::get(...$lot) : (is_array($lot[1] ?? 0) ? Hook::hit(...$lot) : Hook::set(...$lot));
}

function kick(?string $to = null, ?int $status = null) {
    $to = Hook::hit('kick', [$to, $status]);
    header('location: ' . ("" === $to ? '/' : ($to ?? '/')), true, $status ?? 301);
    exit;
}