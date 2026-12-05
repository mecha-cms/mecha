<?php !session_id() && session_start();

if (defined('TEST')) {
    if (!is_dir($folder = __DIR__ . D . 'log')) {
        mkdir($folder, 0775, true);
    }
    ini_set('error_log', $folder . D . 'error');
    if (false === TEST) {
        error_reporting(0);
        ini_set('display_errors', false);
        ini_set('display_startup_errors', false);
        ini_set('max_execution_time', 300); // 5 minute(s)
    } else {
        error_reporting(E_ALL);
        ini_set('display_errors', true);
        ini_set('display_startup_errors', true);
        ini_set('html_errors', 0);
    }
}

function a($value, $safe = true) {
    if ($safe && is_object($value) && 'stdClass' !== get_class($value)) {
        return $value;
    }
    if (is_array($value) || is_object($value)) {
        $value = (array) $value;
        foreach ($value as &$v) {
            $v = a($v, $safe);
        }
        unset($v);
    }
    return $value;
}

function all(array $value, $valid = null, $that = null, $scope = 'static') {
    if (!$value) {
        return true;
    }
    if (!is_callable($valid) && null !== $valid) {
        $valid = function ($v) use ($valid) {
            return $v === $valid;
        };
    }
    $p = pin($valid, $that, $scope);
    foreach ($value as $k => $v) {
        if (!$p($v, $k)) {
            return false;
        }
    }
    return true;
}

function any(array $value, $valid = null, $that = null, $scope = 'static') {
    if (!$value) {
        return false;
    }
    if (!is_callable($valid) && null !== $valid) {
        $valid = function ($v) use ($valid) {
            return $v === $valid;
        };
    }
    $p = pin($valid, $that, $scope);
    foreach ($value as $k => $v) {
        if ($p($v, $k)) {
            return true;
        }
    }
    return false;
}

function apart(string $value, array $raw = [], array $void = []) {
    $r = [];
    $s = "";
    if ("" === $value) {
        return $r;
    }
    $c1 = " \n\r\t";
    $c2 = '0123456789';
    $c3 = 'abcdef';
    $c4 = 'ABCDEF';
    $c5 = $c3 . 'ghijklmnopqrstuvwxyz';
    $c6 = $c4 . 'GHIJKLMNOPQRSTUVWXYZ';
    $c7 = $c1 . '>';
    $i = 0;
    $limit = strlen($value);
    $raw = $raw ? array_flip($raw) : [];
    $void = $void ? array_flip($void) : [];
    while ($i < $limit) {
        $c = $value[$i];
        $next = $i + 1 < $limit ? $value[$i + 1] : "\0";
        // <https://www.w3.org/TR/xml#sec-references>
        if ('&' === $c && false === strpos($c1, $next)) {
            $n = $i + 1;
            if ($n < $limit && '#' === $value[$n]) {
                ++$n;
                if ($n < $limit && ('X' === $value[$n] || 'x' === $value[$n])) {
                    $m = strspn($value, $c2 . $c3 . $c4, $n += 1);
                } else {
                    $m = strspn($value, $c2, $n);
                }
                if ($m && $n + $m < $limit && ';' === $value[$n + $m]) {
                    "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                    $r[] = [substr($value, $i, $n + $m - $i + 1), -1];
                    $i = $n + $m + 1;
                    continue;
                }
            } else {
                if ($m = strspn($value, $c5 . $c6, $n)) {
                    $n += $m;
                    $n += strspn($value, $c2 . $c5 . $c6, $n);
                    if ($n < $limit && ';' === $value[$n]) {
                        "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                        $r[] = [substr($value, $i, $n - $i + 1), -1];
                        $i = $n + 1;
                        continue;
                    }
                }
            }
        }
        if ('<' === $c && false === strpos($c7, $next)) {
            if ('!' === $next) {
                // <https://www.w3.org/TR/xml#sec-comments>
                if (0 === substr_compare($value, '<!--', $i, 4)) {
                    if (false !== ($z = strpos($value, '-->', $i + 4))) {
                        "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                        $r[] = [substr($value, $i, $z - $i + 3), 1];
                        $i = $z + 3;
                        continue;
                    }
                }
                // <https://www.w3.org/TR/xml#sec-cdata-sect>
                if (0 === substr_compare($value, '<![CDATA[', $i, 9)) {
                    if (false !== ($n = strpos($value, ']]>', $i + 9))) {
                        "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                        $r[] = [substr($value, $i, $n - $i + 3), 1];
                        $i = $n + 3;
                        continue;
                    }
                }
                // <https://www.w3.org/TR/xml#sec-entexpand>
                // <https://www.w3.org/TR/xml#vc-roottype>
                $n = $i + 2;
                if ($n >= $limit || false !== strpos($c7, $value[$n])) {
                    $s .= '<';
                    ++$i;
                    continue;
                }
                $deep = $q = 0;
                $n = $i + 2;
                while ($n < $limit) {
                    $v = $value[$n];
                    if ($q) {
                        $q === $v && ($q = 0);
                    } else {
                        if ("'" === $v || '"' === $v) {
                            $q = $v;
                        } else if ('[' === $v) {
                            ++$deep;
                        } else if (']' === $v && $deep > 0) {
                            --$deep;
                        } else if ('>' === $v && 0 === $deep) {
                            break;
                        }
                    }
                    ++$n;
                }
                if ($n < $limit) {
                    "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                    $r[] = [substr($value, $i, $n - $i + 1), 1];
                    $i = $n + 1;
                    continue;
                }
            }
            // <https://www.w3.org/TR/xml#sec-pi>
            if ('?' === $next) {
                $n = $i + 2;
                $q = 0;
                while ($n < $limit) {
                    $v = $value[$n];
                    if ($q) {
                        $q === $v && ($q = 0);
                    } else {
                        if ("'" === $v || '"' === $v) {
                            $q = $v;
                        } else if ('?' === $v && $n + 1 < $limit && '>' === $value[$n + 1]) {
                            break;
                        }
                    }
                    ++$n;
                }
                if ($n < $limit) {
                    "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                    $r[] = [substr($value, $i, $n - $i + 2), 1];
                    $i = $n + 2;
                    continue;
                }
            }
            // <https://www.w3.org/TR/xml#sec-starttags>
            $n = $i + 1;
            $q = 0;
            while ($n < $limit) {
                $v = $value[$n];
                if ($q) {
                    $q === $v && ($q = 0);
                } else {
                    if ("'" === $v || '"' === $v) {
                        $q = $v;
                    } else if ('>' === $v) {
                        break;
                    }
                }
                ++$n;
            }
            $start = $n - $i + 1;
            if ($n < $limit) {
                $z = $i + 1;
                $z += strspn($value, $c1, $z, $n - $z);
                $m = strlen($name = substr($value, $z, min(strcspn($value, $c1 . '/>', $z), $n - $z)));
                if (isset($raw[$name])) {
                    $n += 1;
                    while (1) {
                        // Raw HTML is left open for some reason until the end of the stream
                        if ("" !== $name && false === ($z = strpos($value, '</' . $name, $n))) {
                            "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                            $r[] = [substr($value, $i), 1, $start, null];
                            return $r;
                        }
                        $y = $z + 2 + $m;
                        $y += strspn($value, $c1, $y);
                        if ($y < $limit && '>' === $value[$y]) {
                            "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                            $r[] = [substr($value, $i, $y - $i + 1), 1, $start, -($y - $z + 1)];
                            $i = $y + 1;
                            continue 2;
                        }
                        $n = max($y, $z + 1);
                    }
                }
                "" !== $s && ($r[] = [$s, 0]) && ($s = "");
                $x = $n - 1;
                while ($x > $i && false !== strpos($c1, $value[$x])) --$x;
                $v = [substr($value, $i, $start), 2, $start];
                // <https://www.w3.org/TR/2011/WD-html-markup-20110113/syntax.html#void-elements>
                if (isset($void[$name])) {
                    $v[1] = 1;
                    $v[3] = false;
                // <https://www.w3.org/TR/xml#d0e2480>
                } else if ($x > $i && '/' === $value[$x]) {
                    $v[1] = 1;
                    $v[3] = true;
                }
                $r[] = $v;
                $i = $n + 1;
                continue;
            }
        }
        $s .= $c;
        ++$i;
    }
    "" !== $s && ($r[] = [$s, 0]) && ($s = "");
    return $r;
}

