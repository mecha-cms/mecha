<?php

final class G extends Proxy {

    private function __construct() {}

    public static function a() {}
    public static function like() {}

    public static function pattern(string $glob, string $q = '#') {
        $deep = $i = 0;
        $limit = strlen($glob);
        $s = "";
        while ($i < $limit) {
            $s .= preg_quote(substr($glob, $i, $eat = strcspn($glob, '*,?[{}', $i)), $q);
            $i += $eat;
            if ($i >= $limit) {
                break;
            }
            $c = $glob[$i++];
            $d = $deep > 0;
            if ('*' === $c) {
                if ('*' === ($glob[$i] ?? 0)) {
                    $s .= ($d ? "" : '(') . '.+?' . ($d ? "" : ')');
                    ++$i;
                    continue;
                }
                $s .= ($d ? "" : '(') . '[^/]+' . ($d ? "" : ')');
                continue;
            }
            if (',' === $c) {
                $s .= $d ? '|' : $c;
                continue;
            }
            if ('?' === $c) {
                $s .= ($d ? "" : '(') . '[^/]' . ($d ? "" : ')');
                continue;
            }
            if ('[' === $c) {
                if (false === ($eat = strpos($glob, ']', $i))) {
                    $s .= preg_quote(substr($glob, $i - 1), $q);
                    break;
                }
                $o = substr($glob, $i, $eat - $i);
                if ('!' === ($o[0] ?? 0)) {
                    $o[0] = '^';
                }
                $s .= ($d ? "" : '(') . '[' . $o . ']' . ($d ? "" : ')');
                $i = $eat + 1;
                continue;
            }
            if ('{' === $c) {
                $s .= '(' . ($d ? '?:' : "");
                ++$deep;
                continue;
            }
            if ('}' === $c) {
                $s .= ')';
                --$deep;
                continue;
            }
        }
        return $q[0] . '^' . $s . '$' . ($q[1] ?? $q[0]) . 's';
    }

    public static function y() {}

}