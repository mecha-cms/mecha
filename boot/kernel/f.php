<?php

final class F extends Proxy {

    private function __construct() {}

    public static function hit(callable $task, array $lot = [], $that = null, $scope = 'static') {
        return self::pin($task, $that, $scope)(...$lot);
    }

    public function pin(callable $task, $that = null, $scope = 'static') {
        $task = $task instanceof Closure ? $task : Closure::fromCallable($task);
        if (is_string($that)) {
            $scope = $that;
            $that = null;
        }
        return $that ? $task->bindTo($that, $scope) : $task;
    }

}