function ask($key = true) {
    if (null === ($h = lot('H')[0])) {
        if (function_exists($f = 'apache_request_headers')) {
            $h = e(array_change_key_case((array) $f(), CASE_LOWER));
        }
        foreach ($_SERVER as $k => $v) {
            if (0 === strpos($k, 'HTTP_')) {
                $h[strtolower(strtr(substr($k, 5), '_', '-'))] = e($v);
            }
        }
        lot('H')[0] = $h;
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

function b($value, array $range = [0, null]) {
    if (isset($range[0]) && $value < $range[0]) {
        return $range[0];
    }
    if (isset($range[1]) && $value > $range[1]) {
        return $range[1];
    }
    return $value;
}

function batch(...$lot) {
    return Batch::from(...$lot);
}

function c(?string $value, $f = false, string $keep = "") {
    $s = strtr(preg_replace_callback('/([^\p{L}\p{M}\p{N}])([\p{L}\p{M}\p{N}])/u', static function ($m) use ($keep) {
        if (false !== strpos($keep, $m[1])) {
            return $m[1] . $m[2];
        }
        return $m[1] . u($m[2]);
    }, f($value, $f, $keep) ?? ""), [' ' => ""]);
    return "" !== $s ? $s : null;
}

function c2f(?string $value, $f = false) {
    $value = implode(D, map(explode(P, strtr($value ?? "", "\\/", P . P)), static function ($v) use ($f) {
        return ltrim(strtr(h($v, '-', $f, '_') ?? "", [
            '_-' => '_',
            '__-' => '.',
            '__' => '.'
        ]), '-');
    }));
    return "" !== $value ? $value : null;
}

function check(string $token, $key = 0) {
    $past = $_SESSION['token'][$key ?? bin2hex(random_bytes(8))] ?? [0, ""];
    return $past[1] && $token && $past[1] === $token ? $token : false;
}

function choke(int $for = 1, $key = 0) {
    $current = $_SERVER['REQUEST_TIME'];
    $key = md5((string) ($key ?? bin2hex(random_bytes(8))));
    if (!is_file($file = PATH . D . 'boot' . D . 'log' . D . 'choke' . D . $key)) {
        if (!is_dir($folder = dirname($file))) {
            mkdir($folder, 0775, true);
        }
        touch($file, $current);
        return $for;
    }
    $past = filemtime($file);
    if ($for > $current - $past) {
        return $for - ($current - $past);
    }
    touch($file, $current);
    return false;
}

function content(string $path, ?string $value = null, $seal = null) {
    if (null !== $value) {
        if (is_dir($path) || (is_file($path) && !is_writable($path))) {
            return false;
        }
        if (!is_dir($folder = dirname($path))) {
            mkdir($folder, 0775, true);
        }
        if (is_int(file_put_contents($path, $value))) {
            $seal && seal($path, $seal);
            return true;
        }
        return null;
    }
    return is_file($path) && is_readable($path) ? file_get_contents($path) : null;
}

function cookie(...$lot) {
    if (0 === count($lot)) {
        $cookie = [];
        foreach ($_COOKIE as $k => $v) {
            if (0 === strpos($k, '+')) {
                $cookie[$k] = json_decode(base64_decode($v), true);
            } else {
                $cookie[$k] = $v;
            }
        }
        return $cookie;
    }
    $key = array_shift($lot);
    if (0 === count($lot)) {
        if (isset($_COOKIE[$k = '+' . substr(md5($key), 0, 16)])) {
            return json_decode(base64_decode($_COOKIE[$k]), true);
        }
        return $_COOKIE[$key] ?? null;
    }
    $value = array_shift($lot);
    $with = array_shift($lot) ?? '+1 day';
    if (!is_array($with)) {
        $with = ['expires' => $with];
    }
    $with = patch([
        'domain' => "",
        'expires' => '+1 day',
        'httponly' => true, // Safe by default
        'path' => '/',
        'samesite' => 'Strict', // Safe by default
        'secure' => !empty($_SERVER['HTTPS']) && 'off' !== $_SERVER['HTTPS'] || 443 === (int) $_SERVER['SERVER_PORT']
    ], $with);
    if (is_string($with['expires'])) {
        $with['expires'] = strtotime($with['expires']);
    }
    setcookie('+' . substr(md5($key), 0, 16), base64_encode(json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), $with);
}

function d(string $folder, ?callable $task = null) {
    spl_autoload_register(static function ($object) use ($folder, $task) {
        $f = c2f($object);
        if (is_file($file = $folder . D . $f . '.php')) {
            extract(lot(), EXTR_SKIP);
            require $file;
            if (is_callable($task)) {
                $task($object, $f, $file);
            }
        }
    });
}

function delete(string $path, $purge = true) {
    if (is_dir($path)) {
        $r = [];
        foreach (g($path, null, true) as $k => $v) {
            $r[$k] = (0 === $v ? rmdir($k) : unlink($k)) ? $v : null;
        }
        $r[$path] = rmdir($path) ? 0 : null;
        if ($purge && 0 === $r[$path]) {
            $folder = dirname($path);
            while ($folder && PATH !== $folder) {
                if ((new FilesystemIterator($folder, FilesystemIterator::SKIP_DOTS))->valid()) {
                    break;
                }
                if (!rmdir($folder)) {
                    break;
                }
                $folder = dirname($folder);
            }
        }
        return $r;
    }
    if (is_file($path) && unlink($path)) {
        return $path;
    }
    return null;
}

function drop(array $value, ?callable $valid = null, $that = null, $scope = 'static') {
    if (!$value) {
        return null;
    }
    $p = pin($valid ??= function ($v, $k) {
        return "" === $v || null === $v || [] === $v;
    }, $that, $scope);
    foreach ($value as $k => $v) {
        if (is_array($v)) {
            if ($v = drop($v, $valid, $that, $scope)) {
                $value[$k] = $v;
            } else {
                unset($value[$k]); // Drop!
            }
        } else {
            if ($p($v, $k)) {
                unset($value[$k]); // Drop!
            }
        }
    }
    return $value ?: null;
}

function e($value, array $lot = []) {
    if (is_string($value)) {
        if ("" === $value) {
            return $value;
        }
        if (is_numeric($value)) {
            if (strlen($value) > 1 && '0' === $value[0] && false === strpos($value, '.')) {
                return $value; // Preserve as-is!
            }
            return false !== strpos($value, '.') ? (float) $value : (int) $value;
        }
        if (array_key_exists($value, $lot = patch([
            'FALSE' => false,
            'NULL' => null,
            'TRUE' => true,
            'false' => false,
            'null' => null,
            'true' => true
        ], $lot))) {
            return $lot[$value];
        }
        return $value;
    }
    if (is_array($value)) {
        foreach ($value as &$v) {
            $v = e($v, $lot);
        }
        unset($v);
    }
    return $value;
}

// [E]scape HTML [at]tribute’s value
function eat(?string $value) {
    return "" !== ($s = htmlspecialchars($value ?? "", ENT_HTML5 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)) ? $s : null;
}

function exist($path, $type = null) {
    static $c = [];
    $test = match ($type) {
        0 => 'is_dir',
        1 => 'is_file',
        default => 0
    };
    foreach ((array) $path as $v) {
        if (!$v) {
            continue;
        }
        if (isset($c[$test][$v])) {
            if (false !== $c[$test][$v]) {
                return $c[$test][$v];
            }
            continue;
        }
        if ($r = path($v)) {
            if (!$test || $test($r)) {
                return ($c[$test][$v] = $r);
            }
            $c[$test][$v] = false;
            continue;
        }
        if (strcspn($v, '*?[]{}') === strlen($v)) {
            $c[$test][$v] = false;
            continue;
        }
        foreach (spew($v) as $vv) {
            foreach (glob($vv, GLOB_NOSORT) ?: [] as $r) {
                $r = path($r);
                if ($r && (!$test || $test($r))) {
                    return ($c[$test][$v] = $r);
                }
            }
        }
        $c[$test][$v] = false;
    }
    return false;
}

function f(?string $value, $f = true, string $keep = "") {
    static $lot = (array) lot('F');
    $s = strip_tags(html_entity_decode($value ?? "", ENT_HTML5 | ENT_QUOTES, 'UTF-8'));
    if (!$f || is_array($f)) {
        $s = $lot ? strtr($s, patch($lot, false === $f ? [] : (array) $f)) : $s;
    }
    $s = preg_replace('/[^\p{L}\p{M}\p{N}' . x($keep) . ']+/u', ' ', $s);
    return "" !== $s ? $s : null;
}

function f2c(?string $value, $f = false) {
    $value = implode("\\", map(explode(P, strtr($value ?? "", "\\/", P . P)), static function ($v) use ($f) {
        return p(strtr($v, ['.' => '__']), $f, '_');
    }));
    return "" !== $value ? $value : null;
}

function f2p(?string $value, $f = false) {
    $value = implode("\\", map(explode(P, strtr($value ?? "", "\\/", P . P)), static function ($v) use ($f) {
        return c(strtr($v, ['.' => '__']), $f, '_');
    }));
    return "" !== $value ? $value : null;
}

function fetch(string $from, $lot = null, $data = "") {
    $h = [];
    if (is_array($lot)) {
        foreach ($lot as $k => $v) {
            if (false === $v || null === $v) {
                continue;
            }
            $k = strtolower($k);
            if (is_array($v)) {
                foreach ($v as $kk => $vv) {
                    $h[$k . P . $kk] = $k . ': ' . s($vv);
                }
                continue;
            }
            $h[$k] = $k . ': ' . s($v);
        }
    } else if (is_string($lot)) {
        $h[$k = 'user-agent'] = $k . ': ' . $lot;
    }
    if (empty($h[$k = 'user-agent'])) {
        // <https://www.rfc-editor.org/rfc/rfc7231#section-5.5.3>
        $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
        $s = !empty($_SERVER['HTTPS']) && 'off' !== $_SERVER['HTTPS'] || 443 === $port ? 's' : "";
        $h[$k] = $k . ': Mecha/' . VERSION . ' (+http' . $s . '://' . ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? "") . ')';
    }
    // `fetch('POST http://127.0.0.1/asdf')`
    if (strpos($from = trim($from), '/') > ($n = strcspn($from, " \n\r\t"))) {
        $link = trim(substr($from, $n + 1));
        $type = strtoupper(substr($from, 0, $n));
    // `fetch('http://127.0.0.1/asdf')`
    } else {
        $link = $from;
        $type = 'GET';
    }
    if (function_exists($f = 'curl_init')) {
        $c = $f($link);
        if ('HEAD' === $type) {
            curl_setopt($c, CURLOPT_HEADER, true);
            curl_setopt($c, CURLOPT_NOBODY, true);
        } else if (false !== strpos(',PATCH,POST,PUT,', ',' . $type . ',')) {
            $data_with_blob = "";
            $has_blob = false;
            if (is_array($data)) {
                $task = function ($data, $prefix = "") use (&$has_blob, &$task) {
                    $r = [];
                    foreach ($data as $k => $v) {
                        $kk = $prefix ? $prefix . '[' . $k . ']' : $k;
                        if (is_array($v)) {
                            $r += $task($v, $kk);
                            continue;
                        }
                        if (is_string($v) && is_file($v = 0 === strpos($v, ".\\") ? PATH . strtr(substr($v, 1), "\\", D) : $v)) {
                            $has_blob = true;
                            $r[$kk] = new CURLFile($v, mime_content_type($v) ?: 'application/octet-stream', basename($v));
                            continue;
                        }
                        $r[$kk] = $v;
                    }
                    return $r;
                };
                $data_with_blob = $task($data);
            }
            if ('application/json' === ($h['content-type'] ?? 0)) {
                $data = json_encode($data);
            } else if (!$has_blob && is_array($data)) {
                $data = http_build_query($data);
            }
            curl_setopt($c, CURLOPT_POSTFIELDS, $has_blob ? $data_with_blob : $data);
        }
        $h[$k = 'x-requested-with'] = $h[$k] ?? ($k . ': PHP cURL');
        curl_setopt_array($c, [
            CURLOPT_CUSTOMREQUEST => $type,
            CURLOPT_FAILONERROR => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTPHEADER => array_values($h),
            CURLOPT_MAXREDIRS => 2,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT => 15
        ]);
        if (false !== ($r = curl_exec($c))) {
            if ('HEAD' === $type) {
                $h = explode("\n", n(trim($r)));
                $r = array_shift($h) . "\n";
                foreach ($h as $v) {
                    $r .= strtolower(strstr($v, ':', true)) . strstr($v, ':') . "\n";
                }
                $r = substr($r, 0, -1);
            }
        }
        if (defined('TEST') && 'curl' === TEST && false === $r) {
            throw new UnexpectedValueException(curl_error($c));
        }
        curl_close($c);
    } else {
        if ('HEAD' === $type) {
            $h = get_headers($link, true, stream_context_set_default(['http' => ['method' => $type]]));
            $h = array_change_key_case((array) $h, CASE_LOWER);
            // If `$link` is redirected and the new target is also redirected, we got the `Location` data as array.
            // We also got the HTTP code header in a number indexed value.
            //
            // <https://www.php.net/manual/en/function.get-headers.php#120075>
            //
            // [
            //     0 => 'HTTP/1.1 302 Moved Temporarily',
            //     'Location' => [
            //         0 => '/test.php?id=2',
            //         1 => '/test.php?id=3',
            //         2 => '/test.php?id=4'
            //     ],
            //     1 => 'HTTP/1.1 302 Moved Temporarily',
            //     2 => 'HTTP/1.1 302 Moved Temporarily',
            //     3 => 'HTTP/1.1 200 OK'
            // ]
            $r = [];
            if (isset($h[0]) && isset($h[1])) {
                foreach ($h as $k => $v) {
                    $k = is_int($k) ? $k : strtolower($k);
                    if (is_array($v)) {
                        foreach ($v as $kk => $vv) {
                            $r[$kk][] = $k . ': ' . $vv;
                        }
                        continue;
                    }
                    $r[0][] = (is_int($k) ? "\n" : $k . ': ') . $v;
                }
                foreach ($r as &$v) {
                    $v = implode("\n", $v);
                }
                unset($v);
            } else {
                foreach ($h as $k => $v) {
                    $r[] = (is_int($k) ? "\n" : strtolower($k) . ': ') . (is_array($v) ? last($v) : $v);
                }
            }
            $r = trim(implode("\n", $r));
        } else {
            $h[$k = 'x-requested-with'] = $h[$k] ?? ($k . ': PHP');
            $x = [];
            if (false !== strpos(',PATCH,POST,PUT,', ',' . $type . ',')) {
                if ('application/json' === ($h['content-type'] ?? 0)) {
                    $data = json_encode($data);
                } else if (is_array($data)) {
                    $data = http_build_query($data);
                }
                $h[$k = 'content-type'] = $h[$k] ?? ($k . ': application/x-www-form-urlencoded');
                $x['http']['content'] = $data;
            }
            $x['http']['header'] = implode("\r\n", array_values($h));
            $x['http']['ignore_errors'] = true;
            $x['http']['method'] = $type;
            $x['ssl']['verify_peer'] = false;
            $x['ssl']['verify_peer_name'] = false;
            $r = file_get_contents($link, false, stream_context_create($x));
        }
    }
    return false !== $r ? $r : null;
}

function find(array $value, callable $valid, $that = null, $scope = 'static') {
    if (!$value) {
        return null;
    }
    $p = pin($valid, $that, $scope);
    foreach ($value as $k => $v) {
        if ($p($v, $k)) {
            return $v;
        }
    }
    return null;
}

function first(array $value) {
    if (!$value) {
        return null;
    }
    return $value[array_key_first($value)] ?? null;
}

function g(string $folder, $x = null, $deep = 0, $keys = true) {
    if (is_dir($folder)) {
        $i = 0;
        $it = new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_PATHNAME);
        $it = new RecursiveIteratorIterator($it, 0 === $x || null === $x ? RecursiveIteratorIterator::CHILD_FIRST : RecursiveIteratorIterator::LEAVES_ONLY);
        $it->setMaxDepth(true === $deep ? -1 : (int) $deep);
        $x = is_string($x) ? ',' . strtolower($x) . ',' : $x;
        foreach ($it as $path) {
            $f = !($d = is_dir($path));
            if (0 === $x && !$d) {
                continue;
            }
            if (1 === $x && !$f) {
                continue;
            }
            if (is_string($x)) {
                if ($d) {
                    continue;
                }
                if (false === strpos($x, ',' . strtolower(pathinfo($path, PATHINFO_EXTENSION)) . ',')) {
                    continue;
                }
            }
            yield ($keys ? $path : ++$i) => ($keys ? ($d ? 0 : 1) : $path);
        }
    } else {
        yield from [];
    }
}

