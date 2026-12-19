<?php

class Hook extends Proxy {

    private function __construct() {}

    private static function key($of) {
        if (!is_object($of)) {
            return $of;
        }
        if ($of instanceof Closure) {
            $r = new ReflectionFunction($of);
            $n = $r->getName();
            if (0 !== strpos($n, '{closure') && !$r->getClosureThis()) {
                $o = $r->getClosureCalledClass()?->name ?? $r->getClosureScopeClass()?->name;
                return $o ? $o . '::' . $n : $n;
            }
        }
        return spl_object_id($of);
    }

    protected static $lot;

    public static function get(?string $name = null) {
        $c = static::class;
        if (isset($name)) {
            return self::$lot[1][$c][$name] ?? null;
        }
        return self::$lot[1][$c] ?? [];
    }

    public static function hit($name, array $lot = [], $that = null, $scope = null) {
        $c = static::class;
        if (is_array($name)) {
            foreach ($name as $v) {
                if (null !== ($r = self::hit($v, $lot, $that, $scope))) {
                    $lot[0] = $r;
                }
            }
        } else {
            if (!isset(self::$lot[1][$c][$name])) {
                self::$lot[1][$c][$name] = [];
                return $lot[0] ?? null;
            }
            if (null !== $that) {
                foreach (self::$lot[1][$c][$name] as $v) {
                    if (null !== ($r = _hit($v['task'], $lot, $that, $scope))) {
                        $lot[0] = $r;
                    }
                }
            } else {
                foreach (self::$lot[1][$c][$name] as $v) {
                    if (null !== ($r = _hit($v['task'], $lot))) {
                        $lot[0] = $r;
                    }
                }
            }
        }
        return $lot[0] ?? null;
    }

    public static function let($name = null, ?callable $task = null) {
        $c = static::class;
        if (is_string($task)) {
            $task = trim($task, "\\");
        }
        if (is_array($name)) {
            foreach ($name as $v) {
                self::let($v, $name);
            }
        } else if (isset($name)) {
            if (isset(self::$lot[1][$c][$name])) {
                if (isset($task)) {
                    self::$lot[0][$c][$name] = [];
                    foreach (self::$lot[1][$c][$name] as $k => $v) {
                        if ($v['task'] === $task) {
                            self::$lot[0][$c][$name][self::key($task)] = $v;
                            unset(self::$lot[1][$c][$name][$k]);
                        }
                    }
                } else {
                    self::$lot[0][$c][$name] = 1;
                    unset(self::$lot[1][$c][$name]);
                }
            } else {
                if (isset($task)) {
                    self::$lot[0][$c][$name][self::key($task)] = 1;
                } else {
                    self::$lot[0][$c][$name] = 1;
                }
            }
        } else {
            self::$lot[1][$c] = [];
        }
    }

    public static function set($name, callable $task, float $stack = 10) {
        $c = static::class;
        if (is_string($task)) {
            $task = trim($task, "\\");
        }
        if (is_array($name)) {
            foreach ($name as $v) {
                self::set((string) $v, $task, $stack);
            }
        } else {
            if (empty(self::$lot[0][$c][$name][self::key($task)])) {
                if (!isset(self::$lot[1][$c][$name])) {
                    self::$lot[1][$c][$name] = [];
                }
                self::$lot[1][$c][$name][] = [
                    'stack' => (float) $stack,
                    'task' => $task
                ];
                if (count(self::$lot[1][$c][$name]) > 1) {
                    usort(self::$lot[1][$c][$name], static function ($a, $b) {
                        return $a['stack'] <=> $b['stack'];
                    });
                }
            }
        }
    }

}