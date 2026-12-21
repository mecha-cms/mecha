<?php

class Batch extends Proxy {

    protected $join;
    protected $lot;

    protected static $c;

    public function __call(string $kin, array $lot = []) {
        return $this->a8e($kin) ? $this->{$kin} : parent::__call($kin, $lot);
    }

    public function __construct(iterable $lot = [], string $join = ', ') {
        $this->join = $join;
        $this->lot = y($lot);
    }

    public function __get(string $key): mixed {
        return $this->c6e($key) ? $this->{$key}() : $this->__call($key);
    }

    public function __invoke(string $join = ', ', ?callable $valid = null): mixed {
        return implode($join, $valid ? _is($this->lot, $valid ?? function ($v, $k) {
            // Ignore value(s) that cannot be converted to a string
            if (is_array($v) || is_object($v) && !method_exists($v, '__toString')) {
                return false;
            }
            // Ignore `false` and `null` value(s)
            return false !== $v && null !== $v;
        }, false, $this) : $this->lot);
    }

    public function __toString(): string {
        return (string) $this->join($this->join);
    }

    public function _keys() {
        return array_keys($this->lot);
    }

    public function _value($value, $key) {
        return $value;
    }

    public function _values() {
        return array_values($this->lot);
    }

    public function all(callable $valid) {
        return _all($this->lot, function ($v, $k) use ($valid) {
            return $valid($this->value($v, $k), $k);
        }, $this);
    }

    public function any(callable $valid) {
        return _any($this->lot, function ($v, $k) use ($valid) {
            return $valid($this->value($v, $k), $k);
        }, $this);
    }

    public function at() {
        return self::$c[$this][2] ?? 0;
    }

    public function batch() {
        return 0 !== ($lot = self::$c[$this][0]->lot ?? 0) ? new static($lot, $this->join) : $this;
    }

    public function chunk(int $step = 5, int $at = -1, $keys = false) {
        $that = new static(_chunk($this->lot, $step, $at, $keys), $this->join);
        self::$c ??= new WeakMap;
        self::$c[$that] = [$this, $step, $at];
        return $that;
    }

    public function count(): int {
        return count($this->lot);
    }

    public function find(callable $valid) {
        return _find($this->lot, function ($v, $k) use ($valid) {
            return $valid($this->value($v, $k), $k);
        }, $this);
    }

    public function first() {
        return ($lot = $this->lot) ? $this->value(array_first($lot), array_key_first($lot)) : null;
    }

    public function get(?string $key = null) {
        if (!$this->lot) {
            return null;
        }
        return isset($key) ? _get($this->lot, $key) : $this->lot;
    }

    public function getIterator(): Traversable {
        foreach ($this->lot as $k => $v) {
            yield $k => $this->value($v, $k);
        }
    }

    public function has(?string $key) {
        return _has($this->lot, $key);
    }

    public function is(callable $valid, $keys = false) {
        return new static(_is($this->lot, function ($v, $k) use ($valid) {
            return $valid($this->value($v, $k), $k);
        }, $keys, $this), $this->join);
    }

    public function join(string $join = ', ') {
        return $this->__invoke($join);
    }

    public function keys() {
        return new static($this->_keys(), $this->join);
    }

    public function last() {
        return ($lot = $this->lot) ? $this->value(array_last($lot), array_key_last($lot)) : null;
    }

    public function let(?string $key = null) {
        if (isset($key)) {
            return _let($this->lot, $key);
        }
        $this->lot = [];
        return true;
    }

    public function limit(int $limit = 5, $keys = false) {
        return new static(_limit($this->lot, $limit, $keys), $this->join);
    }

    public function map(callable $at, $keys = false) {
        return new static(_map($this->lot, function ($v, $k) use ($at) {
            return $at($this->value($v, $k), $k);
        }, $keys, $this), $this->join);
    }

    public function not(callable $valid, $keys = false) {
        return new static(_not($this->lot, function ($v, $k) use ($valid) {
            return $valid($this->value($v, $k), $k);
        }, $keys, $this), $this->join);
    }

    public function offsetExists($key): bool {
        return array_key_exists($key, $this->lot);
    }

    public function offsetGet($key): mixed {
        return $this->value($this->lot[$key] ?? null, $key);
    }