function get(array $from, string $key, string $join = '.') {
    if (!$from) {
        return null;
    }
    $keys = explode($join, strtr($key, ["\\" . $join => P]));
    foreach ($keys as $key) {
        $key = strtr($key, [P => $join]);
        if (!is_array($from) || !array_key_exists($key, $from)) {
            return null;
        }
        $from =& $from[$key];
    }
    return $from;
}

function h(?string $value, string $join = '-', $f = false, string $keep = "") {
    $s = strtr(preg_replace_callback('/\p{Lu}/u', static function ($m) use ($join) {
        return $join . l($m[0]);
    }, f($value, $f, $keep) ?? ""), [
        ' ' => $join,
        ' ' . $join => $join,
        $join . $join => $join
    ]);
    return "" !== $s ? $s : null;
}

function has(array $from, string $key, string $join = '.') {
    if (!$from) {
        return false;
    }
    $keys = explode($join, strtr($key, ["\\" . $join => P]));
    foreach ($keys as $key) {
        $key = strtr($key, [P => $join]);
        if (!is_array($from) || !array_key_exists($key, $from)) {
            return false;
        }
        $from =& $from[$key];
    }
    return true;
}

function hit(callable $task, array $lot = [], $that = null, $scope = 'static') {
    return pin($task, $that, $scope)(...$lot);
}

function hook(...$lot) {
    return count($lot) < 2 ? Hook::get(...$lot) : (is_array($lot[1] ?? 0) ? Hook::hit(...$lot) : Hook::set(...$lot));
}

function i(?string $value, $lot = [], ?string $or = null) {
    if (null === $value) {
        return;
    }
    $lot = (array) $lot;
    if ($lot) {
        // Also translate the argument(s)
        foreach ($lot as &$v) {
            $v = i($v);
        }
    }
    $value = $raw = lot('I')[$value] ?? $or ?? $value;
    try {
        $value = $lot ? vsprintf($value, $lot) : $value;
        // Also translate the result after the argument(s) are applied
        if ($value !== $raw) { // This prevents recursive function call(s)
            $value = i($value, [], $or);
        }
    } catch (Throwable $e) {}
    return "" !== $value ? $value : null;
}

function ip() {
    if ($for = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? "") {
        $ip = trim(strstr($for, ',', true) ?: $for);
    } else {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;
}

function is(array $value, $valid = null, $keys = false, $that = null, $scope = 'static') {
    if (!$value) {
        return $value;
    }
    if (!is_callable($valid) && null !== $valid) {
        $valid = function ($v) use ($valid) {
            return $v === $valid;
        };
    }
    $p = pin($valid, $that, $scope);
    $r = [];
    foreach ($value as $k => $v) {
        if (!$p($v, $k)) {
            continue;
        }
        if ($keys) {
            $r[$k] = $v;
            continue;
        }
        $r[] = $v;
    }
    return $r;
}

function j(array $a, array $b) {
    $r = [];
    foreach ($a as $k => $v) {
        if (is_array($v)) {
            if (!array_key_exists($k, $b) || !is_array($b[$k])) {
                $r[$k] = $v;
            } else {
                if ($vv = j($v, $b[$k])) {
                    $r[$k] = $vv;
                }
            }
        } else if (!array_key_exists($k, $b) || $v !== $b[$k]) {
            $r[$k] = $v;
        }
    }
    return $r;
}

function k(string $folder, $x = null, $deep = 0, $keys = true, $query = [], $content = false) {
    static $bin = "\0\x01\x02\x03\x04\x05\x06\x07\x08\x0b\x0c\x0e\x0f";
    $strict = ($s = implode(' ', $query = (array) $query)) !== strtolower($s);
    foreach (g($folder, $x, $deep, $keys) as $k => $v) {
        $path = $keys ? $k : $v;
        // Find by query in file name…
        foreach ($query as $q) {
            if ("" !== $q && false !== ($strict ? strpos($path, $q) : stripos($path, $q))) {
                yield $k => $v;
                continue 2;
            }
        }
        // Find by query in file content…
        if ($content && is_file($path)) {
            foreach (stream($path, 4096) as $s) {
                if (false !== strpbrk($s, $bin)) {
                    continue 2; // Maybe binary, skip!
                }
                foreach ($query as $q) {
                    if ("" !== $q && false !== ($strict ? strpos($s, $q) : stripos($s, $q))) {
                        yield $k => $v;
                        continue 3;
                    }
                }
            }
        }
    }
}

function kick(?string $to = null, ?int $status = null) {
    $to = Hook::hit('kick', [$to, $status]);
    header('location: ' . ("" === $to ? '/' : ($to ?? '/')), true, $status ?? 301);
    exit;
}

function l(?string $value) {
    return "" !== ($s = function_exists($f = 'mb_strtolower') ? $f($value ?? "") : strtolower($value ?? "")) ? $s : null;
}

function last(array $value) {
    if (!$value) {
        return null;
    }
    return $value[array_key_last($value)] ?? null;
}

function let(array &$from, string $key, string $join = '.') {
    if (!$from) {
        return false;
    }
    $keys = explode($join, strtr($key, ["\\" . $join => P]));
    $k = strtr(array_pop($keys), [P => $join]);
    while ($keys) {
        $key = strtr(array_shift($keys), [P => $join]);
        if (is_array($from) && array_key_exists($key, $from)) {
            $from =& $from[$key];
        }
    }
    if (is_array($from) && array_key_exists($k, $from)) {
        unset($from[$k]);
        return true;
    }
    return false;
}

function like(string $path, string $pattern) {
    if (D !== (($pat = strtr($pattern, '/', D))[0] ?? 0)) {
        if (like($path, D . '**' . D . $pat)) {
            return true;
        }
    }
    $pat = trim($pat, D);
    $path = trim(strtr($path, '/', D), D);
    if ($pat === $path || "" !== $path && ('*' === $pat || false === strpos($path, D) || '**' === $pat)) {
        return true;
    }
    // Add `{…}` support to `fnmatch()`
    if (false !== strpos($pat, '{')) {
        foreach (spew($pat) as $p) {
            if (like($path, $p)) {
                return true;
            }
        }
        return false;
    }
    if (false === strpos($pat, '**')) {
        return fnmatch($pat, $path, FNM_PATHNAME);
    }
    // Add `**` support to `fnmatch()`
    $a = explode(D, $pat);
    $b = explode(D, $path);
    $c = [];
    $d = static function ($i, $j) use ($a, $b, &$c, &$d) {
        if (isset($c[$key = $i . D . $j])) {
            return $c[$key];
        }
        if (!isset($a[$i])) {
            return ($c[$key] = !isset($b[$j]));
        }
        if ('**' === $a[$i]) {
            for ($k = $j + 1; isset($b[$k - 1]); ++$k) {
                if ($d($i + 1, $k)) {
                    return ($c[$key] = true);
                }
            }
            return ($c[$key] = false);
        }
        return ($c[$key] = isset($b[$j]) && fnmatch($a[$i], $b[$j]) && $d($i + 1, $j + 1));
    };
    return $d(0, 0);
}

function long(string $value) {
    $base = ($link = lot('link'))->base;
    // `long("")`
    if ("" === $value) {
        return $link->current;
    }
    // `long('/')`
    if ('/' === $value) {
        return $base;
    }
    // `long('//127.0.0.1')`
    if (0 === strpos($value, '//')) {
        return $link->scheme . $value;
    }
    if (
        0 === strpos($value, 'blob:') ||
        0 === strpos($value, 'data:') ||
        0 === strpos($value, 'javascript:') ||
        0 === strpos($value, 'mailto:') ||
        false !== strpos($value, '://')
    ) {
        return $value;
    }
    // `long('./foo/bar')`
    if ($value === '.' || 0 === strpos($value, './')) {
        $value = substr($value, 1);
    }
    // `long('/foo/bar')`
    if (0 === strpos($value, '/')) {
        return $base . (strspn($value = substr($value, 1), '?&#') ? "" : '/') . $value;
    }
    $path = substr($v = $link->current, 0, strcspn($v, '?&#'));
    // `long('foo/bar')`
    if ($value && strcspn($value, '.?&#') && $path !== $base) {
        $path = dirname($path);
    }
    // `long('../foo/bar')`
    while (0 === strpos($value, '../') && $path !== $base) {
        $path = dirname($path);
        $value = substr($value, 3);
    }
    return strtr(rtrim($path . '/' . ltrim($value, '/'), '/'), [
        '/#' => '#',
        '/&' => '?',
        '/?' => '?'
    ]);
}

function &lot(...$lot) {
    static $test;
    $test ??= function (string $name) {
        if ("" === $name) {
            return false;
        }
        // <https://www.php.net/manual/en/language.variables.php>
        static $a, $b;
        if (!isset($a)) {
            $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz_' . implode("", range("\x80", "\xff"));
            $b = $a . '0123456789';
        }
        if (1 !== strspn($name[0], $a)) {
            return false;
        }
        return strlen($name) - 1 === strspn($name, $b, 1);
    };
    if (0 === ($limit = count($lot)) || 1 === $limit && is_array($lot[0])) {
        $r = [];
        foreach (patch($GLOBALS, $lot[0] ?? [], false) as $k => $v) {
            if ($test($k)) {
                $r[$k] = $v;
            }
        }
        return $r;
    }
    if (1 === $limit && $test($lot[0])) {
        if (!array_key_exists($lot[0], $GLOBALS)) {
            $GLOBALS[$lot[0]] = null;
        }
        return $GLOBALS[$lot[0]];
    }
    $r =& $lot[1];
    if ($test($lot[0])) {
        $GLOBALS[$lot[0]] = $r;
    }
    return $r;
}

function m($value, array $a, array $b) {
    // <https://stackoverflow.com/a/14224813/1163000>
    return ($value - $a[0]) * ($b[1] - $b[0]) / ($a[1] - $a[0]) + $b[0];
}

function map(array $value, callable $at, $that = null, $scope = 'static') {
    if (!$value) {
        return $value;
    }
    $p = pin($at, $that, $scope);
    foreach ($value as $k => $v) {
        $value[$k] = $p($v, $k);
    }
    return $value;
}

function move(string $path, string $to, ?string $as = null) {
    $r = [];
    if (!is_dir($path) && !is_file($path)) {
        return [null, null];
    }
    $path = path($path);
    // Move a file to a folder
    if (is_file($r[0] = $path)) {
        if (is_file($file = $to . D . ($as ?? basename($path)))) {
            // Return `false` if file exists
            $r[1] = false;
        } else {
            if (!is_dir($folder = dirname($file))) {
                mkdir($folder, 0775, true);
            }
            // Return `$file` on success, `null` on error
            $r[1] = rename($path, $file) ? path($file) : null;
        }
        return $r;
    }
    // Move a folder with its contents to a folder
    $r = [$path, null];
    if (!is_dir($to)) {
        return $r;
    }
    $r[1] = [];
    if (!is_dir($to .= D . ($as ?? basename($path)))) {
        mkdir($to, 0775, true);
    }
    if ($path === ($to = path($to))) {
        return $r; // Nothing to move
    }
    foreach (g($path, 1, true) as $k => $v) {
        $file = $to . D . substr($k, strlen($path) + 1);
        if (!is_dir($folder = dirname($file))) {
            $r[1][$folder] = mkdir($folder, 0775, true) ? 0 : null;
        }
        $r[1][$file] = rename($k, $file) ? 1 : null;
    }
    // Delete empty folder
    foreach (g($path, 0, true) as $k => $v) {
        if (0 === q(g($k))) {
            rmdir($k);
        }
    }
    // Delete folder
    if (0 === q(g($path))) {
        rmdir($path);
    }
    return $r;
}

function n(?string $value, $tab = '    ', string $c = ' ') {
    if ("" === ($s = $value ?? "")) {
        return $s;
    }
    $s = strtr($s ?? "", ["\xef\xbb\xbf" => "", "\r\n" => "\n", "\r" => "\n"]);
    if (is_int($tab) && $tab > 0) {
        $s = explode("\n", $s);
        foreach ($s as &$ss) {
            while (false !== ($pad = strstr($ss, "\t", true))) {
                $ss = $pad . str_repeat($c, $tab - ($n = strlen($pad)) % $tab) . substr($ss, $n + 1);
            }
        }
        unset($ss);
        $s = implode("\n", $s);
    } else if (is_string($tab)) {
        $s = strtr($s, ["\t" => $tab]);
    }
    return "" !== $s ? $s : null;
}

function not(array $value, $valid = null, $keys = false, $that = null, $scope = 'static') {
    if (!$value) {
        return $value;
    }
    if (!is_callable($valid) && null !== $valid) {
        $valid = function ($v) use ($valid) {
            return $v === $valid;
        };
    }
    $p = pin($valid, $that, $scope);
    $r = [];
    foreach ($value as $k => $v) {
        if ($p($v, $k)) {
            continue;
        }
        if ($keys) {
            $r[$k] = $v;
            continue;
        }
        $r[] = $v;
    }
    return $r;
}

function o($value, $safe = true) {
    if (is_array($value)) {
        $value = $safe && array_is_list($value) ? $value : (object) $value;
        foreach ($value as &$v) {
            $v = o($v, $safe);
        }
        unset($v);
    }
    return $value;
}

function p(?string $value, $f = false, string $keep = "") {
    $s = strtr(preg_replace_callback('/(^|[^\p{L}\p{M}\p{N}])([\p{L}\p{M}\p{N}])/u', static function ($m) use ($keep) {
        return $m[1] . u($m[2]);
    }, f($value, $f, $keep) ?? ""), [' ' => ""]);
    return "" !== $s ? $s : null;
}

function p2f(?string $value, $f = false) {
    $value = implode(D, map(explode(P, strtr($value ?? "", "\\/", P . P)), static function ($v) use ($f) {
        return strtr(h($v, '-', $f, '_') ?? "", ['__' => '.']);
    }));
    return "" !== $value ? $value : null;
}

function pair(string $value) {
    $i = strspn($value, $c = " \n\r\t");
    $limit = strlen($value);
    $r = [];
    if ($i >= $limit) {
        return $r;
    }
    while ($i < $limit) {
        if (0 === ($n = strcspn($value, $c . '=', $i))) {
            break;
        }
        $k = substr($value, $i, $n);
        $i += $n;
        $i += strspn($value, $c, $i);
        if ($i >= $limit || '=' !== $value[$i]) {
            $r[$k] = true;
            continue;
        }
        ++$i;
        if ($i >= $limit || false !== strpos($c, $value[$i])) {
            $r[$k] = "";
            $i += strspn($value, $c, $i);
            continue;
        }
        if ($i < $limit) {
            $q = $value[$i];
            if ("'" === $q || '"' === $q) {
                ++$i;
                // Attribute value is left open for some reason until the end of the stream
                if (false === ($n = strpos($value, $q, $i))) {
                    $r[$k] = substr($value, $i);
                    return $r;
                }
                $r[$k] = substr($value, $i, $n - $i);
                $i = $n + 1;
                $i += strspn($value, $c, $i);
                continue;
            }
        }
        if ($n = strcspn($value, $c, $i)) {
            $r[$k] = substr($value, $i, $n);
            $i += $n;
        } else {
            $r[$k] = "";
        }
        $i += strspn($value, $c, $i);
    }
    return $r;
}

function patch(array $value, ...$values) {
    $deep = true;
    if (count($values) > 1) {
        $last = last($values);
        if (false === $last || true === $last || is_int($last) && $last >= 0) {
            $deep = array_pop($values);
        }
    }
    foreach ($values as $v) {
        if (0 === $deep || false === $deep) {
            $value = array_replace($value, $v);
        } else if (true === $deep) {
            $value = array_replace_recursive($value, $v);
        } else {
            $patch = static function ($a, $b, $d) use (&$patch) {
                foreach ($b as $k => $v) {
                    $a[$k] = $d > 0 && is_array($v) && is_array($a[$k] ?? 0) ? $patch($a[$k], $v, $d - 1) : $v;
                }
                return $a;
            };
            $value = $patch($value, $v, $deep);
        }
    }
    return $value;
}

function path(?string $value) {
    if (0 === strpos($value = strtr($value ?? "", '/', D), D) && 0 !== strpos($value, PATH . D)) {
        $value = PATH . $value;
    }
    return stream_resolve_include_path(rtrim($value, D)) ?: null;
}

function pattern(string $glob) {
    $b = $i = 0;
    $limit = strlen($glob);
    $s = "";
    while ($i < $limit) {
        $s .= preg_quote(substr($glob, $i, $eat = strcspn($glob, "\\*,?[{}", $i)), '#');
        $i += $eat;
        if ($i >= $limit) {
            break;
        }
        if ("\\" === ($c = $glob[$i++])) {
            $s .= $i < $limit ? preg_quote($glob[$i++], '#') : "\\\\";
            continue;
        }
        if ('*' === $c) {
            if ('*' === ($glob[$i] ?? 0)) {
                $s .= '(.*?)';
                ++$i;
                continue;
            }
            $s .= '([^/]*)';
            continue;
        }
        if (',' === $c) {
            $s .= $b ? '|' : $c;
            continue;
        }
        if ('?' === $c) {
            $s .= '([^/])';
            continue;
        }
        if ('[' === $c) {
            if (false === ($eat = strpos($glob, ']', $i))) {
                $s .= preg_quote(substr($glob, $i - 1), '#');
                break;
            }
            $o = substr($glob, $i, $eat - $i);
            if ('!' === ($o[0] ?? 0)) {
                $o[0] = '^';
            }
            $s .= '([' . $o . '])';
            $i = $eat + 1;
            continue;
        }
        if ('{' === $c) {
            $s .= '((?>';
            ++$b;
            continue;
        }
        if ('}' === $c) {
            $s .= '))';
            --$b;
            continue;
        }
    }
    return '#^' . strtr($s, ['])([' => '][']) . '$#s';
}

function pin(callable $task, $that = null, $scope = 'static') {
    $task = $task instanceof Closure ? $task : Closure::fromCallable($task);
    if (is_string($that)) {
        $scope = $that;
        $that = null;
    }
    return $that ? $task->bindTo($that, $scope) : $task;
}

function pluck(array $from, string $key, $value = null, $that = null, $scope = 'static') {
    if (!$from) {
        return [];
    }
    $dot = false !== strpos(strtr($key, ["\\." => P]), '.');
    return map($from, function ($v, $k) use ($dot, $key, $value) {
        if ($dot && is_array($v)) {
            return get($v, $key) ?? $value;
        }
        return $v[$key] ?? $value;
    }, $that, $scope);
}

function pop(array &$value, $keys = false) {
    if ($keys) {
        if (!$value) {
            return null;
        }
        $r = $value[$key = array_key_last($value)];
        unset($value[$key]);
        return $r;
    }
    return array_pop($value);
}

function q($value) {
    if (true === $value) {
        return 1;
    }
    if (false === $value || null === $value) {
        return 0;
    }
    if (is_countable($value)) {
        return count($value);
    }
    if (is_float($value) || is_int($value)) {
        return $value;
    }
    if (is_object($value)) {
        if ($value instanceof EmptyIterator) {
            return 0;
        }
        if ($value instanceof Traversable) {
            if ($r = !($value instanceof Generator) && method_exists($value, 'rewind')) {
                $value->rewind();
            }
            $v = iterator_count($value);
            $r && $value->rewind();
            return $v;
        }
        if ($value instanceof stdClass) {
            return count(get_object_vars($value));
        }
        return 1;
    }
    if (is_string($value)) {
        return function_exists($f = 'mb_strlen') ? $f($value) : strlen($value);
    }
    return empty($value) ? 0 : 1;
}

function r(?string $value, $from, $to = null, $strict = true) {
    if ("" === ($value ?? "")) {
        return null;
    }
    // `r('…', '…', '…')`
    if (is_string($from) && is_string($to)) {
        return "" !== ($value = strtr($value, [$from => $to])) ? $value : null;
    }
    // `r('…', ['…' => '…'])`
    if (null === $to) {
        return "" !== ($value = strtr($value, $from)) ? $value : null;
    }
    // `r('…', ['…', '…'], function ($c) { … })`
    if (is_callable($to)) {
        usort($from, function ($a, $b) {
            return strlen($b) <=> strlen($a);
        });
        $i = 0;
        $limit = strlen($value);
        $r = "";
        while ($i < $limit) {
            $done = false;
            foreach ($from as $v) {
                $w = substr($value, $i, $n = strlen($v));
                if ($n && ($strict ? $v === $w : 0 === strcasecmp($v, $w))) {
                    $done = true;
                    $i += $n;
                    $r .= $to($w);
                    break;
                }
            }
            if (!$done) {
                $r .= $value[$i++];
            }
        }
        return "" !== $r ? $r : null;
    }
    // `r('…', ['…', '…'], '…')`
    if (is_string($to)) {
        $to = array_fill(0, count($from), $to);
    }
    // `r('…', ['…', '…'], ['…', '…'])`
    return "" !== ($value = strtr($value, array_combine($from, patch($from, $to)))) ? $value : null;
}

function reply($key = true) {
    if (null === ($h = lot('H')[1])) {
        if (function_exists($f = 'apache_response_headers')) {
            $h = e(array_change_key_case((array) $f(), CASE_LOWER));
        }
        foreach (headers_list() as $v) {
            [$k, $v] = patch([null, null], explode(':', $v, 2));
            if (is_string($v)) {
                $v = e(trim($v));
                if (isset($c[$k = strtolower($k)]) && $v !== $h[$k]) {
                    $h[$k] = (array) $h[$k];
                    $h[$k][] = $v;
                    continue;
                }
                $h[$k] = $v;
            }
        }
        lot('H')[1] = $h;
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

function s($value, array $lot = []) {
    if (is_array($value)) {
        foreach ($value as &$v) {
            $v = s($v, $lot);
        }
        unset($v);
        return $value;
    }
    if (true === $value) {
        return $lot['true'] ?? 'true';
    }
    if (false === $value) {
        return $lot['false'] ?? 'false';
    }
    if (null === $value) {
        return $lot['null'] ?? 'null';
    }
    if (is_string($value)) {
        return $lot[$value] ?? $value;
    }
    if (is_object($value) && !method_exists($value, '__toString')) {
        return json_encode($value);
    }
    return (string) $value;
}

function save(string $path, string $value, $seal = null) {
    if (is_dir($path)) {
        // Error
        return null;
    }
    if (is_file($path)) {
        // Skip
        return false;
    }
    if (!is_dir($folder = dirname($path))) {
        mkdir($folder, 0775, true);
    }
    if (is_int(file_put_contents($path, $value))) {
        $seal && seal($path, $seal);
        // Success
        return path($path);
    }
    // Error
    return null;
}

function seal(string $path, $seal = null) {
    if (!is_dir($path) && !is_file($path)) {
        // Skip
        return false;
    }
    $seal = is_string($seal) ? octdec($seal) : ($seal ?? 0600);
    // Success?
    return chmod($path, $seal) ? $seal : null;
}

function set(array &$to, string $key, $value = null, string $join = '.') {
    $keys = explode($join, strtr($key, ["\\" . $join => P]));
    $k = strtr(array_pop($keys), [P => $join]);
    while ($keys) {
        $key = strtr(array_shift($keys), [P => $join]);
        if (!array_key_exists($key, $to)) {
            $to[$key] = [];
        }
        $to =& $to[$key];
    }
    return ($to[$k] = $value);
}

function shake(array $value, $keys = false) {
    // <http://php.net/manual/en/function.shuffle.php#94697>
    if ($keys) {
        $keys = array_keys($value);
        $values = [];
        shuffle($keys);
        foreach ($keys as $key) {
            $values[$key] = $value[$key];
        }
        $value = $values;
        unset($keys, $values);
    } else {
        shuffle($value);
    }
    return $value;
}

function shift(array &$value, $keys = false) {
    if ($keys) {
        if (!$value) {
            return null;
        }
        $r = $value[$key = array_key_first($value)];
        unset($value[$key]);
        return $r;
    }
    return array_shift($value);
}

function short(string $value) {
    $base = ($link = lot('link'))->base;
    if (0 === strpos($value, '//')) {
        $value = $link->scheme . substr($value, 2);
    }
    // Ignore external link(s)
    if (0 !== strpos($value . '/', $base . '/')) {
        return $value;
    }
    return "" === ($value = substr($value, strlen($base))) ? '/' : (0 === strpos($value, '&') ? '?' . substr($value, 1) : $value);
}

function size(float $size, ?string $unit = null, int $fix = 2, int $base = 1000) {
    $x = match ($base) {
        1000 => ['B', 'KB', 'MB', 'GB', 'TB'],
        1024 => ['B', 'KiB', 'MiB', 'GiB', 'TiB'],
        default => []
    };
    $u = $unit ? array_search($unit, $x) : ($size > 0 ? floor(log($size, $base)) : 0);
    $v = round($size / pow($base, $u), $fix);
    return $v < 0 ? null : trim($v . ' ' . ($x[$u] ?? ""));
}

function state(...$lot) {
    if (count($lot) < 2) {
        $lot[] = true; // Force to array
        return State::get(...$lot);
    }
    return State::set(...$lot);
}

function status(...$lot) {
    if (0 === count($lot)) {
        return [http_response_code(), ask(), reply()];
    }
    $code = array_shift($lot);
    $headers = (array) array_shift($lot);
    // `status(['content-type' => 'text/plain'])`
    if (is_array($code)) {
        $headers = $code;
        $code = null;
    }
    // `status(200, ['content-type' => 'text/plain'])`
    if (is_int($code)) {
        http_response_code($code);
    }
    lot('H')[1] = null; // Clear cache
    foreach ($headers as $k => $v) {
        if (false === $v || null === $v) {
            header_remove($k);
            continue;
        }
        if (is_array($v)) {
            foreach ($v as $vv) {
                header($k . ': ' . s($vv), false);
            }
            continue;
        }
        header($k . ': ' . s($v), true);
    }
}

function spew(string $path) {
    $i = 0;
    $limit = strlen($path);
    while ($i < $limit) {
        $i += strcspn($path, "\\{", $i);
        if ($i >= $limit) {
            break;
        }
        if ("\\" === $path[$i]) {
            $i += 2;
            continue;
        }
        $deep = $eat = 0;
        $r = [];
        $start = ($j = $i) + 1;
        while ($j < $limit) {
            $j += strcspn($path, "\\{},", $j);
            if ($j >= $limit) {
                break;
            }
            if ("\\" === $path[$j]) {
                $j += 2;
                continue;
            }
            if ('{' === ($c = $path[$j])) {
                ++$deep;
            } else if ('}' === $c) {
                if (0 === --$deep) {
                    $r[] = substr($path, $start, ($eat = $j) - $start);
                    break;
                }
            } else if (1 === $deep) {
                $r[] = substr($path, $start, $j - $start);
                $start = $j + 1;
            }
            ++$j;
        }
        if (0 === $eat || $i + 1 === $eat) {
            ++$i;
            continue;
        }
        $end = substr($path, $eat + 1);
        $start = substr($path, 0, $i);
        foreach ($r as $part) {
            yield from spew($start . $part . $end);
        }
        return;
    }
    yield $path;
}

function step(string $value, string $join = '.', int $direction = 1) {
    $value = strtr($value, ["\\" . $join => P]);
    if (false !== strpos($value, $join)) {
        $values = explode($join, $value);
        $v = -1 === $direction ? array_pop($values) : array_shift($values);
        $k = strtr(implode($join, $values), [P => $join]);
        $c = [$k => strtr($v, [P => $join])];
        if (-1 === $direction) {
            while (null !== ($value = array_pop($values))) {
                $v = strtr($value . $join . $v, [P => $join]);
                $k = strtr(implode($join, $values), [P => $join]);
                $c += [$k => $v];
            }
        } else {
            while (null !== ($value = array_shift($values))) {
                $v .= strtr($join . $value, [P => $join]);
                $k = strtr(implode($join, $values), [P => $join]);
                $c = [$k => $v] + $c;
            }
        }
        return $c;
    }
    return ["" => $value];
}

function store(string $path, array $blob, ?string $as = null) {
    if (!empty($blob['status'])) {
        // Error
        return $blob['status'];
    }
    if ("" !== trim($route = $blob['route'] ?? "", '/')) {
        $path .= D . dirname($route);
    }
    if (is_file($file = $path . D . ($as ?? $blob['name']))) {
        // Skip
        return false;
    }
    if (!is_dir($path)) {
        mkdir($path, 0775, true);
    }
    // Success?
    return move_uploaded_file($blob['path'], $file) ? path($file) : null;
}

function stream(string $path, ?int $limit = 1024) {
    if (is_file($path) && $h = fopen($path, 'r')) {
        $limit = is_int($limit) ? $limit + 1 : $limit;
        while (false !== ($v = fgets($h, $limit))) {
            yield strtr($v, ["\r\n" => "\n", "\r" => "\n"]);
        }
        fclose($h);
    }
    yield from [];
}

function t(?string $value, string $open = '"', ?string $close = null) {
    if ("" === ($s = $value ?? "")) {
        return $s;
    }
    if ("" !== $open && 0 === strpos($s, $open)) {
        $s = substr($s, strlen($open));
    }
    $close ??= $open;
    if ("" !== $close && $close === substr($s, $end = -strlen($close))) {
        $s = substr($s, 0, $end);
    }
    return "" !== $s ? $s : null;
}

function token($key = 0, $for = '+1 minute') {
    $past = $_SESSION['token'][$key] ?? [0, ""];
    if ($past[0] > time()) {
        return $past[1];
    }
    $t = is_string($for) ? strtotime($for) : time() + $for;
    $_SESSION['token'][$key] = $v = [$t, bin2hex(random_bytes(16) . $key)];
    return $v[1];
}

function type(?string $type = null) {
    if (null === $type) {
        if (is_string($type = ask('content-type') ?? reply('content-type'))) {
            return trim(strstr($type . ';', ';', true));
        }
        return null;
    }
    $type = trim(strstr($type . ';', ';', true));
    status(['content-type' => $type . '; charset=utf-8']);
}

function u(?string $value) {
    return "" !== ($s = function_exists($f = 'mb_strtoupper') ? $f($value ?? "") : strtoupper($value ?? "")) ? $s : null;
}

function v(?string $value, string $c = "'", string $d = "-+*/=:()[]{}<>^$.?!|\\") {
    if ("" === ($s = $value ?? "") || false === strpos($s, "\\")) {
        return $s;
    }
    $r = [];
    foreach (str_split($c . $d, 1) as $v) {
        $r["\\" . $v] = $v;
    }
    return "" !== ($s = strtr($s, $r)) ? $s : null;
}

function w(?string $value, $keep = [], $break = false) {
    // Assume HTML input
    if (($s = n($value, 0) ?? "") && ($keep || strcspn($s, " &<\f\n\r\t\v") !== strlen($s))) {
        $keep = is_string($keep) ? explode(',', $keep) : (array) $keep;
        $s = strip_tags(html_entity_decode($s, ENT_HTML5 | ENT_QUOTES, 'UTF-8'), $keep);
        $s = trim(preg_replace('/' . ($break ? '[ \f\t\v]+' : '\s+') . '/', ' ', $s));
        return "" !== $s ? $s : null;
    }
    // Assume path input
    $s = trim(rawurldecode(preg_replace('/[-]+/', ' ', trim($s, '#-.@_~'))));
    return "" !== $s ? $s : null;
}

function x(?string $value, string $c = "'", string $d = "-+*/=:()[]{}<>^$.?!|\\") {
    return "" !== ($s = addcslashes($value ?? "", $c . $d)) ? $s : null;
}

function y(iterable $value, $deep = 0) {
    if (!$value instanceof Traversable) {
        return (array) $value;
    }
    $value = iterator_to_array($value, true);
    if (!$deep) {
        return $value;
    }
    $deep = true === $deep ? PHP_INT_MAX : $deep;
    foreach ($value as &$v) {
        $v = is_iterable($v) || $v instanceof stdClass ? y($v, $deep - 1) : $v;
    }
    unset($v);
    return $value;
}

function z($value, $short = true) {
    if (is_array($value)) {
        $r = [];
        if (array_is_list($value)) {
            foreach ($value as $k => $v) {
                $r[] = z($v, $short);
            }
        } else {
            foreach ($value as $k => $v) {
                $r[] = z($k, $short) . '=>' . z($v, $short);
            }
        }
        return ($short ? '[' : 'array(') . implode(',', $r) . ($short ? ']' : ')');
    }
    if (is_object($value)) {
        if ($value instanceof stdClass) {
            return '(object)' . z((array) $value, $short);
        }
        if (method_exists($value, '__set_state')) {
            $content = $stack = "";
            foreach (array_slice(token_get_all('<?php ' . var_export($value, true)), 1) as $v) {
                if (is_array($v)) {
                    if (T_CONSTANT_ENCAPSED_STRING === $v[0]) {
                        $content .= z(substr($v[1], 1, -1), $short);
                        continue;
                    }
                    if (T_NAME_FULLY_QUALIFIED === $v[0]) {
                        $content .= trim($v[1], "\\");
                        continue;
                    }
                    if (T_WHITESPACE === $v[0]) {
                        continue;
                    }
                    $content .= "''" === ($v = $v[1]) ? '""' : ('NULL' === $v ? 'null' : $v);
                    continue;
                }
                if ('(' === $v) {
                    if ($short && 'array' === substr($content, -5)) {
                        $content = substr($content, 0, -5) . '[';
                        $stack .= '[';
                        continue;
                    }
                    $content .= $v;
                    $stack .= '(';
                    continue;
                }
                if (')' === $v) {
                    $content = trim($content, ',');
                    if ($short && '[' === substr($stack, -1)) {
                        $content .= ']';
                        $stack = substr($stack, 0, -1);
                        continue;
                    }
                    $content .= $v;
                    $stack = substr($stack, 0, -1);
                    continue;
                }
                $content .= $v;
            }
            return $content;
        }
        return 'new ' . get_class($value); // Broken :(
    }
    $value = var_export($value, true);
    if ("''" === $value) {
        return '""';
    }
    if ('NULL' === $value) {
        return 'null';
    }
    $test = substr($value, 1);
    if (0 === strpos($test, $t = LOT . D)) {
        $value = "LOT.D.'" . strtr(substr($test, strlen($t)), [D => "'.D.'"]);
    } else if (0 === strpos($test, $t = PATH . D)) {
        $value = "PATH.D.'" . strtr(substr($test, strlen($t)), [D => "'.D.'"]);
    }
    return $value;
}

function zone(?string $zone = null) {
    if (!isset($zone)) {
        return 'UTC' !== ($zone = date_default_timezone_get()) ? $zone : null;
    }
    return date_default_timezone_set($zone);
}

lot('F', [
    '°' => 'deg',
    '¹' => '1', '²' => '2', '³' => '3',
    'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
    'Æ' => 'AE',
    'Ç' => 'C',
    'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
    'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',
    'Ð' => 'D',
    'Ñ' => 'N',
    'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
    'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'U',
    'Ý' => 'Y',
    'Þ' => 'Th',
    'ß' => 'ss',
    'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
    'æ' => 'ae',
    'ç' => 'c',
    'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
    'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
    'ð' => 'd',
    'ñ' => 'n',
    'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
    'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
    'ý' => 'y', 'ÿ' => 'y',
    'þ' => 'th'
]);

lot('H', [null, null]); // Header(s)

// Map the request body to the `$_GET`, `$_POST`, and/or `$_REQUEST` variable(s) if it was sent as `application/json`
// for easier processing. For request method(s) other than “GET” and “POST”, use the `$_REQUEST` variable.
$q = strtoupper($_SERVER['REQUEST_METHOD'] ?? "");
if ('application/json' === strtolower(type() ?? "")) {
    $r = json_decode(file_get_contents('php://input'), true) ?? [];
    if ('GET' === $q) {
        $_GET = $_REQUEST = $r;
    } else if ('POST' === $q) {
        $_POST = $_REQUEST = $r;
    } else {
        $_REQUEST = $r;
    }
} else {
    // Evaluate `$_GET`, `$_POST`, `$_REQUEST` value(s)
    $value = [&$_GET, &$_POST, &$_REQUEST];
    array_walk_recursive($value, static function (&$v) {
        // Trim (right) white-space and normalize line-break
        $v = rtrim(strtr($v, ["\r\n" => "\n", "\r" => "\n"]));
        // Replace all empty value with `null` and evaluate other(s)
        $v = "" === $v ? null : e($v);
    });
    // Normalize `$_FILES` property to `$_POST`
    if ('POST' === $q) {
        // <https://stackoverflow.com/a/30342756/1163000>
        $tidy = static function (array $lot) use (&$tidy) {
            $alter = [
                'error' => 'status',
                'tmp_name' => 'path'
            ];
            $r = [];
            if (!is_array(reset($lot))) {
                if (isset($lot[$k = 'full_path'])) {
                    $v = strtr($lot[$k], [D => '/']);
                    $r['route'] = "" !== $v ? '/' . $v : null;
                    unset($lot[$k]);
                }
                foreach ($lot as $k => $v) {
                    $r[$alter[$k] ?? $k] = $v;
                }
                ksort($r);
                return $r;
            }
            if (isset($lot[$k = 'full_path'])) {
                foreach ($lot[$k] as $kk => $vv) {
                    $vv = strtr($vv, [D => '/']);
                    $r[$kk]['route'] = "" !== $vv ? '/' . $vv : null;
                }
                unset($lot[$k]);
            }
            foreach ($lot as $k => $v) {
                foreach ($v as $kk => $vv) {
                    $r[$kk][$alter[$k] ?? $k] = $vv;
                }
                ksort($r[$kk]);
            }
            foreach ($r as &$v) {
                $v = $tidy($v);
            }
            unset($v);
            return $r;
        };
        foreach ($_FILES as $k => $v) {
            $_POST[$k] = patch($_POST[$k] ?? [], $tidy($v));
        }
    }
}

// Watch `.\boot\kernel\**.php`
d($folder = __DIR__ . D . 'kernel', static function ($object, $f) use ($folder) {
    // Load `.\boot\plug\**.php`
    if (is_file($file = dirname($folder) . D . 'plug' . D . $f . '.php')) {
        extract(lot(), EXTR_SKIP);
        require $file;
    }
    // Load `.\{x,y}\*\boot\plug\**.php`
    foreach (glob(dirname($folder) . D . '{x,y}' . D . '*' . D . 'boot' . D . 'plug' . D . $f . '.php', GLOB_BRACE | GLOB_NOSORT) as $v) {
        if (!is_file(dirname($v, 3) . D . 'index.php')) {
            continue; // Skip in-active extension(s) and layout(s)
        }
        require $v;
    }
});

// Add a hook that will execute just before the response body is sent
header_register_callback(static function () {
    Hook::hit('enter');
});

// Add a hook that will execute just after the response body is sent
register_shutdown_function(static function () {
    error_get_last() && type('text/plain');
    // This hook will also execute when the application is forced to stop by using the `exit` or `die` command
    Hook::hit('exit');
});

// Set default state(s)…
$state = is_file($file = __DIR__ . D . '..' . D . 'state.php') ? require $file : [];

lot('state', $state = new State($state));

$hash = $_COOKIE['hash'] ?? "";
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? "";
$port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
$scheme = 'http' . (443 === $port || 'off' !== ($_SERVER['HTTPS'] ?? 'off') ? 's' : "");

[$path, $query] = patch(["", ""], explode('?', $_SERVER['REQUEST_URI'], 2));

$path = trim(strtr($path, [
    "\\" => '/',
    '%2E' => '.',
    '%2F' => '/',
    '%2e' => '.',
    '%2f' => '/',
    '%5C' => '/',
    '%5c' => '/'
]), '/');

// Prevent directory traversal attack
while (false !== strpos($path, '../')) {
    $path = strtr($path, ['../' => ""]);
}

// If server root is `.\srv\http` and you have this system installed in `.\srv\http\asd\f`
// then the sub-folder path of this system will be `asd\f`
$sub = strtr(PATH . D, [rtrim(strtr($_SERVER['DOCUMENT_ROOT'], '/', D), D) . D => ""]);

if ("" !== ($sub = strtr(trim($sub, D), D, '/'))) {
    // Remove sub-folder from path
    $path = substr($path, strlen($sub) + 1);
}

$hash = "" !== $hash ? '#' . $hash : null;
$path = "" !== $path ? '/' . $path : null;
$query = "" !== $query ? '?' . $query : null;
$sub = "" !== $sub ? '/' . $sub : null;

lot('link', $link = new Link($scheme . '://' . $host . $path . $query . $hash));

try {
    $eat = strlen(__DIR__ . D);
    // Load `.\{x,y}\*\boot\index.php`
    foreach (glob(__DIR__ . D . '{x,y}' . D . '*' . D . 'boot' . D . 'index.php', GLOB_BRACE | GLOB_NOSORT) as $v) {
        [$n, $name] = explode(D, substr($v, $eat), 3);
        if (empty(lot(strtoupper($n))[0][$name]) && is_file(dirname($v, 2) . D . 'index.php')) {
            (static function ($v) {
                extract(lot(), EXTR_SKIP);
                require $v;
            })($v);
        }
    }
    $uses = [];
    // Load `.\{x,y}\*\index.php`
    foreach (glob(__DIR__ . D . '{x,y}' . D . '*' . D . 'index.php', GLOB_BRACE | GLOB_NOSORT) as $v) {
        [$n, $name] = explode(D, substr($v, $eat), 3);
        if (empty(lot(strtoupper($n))[0][$name])) {
            $uses[$v] = content(dirname($v) . D . '.stack') ?? $n . '.' . $name;
            State::set($n . '.' . ($k = strtr($name, ['.' => "\\."])), []);
            if (is_file($v = dirname($v) . D . 'state.php')) {
                (static function ($k, $v, $lot) {
                    extract(lot(), EXTR_SKIP);
                    State::set($n . '.' . $k, patch((array) require $v, $lot));
                })($k, $v, $state[$n][$name] ?? []);
            }
        }
    }
    natsort($uses);
    $uses = array_keys($uses);
    // Watch `.\{x,y}\*\boot\kernel\**.php`
    foreach ($uses as $use) {
        [$n, $name] = explode(D, substr($use, $eat), 3);
        d($folder = dirname($use) . D . 'boot' . D . 'kernel', static function ($object, $f) use ($folder) {
            // Load `.\{x,y}\*\boot\plug\**.php`
            if (is_file($file = dirname($folder) . D . 'plug' . D . $f . '.php')) {
                extract(lot(), EXTR_SKIP);
                require $file;
            }
            foreach (glob(dirname($folder, 3) . D . '*' . D . 'boot' . D . 'plug' . D . $f . '.php', GLOB_BRACE | GLOB_NOSORT) as $v) {
                if ($file !== $v && is_file(dirname($v, 3) . D . 'index.php')) {
                    require $v;
                }
            }
        });
        lot(strtoupper($n))[1][] = $name;
    }
    // Load extension(s) and layout(s)…
    foreach ($uses as $use) {
        (static function ($use) {
            // Load task(s)…
            if (is_file($task = dirname($use) . D . 'task.php')) {
                (static function ($v) {
                    extract(lot(), EXTR_SKIP);
                    require $v;
                })($task);
            }
            extract(lot(), EXTR_SKIP);
            require $use;
        })($use);
    }
} catch (Throwable $e) {
    [$n, $name] = explode(D, substr($e->getFile(), $eat), 3);
    file_put_contents(__DIR__ . D . 'log' . D . 'error' . ('x' === $n || 'y' === $n ? '-' . $n : ""), ((string) $e) . PHP_EOL, FILE_APPEND);
    // Catch error that occurs in the extension and layout file(s) then immediately disable!
    if ('x' === $n || 'y' === $n) {
        rename(__DIR__ . D . $n . D . $name . D . 'index.php', __DIR__ . D . $n . D . $name . D . '.index.php');
    }
}

// Set default response status and header(s)
status(403, ['x-powered-by' => 'Mecha/' . VERSION]);

// Set default response type
type('text/' . (error_get_last() ? 'plain' : 'html'));

// Set default time zone and locale
zone($state->zone);

// Load task(s)…
if (is_file($task = PATH . D . 'task.php')) {
    (static function ($v) {
        extract(lot(), EXTR_SKIP);
        require $v;
    })($task);
}

// Reset all possible global variable(s) to keep the presence of user-defined variable(s) clean. We don’t use special
// feature to define variable in the response so clearing user data on global scope becomes necessary.
unset($eat, $file, $folder, $hash, $host, $k, $left, $n, $path, $port, $q, $query, $r, $root, $scheme, $sub, $task, $use, $uses, $v, $value);

Hook::hit(['set', 'get', 'let']);