    public function offsetSet($key, $value): void {
        $value = $this->_value($value, $key);
        isset($key) ? ($this->lot[$key] = $value) : ($this->lot[] = $value);
    }

    public function offsetUnset($key): void {
        unset($this->lot[$key]);
    }

    public function pluck($key, $value = null, $keys = false) {
        if (!$lot = $this->lot) {
            return new static($lot, $this->join);
        }
        $deep = false !== strpos(v($key = (string) $key, '.', "", P) ?? "", '.');
        return new static(_map($lot, function ($v, $k) use ($deep, $key, $value) {
            $v = $this->value($v, $k);
            if ($deep) {
                if (is_array($v)) {
                    return _get($v, $key) ?? $value;
                }
                if (is_object($v)) {
                    if (0 === strpos($key, '__')) {
                        return $this;
                    }
                    $key = str_replace(P, '.', explode('.', v($key, '.', "", P) ?? "", 2));
                    $s = $v->{$key[0]} ?? $v->{n2k($key[0])} ?? null;
                    if ($v instanceof ArrayAccess) {
                        $s ??= $v->offsetGet($key[0]) ?? null;
                    }
                    if (is_iterable($s) && isset($key[1])) {
                        return _get(y($s, true), x($key[1], P, "", '.')) ?? $value;
                    }
                    return $s ?? $value;
                }
            }
            if (is_array($v)) {
                return $v[$key] ?? $value;
            }
            if (is_object($v)) {
                if (0 === strpos($key, '__')) {
                    return $this;
                }
                $s = $v->{$key} ?? $v->{n2k($key)} ?? null;
                if ($v instanceof ArrayAccess) {
                    $s ??= $v->offsetGet($key) ?? null;
                }
                return $s ?? $value;
            }
            return $value;
        }, $keys, $this), $this->join);
    }

    public function pop($keys = false) {
        return ($lot = $this->lot) ? $this->value(_pop($this->lot, $keys), array_key_last($lot)) : null;
    }

    public function reverse($keys = false) {
        return new static(_reverse($this->lot, $keys), $this->join);
    }

    public function set($key, $value = null) {
        return _set($this->lot, $key, $value);
    }

    public function shake($keys = false) {
        return new static(_shake($this->lot, $keys), $this->join);
    }

    public function shift($keys = false) {
        return ($lot = $this->lot) ? $this->value(_shift($this->lot, $keys), array_key_first($lot)) : null;
    }

    public function slice(int $at, ?int $limit = null, $keys = false) {
        return new static(_slice($this->lot, $at, $limit, $keys), $this->join);
    }

    public function sort($sort = 1, $keys = false) {
        if (count($lot = $this->lot) < 2) {
            if (!$keys && $lot) {
                $this->lot = [current($lot)];
            }
            return $this;
        }
        [$d, $key, $value] = ($f = is_callable($sort)) ? [1, null, null] : array_replace([1, null, null], (array) $sort);
        if (null !== $key) {
            $values = $this->pluck($key, $value, true)->get();
        } else {
            $values = [];
            foreach ($lot as $k => $v) {
                $values[$k] = $this->value($v, $k);
            }
        }
        if ($f) {
            $sort = _pin($sort, $this);
        } else {
            $desc = -1 === $d || SORT_DESC === $d;
            $sort = static function ($a, $b) use ($desc) {
                return $desc ? $b <=> $a : $a <=> $b;
            };
        }
        $ref = array_keys($lot);
        usort($ref, static function ($a, $b) use ($sort, $values) {
            return $sort($values[$a], $values[$b]);
        });
        $top = [];
        foreach ($ref as $r) {
            $keys ? ($top[$r] = $lot[$r]) : ($top[] = $lot[$r]);
        }
        $this->lot = $top;
        return $this;
    }

    public function step() {
        return self::$c[$this][1] ?? 0;
    }

    public function total() {
        return count(self::$c[$this][0] ?? $this);
    }

    public function value($value, $key) {
        return $value;
    }

    public function values() {
        return new static($this->_values(), $this->join);
    }

    public static function from(...$lot) {
        if (isset($lot[0]) && is_string($lot[0])) {
            $lot[0] = explode($lot[1] ?? ', ', $lot[0]);
        }
        return new static(...$lot);
    }

}