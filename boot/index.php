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

function &_share(int $id = 0, ...$lot) {
    static $c = [];
    $c[$id] ??= [];
    $i = count($lot);
    $r = null;
    if (0 === $i) {
        return $c[$id];
    }
    if (1 === $i) {
        return $c[$id][$lot[0]];
    }
    if (null === $lot[1]) {
        unset($c[$id][$lot[0]]);
        return $r;
    }
    $c[$id][$lot[0]] = $lot[1];
    return $c[$id][$lot[0]];
}

function &_top(...$lot) {
    $top =& _share(0, 'top');
    $top ??= [];
    if (0 === ($i = count($lot)) || 1 === $i && is_array($lot[0])) {
        $r = [];
        foreach (array_replace($top, $lot[0] ?? []) as $k => $v) {
            if (null !== $v && _var($k)) {
                $r[$k] = $v;
            }
        }
        return $r;
    }
    $r = null;
    if (!_var($lot[0])) {
        return $r;
    }
    if ($i > 1) {
        if (null === $lot[1]) {
            unset($top[$lot[0]]);
            return $r;
        }
        $top[$lot[0]] = $lot[1];
    }
    return $top[$lot[0]];
}

function _all(array $value, callable $valid, $that = null, $scope = 'static') {
    if (!$value) {
        return true;
    }
    return array_all($value, _pin($valid, $that, $scope));
}

function _any(array $value, callable $valid, $that = null, $scope = 'static') {
    if (!$value) {
        return false;
    }
    return array_any($value, _pin($valid, $that, $scope));
}

function _apart(string $value, array $raw = [], array $void = []) {
    if ("" === ($s = $value)) {
        return [];
    }
    if (strcspn($s, '&<') === ($limit = strlen($s))) {
        return [[$s, 0]];
    }
    $i = 0;
    $r = [];
    $raw = $raw ? array_flip($raw) : [];
    $void = $void ? array_flip($void) : [];
    while ($i < $limit) {
        $c = $s[$i];
        // <https://www.w3.org/TR/xml#NT-Reference>
        if ('&' === $c && false !== ($n = strpos($s, ';', $i))) {
            $r[] = [substr($s, $i, $n -= $i - 1), -1];
            $i += $n;
            continue;
        }
        if ('<' === $c) {
            $c = $s[$i + 1] ?? 0;
            if ('!' === $c) {
                // <https://www.w3.org/TR/xml#NT-Comment>
                if (0 === substr_compare($s, '--', $i + 2, 2) && false !== ($n = strpos($s, '-->', $i))) {
                    $r[] = [substr($s, $i, $n -= $i - 3), 1];
                    $i += $n;
                    continue;
                }
                // <https://www.w3.org/TR/xml#NT-CDSect>
                if (0 === substr_compare($s, '[CDATA[', $i + 2, 7) && false !== ($n = strpos($s, ']]>', $i))) {
                    $r[] = [substr($s, $i, $n -= $i - 3), 1];
                    $i += $n;
                    continue;
                }
                // <https://www.w3.org/TR/xml#NT-conditionalSect>
                $d = 0;
                $n = 2;
                while ($i + $n < $limit) {
                    $c = $s[$i + $n++];
                    if ("'" === $c || '"' === $c) {
                        $n += strcspn($s, $c, $i + $n) + 1;
                        continue;
                    }
                    if ('<' === $c && 0 === substr_compare($s, '!--', $i + $n, 3)) {
                        if (false === ($e = strpos($s, '-->', $i + $n + 3))) {
                            $n = $limit - $i;
                            break;
                        }
                        $n = $e + 3 - $i;
                        continue;
                    }
                    if ('[' === $c) {
                        ++$d;
                    } else if (']' === $c && $d) {
                        --$d;
                    } else if ('>' === $c && !$d) {
                        break;
                    }
                }
                $r[] = [substr($s, $i, $n), 1];
                $i += $n;
                continue;
            }
            // <https://www.w3.org/TR/xml#NT-PI>
            if ('?' === $c) {
                $n = 2;
                while ($i + $n < $limit) {
                    $c = $s[$i + $n++];
                    if ("'" === $c || '"' === $c) {
                        $n += strcspn($s, $c, $i + $n) + 1;
                        continue;
                    }
                    if ('?' === $c && '>' === ($s[$i + $n] ?? 0)) {
                        ++$n;
                        break;
                    }
                }
                $r[] = [substr($s, $i, $n), 1];
                $i += $n;
                continue;
            }
            // <https://www.w3.org/TR/xml/#NT-ETag>
            // <https://www.w3.org/TR/xml/#NT-STag>
            $n = 1;
            while ($i + $n < $limit) {
                $c = $s[$i + $n++];
                if ("'" === $c || '"' === $c) {
                    $n += strcspn($s, $c, $i + $n) + 1;
                    continue;
                }
                if ('>' === $c) {
                    break;
                }
            }
            $v = [substr($s, $i, $n), 2, $n];
            // <https://www.w3.org/TR/xml/#NT-EmptyElemTag>
            if ('/' === ($s[$i + $n - 2] ?? 0)) {
                $v[1] = 1;
                $v[3] = true;
            } else {
                if (isset($raw[$k = substr($s, $i + 1, strcspn($s, " \f\n\r\t\v>", $i + 1))])) {
                    $eat = min($i + $n, $limit);
                    $m = strlen($k) + 2;
                    while (false !== ($e = strpos($s, '</' . $k, $eat))) {
                        $eat = $e + $m;
                        if ('>' === ($s[$eat += strspn($s, " \f\n\r\t\v", $eat)] ?? 0)) {
                            $r[] = [substr($s, $i, ++$eat - $i), 1, $n, $e - ($i = $eat)];
                            continue 2;
                        }
                    }
                    $r[] = [substr($s, $i), 1, $n, null];
                    break;
                }
                // <https://www.w3.org/TR/2011/WD-html-markup-20110113/syntax.html#void-elements>
                if (isset($void[$k])) {
                    $v[1] = 1;
                }
            }
            $r[] = $v;
            $i += $n;
            continue;
        }
        if ($n = strcspn($s, '&<', $i)) {
            $r[] = [substr($s, $i, $n), 0];
            $i += $n;
            continue;
        }
        $r[] = [substr($s, $i), 0];
        break;
    }
    return $r;
}

function _ask($key = true) {
    if (null === ($h = _share(1, 'h')[0])) {
        if (function_exists($f = 'apache_request_headers')) {
            $h = e(array_change_key_case((array) $f(), CASE_LOWER));
        }
        foreach ($_SERVER as $k => $v) {
            if (0 === strpos($k, 'HTTP_')) {
                $h[strtolower(strtr(substr($k, 5), '_', '-'))] = e($v);
            }
        }
        _share(1, 'h')[0] = $h;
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

function _check(string $token, $key = 0) {
    $past = $_SESSION['token'][$key ?? bin2hex(random_bytes(8))] ?? [0, ""];
    return $past[1] && $token && $past[1] === $token ? $token : false;
}

function _choke(int $for = 1, $key = 0) {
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

function _chunk(array $value, int $step = 5, int $at = -1, $keys = false) {
    if ($step < 1) {
        return $value;
    }
    return $at > -1 ? array_slice($value, $at * $step, $step, $keys) : array_chunk($value, $step, $keys);
}

function _content(string $path, ?string $value = null, $seal = null) {
    if (null !== $value) {
        if (is_dir($path) || (is_file($path) && !is_writable($path))) {
            return false;
        }
        if (!is_dir($folder = dirname($path))) {
            mkdir($folder, 0775, true);
        }
        if (is_int(file_put_contents($path, $value))) {
            $seal && _seal($path, $seal);
            return true;
        }
        return null;
    }
    return is_file($path) && is_readable($path) ? file_get_contents($path) : null;
}

function _cookie(...$lot) {
    if (0 === count($lot)) {
        $r = [];
        foreach ($_COOKIE as $k => $v) {
            if (0 === strpos($k, '+')) {
                $r[$k] = json_decode(base64_decode($v), true);
            } else {
                $r[$k] = $v;
            }
        }
        return $r;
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
    $with = array_replace([
        'domain' => "",
        'expires' => '+1 day',
        'httponly' => true, // Safe by default
        'path' => '/',
        'samesite' => 'Strict', // Safe by default
        'secure' => 443 === (int) ($_SERVER['SERVER_PORT'] ?? 0) || 'off' !== ($_SERVER['HTTPS'] ?? 'off')
    ], $with);
    if (is_string($with['expires'])) {
        $with['expires'] = strtotime($with['expires']);
    }
    setcookie('+' . substr(md5($key), 0, 16), base64_encode(json_encode($value, JSON_PRESERVE_ZERO_FRACTION | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)), $with);
}

function _delete(string $path, $purge = true) {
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

function _drop(array $value, ?callable $valid = null, $that = null, $scope = 'static') {
    if (!$value) {
        return null;
    }
    $valid = _pin($valid ??= function ($v, $k) {
        return "" === $v || null === $v || [] === $v;
    }, $that, $scope);
    foreach ($value as $k => $v) {
        if (is_array($v)) {
            if ($v = _drop($v, $valid, $that, $scope)) {
                $value[$k] = $v;
            } else {
                unset($value[$k]);
            }
        } else {
            if ($valid($v, $k)) {
                unset($value[$k]);
            }
        }
    }
    return $value ?: null;
}

// [E]scape HTML [at]tribute’s value
function _eat(string $value) {
    return "" !== ($s = htmlspecialchars($value, ENT_HTML5 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)) ? $s : null;
}

function _exist($path, $type = null) {
    foreach ((array) $path as $v) {
        if (!$v) {
            continue;
        }
        if ($r = stream_resolve_include_path($v)) {
            if (null === $type || (0 === $type && is_dir($r)) || (1 === $type && is_file($r))) {
                return $r;
            }
            continue;
        }
        if (strcspn($v, '*?[{') === strlen($v)) {
            continue;
        }
        $spew = false === strpos($v, '{') ? [$v] : _spew($v);
        foreach ($spew as $s) {
            foreach (glob($s, GLOB_NOESCAPE | GLOB_NOSORT) ?: [] as $r) {
                $r = stream_resolve_include_path($r);
                if ($r && (null === $type || (0 === $type && is_dir($r)) || (1 === $type && is_file($r)))) {
                    return $r;
                }
            }
        }
    }
    return false;
}

function _fetch(string $from, $lot = null, $data = "") {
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
        $s = 443 === $port || 'off' !== ($_SERVER['HTTPS'] ?? 'off') ? 's' : "";
        $h[$k] = $k . ': Mecha/' . VERSION . ' (+http' . $s . '://' . ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? "") . ')';
    }
    // `_fetch('POST http://127.0.0.1/asdf')`
    if (strpos($from = trim($from), '/') > ($n = strcspn($from, " \f\n\r\t\v"))) {
        $link = trim(substr($from, $n + 1));
        $type = strtoupper(substr($from, 0, $n));
    // `_fetch('http://127.0.0.1/asdf')`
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

function _find(array $value, callable $valid, $that = null, $scope = 'static') {
    return array_find($value, _pin($valid, $that, $scope));
}

function _first(array $value) {
    return array_first($value);
}

function _get(array $from, string $key, string $join = '.') {
    if (!$from) {
        return null;
    }
    $keys = str_replace(P, $join, explode($join, v($key, $join, "", P) ?? ""));
    foreach ($keys as $key) {
        if (!is_array($from) || !array_key_exists($key, $from)) {
            return null;
        }
        $from = $from[$key];
    }
    return $from;
}

function _has(array $from, string $key, string $join = '.') {
    if (!$from) {
        return false;
    }
    $keys = str_replace(P, $join, explode($join, v($key, $join, "", P) ?? ""));
    foreach ($keys as $key) {
        if (!is_array($from) || !array_key_exists($key, $from)) {
            return false;
        }
        $from = $from[$key];
    }
    return true;
}

function _hit(callable $task, array $lot = [], $that = null, $scope = 'static') {
    return _pin($task, $that, $scope)(...$lot);
}

function _ip() {
    if ($for = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? "") {
        $s = trim(strstr($for, ',', true) ?: $for);
    } else {
        $s = $_SERVER['REMOTE_ADDR'];
    }
    return filter_var($s, FILTER_VALIDATE_IP) ? $s : null;
}

function _is(array $value, callable $valid, $keys = false, $that = null, $scope = 'static') {
    if (!$value) {
        return $value;
    }
    $value = array_filter($value, _pin($valid, $that, $scope), ARRAY_FILTER_USE_BOTH);
    return $keys ? $value : array_values($value);
}

function _kick(?string $to = null, ?int $status = null) {
    $to = Hook::hit('kick', [$to, $status]);
    header('location: ' . ("" === $to ? '/' : ($to ?? '/')), true, $status ?? 301);
    exit;
}

function _last(array $value) {
    return array_last($value);
}

function _let(array &$from, string $key, string $join = '.') {
    if (!$from) {
        return false;
    }
    $keys = str_replace(P, $join, explode($join, v($key, $join, "", P) ?? ""));
    $k = array_pop($keys);
    while ($keys) {
        $key = array_shift($keys);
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

function _like(string $path, string $glob) {
    if (D !== (($glob = strtr($glob, '/', D))[0] ?? 0)) {
        if (_like($path, D . '**' . D . $glob)) {
            return true;
        }
    }
    $glob = trim($glob, D);
    $path = trim(strtr($path, '/', D), D);
    if ($glob === $path || "" !== $path && ('*' === $glob && false === strpos($path, D) || '**' === $glob)) {
        return true;
    }
    // Add `{…}` support to `fnmatch()`
    if (false !== strpos($glob, '{')) {
        foreach (_spew($glob) as $g) {
            if (_like($path, $g)) {
                return true;
            }
        }
    }
    if (false === strpos($glob, '**')) {
        return fnmatch($glob, $path, FNM_NOESCAPE | FNM_PATHNAME);
    }
    // Add `**` support to `fnmatch()`
    $a = explode(D, $glob);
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
        return ($c[$key] = isset($b[$j]) && fnmatch($a[$i], $b[$j], FNM_NOESCAPE) && $d($i + 1, $j + 1));
    };
    return $d(0, 0);
}

function _limit(array $value, int $limit = 5, $keys = false) {
    return _slice($value, 0, $limit, $keys);
}

function _link(string $of) {
    static $link = _top('link');
    static $base = $link->base();
    static $full = $link->full();
    // `_link("")`
    if ("" === $of) {
        return $full;
    }
    // `_link('/')`
    if ('/' === $of) {
        return $base;
    }
    // `_link('//127.0.0.1')`
    if (0 === strpos($of, '//')) {
        return $link->scheme() . $of;
    }
    if (
        0 === strpos($of, 'blob:') ||
        0 === strpos($of, 'data:') ||
        0 === strpos($of, 'javascript:') ||
        0 === strpos($of, 'mailto:') ||
        false !== strpos($of, '://')
    ) {
        return $of;
    }
    // `_link('./foo/bar')`
    if ($of === '.' || 0 === strpos($of, './')) {
        $of = substr($of, 1);
    }
    // `_link('/foo/bar')`
    if (0 === strpos($of, '/')) {
        return $base . (strspn($of = substr($of, 1), '#&?') ? "" : '/') . $of;
    }
    $path = substr($v = $full, 0, strcspn($v, '#&?'));
    // `_link('foo/bar')`
    if ($of && strcspn($of, '#&.?') && $path !== $base) {
        $path = dirname($path);
    }
    // `_link('../foo/bar')`
    while (0 === strpos($of, '../') && $path !== $base) {
        $of = substr($of, 3);
        $path = dirname($path);
    }
    // `_link('.\foo\bar')`
    if (0 === strpos($of = strtr($of, '/', D), $eat = PATH . D)) {
        $of = strtr(substr($of, strlen($eat)), D, '/');
        return $base . ("" !== $of ? '/' . implode('/', _map(explode('/', $of), fn ($v) => rawurlencode($v))) : "");
    }
    return strtr(rtrim($path . '/' . ltrim($of, '/'), '/'), [
        '/#' => '#',
        '/&' => '?',
        '/?' => '?'
    ]);
}

function _map(array $value, callable $at, $keys = false, $that = null, $scope = 'static') {
    if (!$value) {
        return $value;
    }
    $k = array_keys($value);
    $v = array_map(_pin($at, $that, $scope), $value, $k);
    return $keys ? array_combine($k, $v) : $v;
}

function _move(string $path, string $to, ?string $as = null) {
    $r = [];
    if (!is_dir($path) && !is_file($path)) {
        return [null, null];
    }
    $path = stream_resolve_include_path($path);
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
            $r[1] = rename($path, $file) ? stream_resolve_include_path($file) : null;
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
    if ($path === ($to = stream_resolve_include_path($to))) {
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

function _not(array $value, callable $valid, $keys = false, $that = null, $scope = 'static') {
    if (!$value) {
        return $value;
    }
    $valid = _pin($valid, $that, $scope);
    $value = array_filter($value, function ($v, $k) use ($valid) {
        return !$valid($v, $k);
    }, ARRAY_FILTER_USE_BOTH);
    return $keys ? $value : array_values($value);
}

function _pair(string $value) {
    $i = strspn($s = $value, $c = " \f\n\r\t\v");
    $limit = strlen($s);
    $r = [];
    if ($i >= $limit) {
        return $r;
    }
    while ($i < $limit) {
        if (0 === ($n = strcspn($s, $c . '=', $i))) {
            break;
        }
        $k = substr($s, $i, $n);
        $i += $n;
        $i += strspn($s, $c, $i);
        if ($i >= $limit || '=' !== $s[$i]) {
            $r[$k] = true;
            continue;
        }
        ++$i;
        if ($i >= $limit || false !== strpos($c, $s[$i])) {
            $r[$k] = "";
            $i += strspn($s, $c, $i);
            continue;
        }
        if ($i < $limit) {
            $q = $s[$i];
            if ("'" === $q || '"' === $q) {
                ++$i;
                // Attribute value is left open for some reason until the end of the stream
                if (false === ($n = strpos($s, $q, $i))) {
                    $r[$k] = substr($s, $i);
                    return $r;
                }
                $r[$k] = substr($s, $i, $n - $i);
                $i = $n + 1;
                $i += strspn($s, $c, $i);
                continue;
            }
        }
        if ($n = strcspn($s, $c, $i)) {
            $r[$k] = substr($s, $i, $n);
            $i += $n;
        } else {
            $r[$k] = "";
        }
        $i += strspn($s, $c, $i);
    }
    return $r;
}

function _patch(array $value, ...$values) {
    $deep = true;
    if (count($values) > 1) {
        $last = array_last($values);
        if (false === $last || true === $last || is_int($last) && $last >= 0) {
            $deep = array_pop($values);
        }
    }
    if (0 === $deep || false === $deep) {
        return array_replace($value, ...$values);
    }
    if (true === $deep) {
        return array_replace_recursive($value, ...$values);
    }
    $patch = static function ($a, $b, $c, $d) {
        foreach ($b as $k => $v) {
            $a[$k] = $d > 0 && is_array($v) && is_array($a[$k] ?? 0) ? $c($a[$k], $v, $d - 1) : $v;
        }
        return $a;
    };
    foreach ($values as $v) {
        $value = $patch($value, $v, $patch, $deep);
    }
    return $value;
}

function _path(string $of) {
    static $base = _link("") . '/';
    if (0 === strpos($of, $base)) {
        $of = substr($of, 0, strcspn($of, '#&?'));
        $of = strtr(substr($of, strlen($base)), '/', D);
        $of = PATH . ("" !== $of ? D . rawurldecode($of) : "");
    } else if (0 === strpos($of = strtr($of, '/', D), D) && 0 !== strpos($of, PATH . D)) {
        $of = PATH . $of;
    }
    return stream_resolve_include_path(rtrim($of, D)) ?: null;
}

function _pattern(string $glob, string $q = '#') {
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

function _pin(callable $task, $that = null, $scope = 'static') {
    $task = $task instanceof Closure ? $task : Closure::fromCallable($task);
    if (is_string($that)) {
        $scope = $that;
        $that = null;
    }
    return $that ? $task->bindTo($that, $scope) : $task;
}

function _pluck(array $from, string $key, $value = null, $keys = false, $that = null, $scope = 'static') {
    if (!$from) {
        return [];
    }
    $deep = false !== strpos(v($key, '.', "", P) ?? "", '.');
    return _map($from, function ($v, $k) use ($deep, $key, $value) {
        if ($deep && is_array($v)) {
            return _get($v, $key) ?? $value;
        }
        return $v[$key] ?? $value;
    }, $keys, $that, $scope);
}

function _pop(array &$value, $keys = false) {
    if (!$keys) {
        return array_pop($value);
    }
    if (!$value) {
        return null;
    }
    $r = $value[$key = array_key_last($value)];
    unset($value[$key]);
    return $r;
}

function _reply($key = true) {
    if (null === ($h = _share(1, 'h')[1])) {
        if (function_exists($f = 'apache_response_headers')) {
            $h = e(array_change_key_case((array) $f(), CASE_LOWER));
        }
        foreach (headers_list() as $v) {
            [$k, $v] = array_replace([null, null], explode(':', $v, 2));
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
        _share(1, 'h')[1] = $h;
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

function _reverse(array $value, $keys = false) {
    return array_reverse($value, $keys);
}

function _route(string $link) {
    static $base = _link("");
    if (0 === strpos($link, PATH . D)) {
        $link = _link($link);
    }
    return 0 === strpos($link . '/', $base . '/') ? substr($link, strlen($base)) : (parse_url($link, PHP_URL_PATH) ?? '/');
}

function _save(string $path, string $value, $seal = null) {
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
        $seal && _seal($path, $seal);
        // Success
        return stream_resolve_include_path($path);
    }
    // Error
    return null;
}

function _seal(string $path, $seal = null) {
    if (!is_dir($path) && !is_file($path)) {
        // Skip
        return false;
    }
    $seal = is_string($seal) ? octdec($seal) : ($seal ?? 0600);
    // Success?
    return chmod($path, $seal) ? $seal : null;
}

function _session(...$lot) {
    if (0 === count($lot)) {
        return $_SESSION;
    }
    $key = array_shift($lot);
    if (0 === count($lot)) {
        return _get($_SESSION, $key);
    }
    if (null === ($value = array_shift($lot))) {
        _let($_SESSION, $key);
    } else {
        _set($_SESSION, $key, $value);
    }
}

function _set(array &$to, string $key, $value = null, string $join = '.') {
    $keys = str_replace(P, $join, explode($join, v($key, $join, "", P) ?? ""));
    $k = array_pop($keys);
    while ($keys) {
        $key = array_shift($keys);
        if (!array_key_exists($key, $to)) {
            $to[$key] = [];
        }
        $to =& $to[$key];
    }
    return ($to[$k] = $value);
}

function _shake(array $value, $keys = false) {
    // <https://www.php.net/function.shuffle#94697>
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

function _shift(array &$value, $keys = false) {
    if (!$keys) {
        return array_shift($value);
    }
    if (!$value) {
        return null;
    }
    $r = $value[$key = array_key_first($value)];
    unset($value[$key]);
    return $r;
}

function _size(float $size, ?string $unit = null, int $fix = 2, int $base = 1000) {
    $x = match ($base) {
        1000 => ['B', 'KB', 'MB', 'GB', 'TB'],
        1024 => ['B', 'KiB', 'MiB', 'GiB', 'TiB'],
        default => []
    };
    $u = $unit ? array_search($unit, $x) : ($size > 0 ? floor(log($size, $base)) : 0);
    $v = round($size / pow($base, $u), $fix);
    return $v < 0 ? null : trim($v . ' ' . ($x[$u] ?? ""));
}

function _slice(array $value, int $at, ?int $limit = null, $keys = false) {
    return array_slice($value, $at, $limit, $keys);
}

function _sort(array $from, $sort = 1, $keys = false, $that = null, $scope = 'static') {
    if (count($from) < 2) {
        if (!$keys && $from) {
            return [current($from)];
        }
        return $from;
    }
    [$d, $key, $value] = ($f = is_callable($sort)) ? [1, null, null] : array_replace([1, null, null], (array) $sort);
    if (null !== $key) {
        $values = _pluck($from, $key, $value, true, $that, $scope);
    } else {
        $values = $from;
    }
    if ($f) {
        $sort = _pin($sort, $that, $scope);
    } else {
        $desc = -1 === $d || SORT_DESC === $d;
        $sort = static function ($a, $b) use ($desc) {
            return $desc ? $b <=> $a : $a <=> $b;
        };
    }
    $ref = array_keys($from);
    usort($ref, static function ($a, $b) use ($sort, $values) {
        return $sort($values[$a], $values[$b]);
    });
    $lot = [];
    foreach ($ref as $r) {
        $keys ? ($lot[$r] = $from[$r]) : ($lot[] = $from[$r]);
    }
    return $lot;
}

function _spew(string $path, int $i = 0) {
    $limit = strlen($path);
    while ($i < $limit) {
        $i += strcspn($path, '{', $i);
        if ($i >= $limit) {
            break;
        }
        $deep = $eat = 0;
        $r = [];
        $start = ($j = $i) + 1;
        while ($j < $limit) {
            $j += strcspn($path, '{},', $j);
            if ($j >= $limit) {
                break;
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
            yield from _spew($start . $part . $end, $i);
        }
        return;
    }
    yield $path;
}

function _status(?int $value = null) {
    return isset($value) ? http_response_code($value) : http_response_code();
}

function _step(string $value, string $join = '.', int $dir = 1) {
    $value = v($value, $join, "", P) ?? "";
    if (false === strpos($value, $join)) {
        return ["" => $value];
    }
    $limit = count($values = explode($join, $value));
    $r = [];
    if (-1 === $dir) {
        for ($i = $limit - 1; $i >= 0; --$i) {
            $r[implode($join, array_slice($values, 0, $i))] ??= implode($join, array_slice($values, $i));
        }
    } else {
        for ($i = $limit; $i >= 1; --$i) {
            $r[implode($join, array_slice($values, $i))] ??= implode($join, array_slice($values, 0, $i));
        }
    }
    return $r;
}

function _store(string $path, array $blob, ?string $as = null) {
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
    return move_uploaded_file($blob['path'], $file) ? stream_resolve_include_path($file) : null;
}

function _stream(string $path, ?int $limit = 1024) {
    if (is_file($path) && $h = fopen($path, 'r')) {
        $limit = is_int($limit) ? $limit + 1 : $limit;
        while (false !== ($v = fgets($h, $limit))) {
            yield strtr($v, ["\r\n" => "\n", "\r" => "\n"]);
        }
        fclose($h);
    }
    yield from [];
}

function _token($key = 0, $for = '+1 minute') {
    $past = $_SESSION['token'][$key] ?? [0, ""];
    if ($past[0] > time()) {
        return $past[1];
    }
    $t = is_string($for) ? strtotime($for) : time() + $for;
    $_SESSION['token'][$key] = $v = [$t, bin2hex(random_bytes(16) . $key)];
    return $v[1];
}

function _type(?string $value = null) {
    if (null === $value) {
        if (is_string($s = _ask('content-type') ?? _reply('content-type'))) {
            return trim(strstr($s . ';', ';', true));
        }
        return null;
    }
    _with('content-type', trim(strstr($value . ';', ';', true)) . '; charset=utf-8');
}

function _var($s) {
    if (!is_string($s) || "" === $s) {
        return false;
    }
    // <https://www.php.net/variables.basics>
    static $a, $b;
    if (!isset($a)) {
        $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz_' . implode("", range("\x80", "\xff"));
        $b = $a . '0123456789';
    }
    if (1 !== strspn($s[0], $a)) {
        return false;
    }
    return strlen($s) - 1 === strspn($s, $b, 1);
}

function _with($key, $value = null) {
    _share(1, 'h')[1] = null; // Clear cache
    if (is_array($key)) {
        foreach ($key as $k => $v) {
            $k = strtolower($k);
            if (is_array($v)) {
                foreach ($v as $vv) {
                    header($k . ': ' . s($vv), false);
                }
                continue;
            }
            false === $v || null === $v ? header_remove($k) : header($k . ': ' . s($v), true);
        }
    } else {
        $key = strtolower($key);
        false === $value || null === $value ? header_remove($key) : header($key . ': ' . s($value), false);
    }
}

function _zone(?string $zone = null) {
    if (null === $zone) {
        return 'UTC' !== ($zone = date_default_timezone_get()) ? $zone : null;
    }
    return date_default_timezone_set($zone);
}

function c2n(string $value, $f = false) {
    return "" !== ($s = strtr(h(strtr(l($value) ?? "", ['__' => '.']), '-', $f, "\\/.") ?? "", "\\", '/')) ? $s : null;
}

function f2n(string $value, $f = false) {
    return "" !== ($s = strtr(f($value, $f, "\\/_") ?? "", ["\\" => '/', ' ' => '-', '_' => '-', '__' => '.'])) ? $s : null;
}

function k2n(string $value, $f = false) {
    return "" !== ($s = strtr(h($value, '-', $f, "\\/_") ?? "", ["\\" => '/', '__' => '.'])) ? $s : null;
}

function n2c(string $value, $f = false) {
    return "" !== ($s = strtr(u(f($value, $f, "\\/-.") ?? "") ?? "", [' ' => '_', '-' => '_', '.' => '__', '/' => "\\"])) ? $s : null;
}

function n2f(string $value, $f = false) {
    return "" !== ($s = strtr(f($value, $f, "\\/-.") ?? "", [' ' => '_', '-' => '_', '.' => '__', '/' => "\\"])) ? $s : null;
}

function n2k(string $value, $f = false) {
    return "" !== ($s = strtr(c(f($value, $f, "\\/.") ?? "", $f, "\\/.") ?? "", ['.' => '__', '/' => "\\"])) ? $s : null;
}

function n2o(string $value, $f = false) {
    return "" !== ($s = strtr(p(f($value, $f, "\\/.") ?? "", $f, "\\/.") ?? "", ['.' => '__', '/' => "\\"])) ? $s : null;
}

function o2n(string $value, $f = false) {
    return "" !== ($s = strtr(trim(k2n($value, $f), '-'), ['.-' => '.', '/-' => '/', '_-' => '_'])) ? $s : null;
}

_share(1, 'f', [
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

_share(1, 'h', [null, null]);
_share(1, 'i', []);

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

function a2q(array $value) {
    if (!$value) {
        return null;
    }
    $from = [[$value, ""]];
    $to = [];
    while ($from) {
        [$value, $x] = array_pop($from);
        ksort($value);
        foreach ($value as $k => $v) {
            $k = $x . urlencode($k) . ("" !== $x ? ']' : "");
            if (is_array($v)) {
                $from[] = [$v, $k . '['];
                continue;
            }
            // `['a' => false, 'b' => 'false', 'c' => null, 'd' => 'null']` → `b=false&d=null`
            if (false === $v || null === $v) {
                continue;
            }
            // `['a' => true, 'b' => 'true', 'c' => ""]` → `a&b=true&c=`
            $to[] = true === $v ? $k : $k . '=' . urlencode(s($v));
        }
    }
    return $to ? '?' . implode('&', $to) : null;
}

function b($value, array $range = [0, null]) {
    return max(min($value, $range[1] ?? INF), $range[0] ?? -INF);
}

function batch(...$lot) {
    return Batch::from(...$lot);
}

function c(string $value, $f = false, string $keep = "") {
    $s = strtr(preg_replace_callback('/([^\p{L}\p{M}\p{N}])([\p{L}\p{M}\p{N}])/u', static function ($m) use ($keep) {
        if (false !== strpos($keep, $m[1])) {
            return $m[1] . $m[2];
        }
        return $m[1] . u($m[2]);
    }, f($value, $f, $keep) ?? ""), [' ' => ""]);
    return "" !== $s ? $s : null;
}

function d(string $folder, ?callable $task = null) {
    spl_autoload_register(static function ($object) use ($folder, $task) {
        $f = o2n($object);
        if (is_file($file = $folder . D . $f . '.php')) {
            extract(_top(), EXTR_SKIP);
            require $file;
            if (is_callable($task)) {
                $task($object, $f, $file);
            }
        }
    });
}

function e($value, array $lot = []) {
    $s = $value;
    return match (true) {
        !is_string($s) => $s,
        "" !== $s && '0' === $s[0] && strspn($s, '01234567') === strlen($s) => octdec($s),
        array_key_exists($s, array_replace([
            'FALSE' => false,
            'NULL' => null,
            'TRUE' => true,
            'false' => false,
            'null' => null,
            'true' => true
        ], $lot)) => $lot[$s],
        is_array($s) => _map($s, fn ($ss) => e($ss, $lot), true),
        is_numeric($s) => false !== strpos($s, '.') ? (float) $s : (int) $s,
        default => $s
    };
}

function f(string $value, $f = true, string $keep = "") {
    static $lot = (array) _share(1, 'f');
    $s = strip_tags(html_entity_decode($value, ENT_HTML5 | ENT_QUOTES, 'UTF-8'));
    if (!$f || is_array($f)) {
        $s = $lot ? strtr($s, array_replace($lot, false === $f ? [] : (array) $f)) : $s;
    }
    $s = preg_replace('/[^\p{L}\p{M}\p{N}' . x($keep) . ']+/u', ' ', $s);
    return "" !== $s ? $s : null;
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

function h(string $value, string $join = '-', $f = false, string $keep = "") {
    $s = strtr(preg_replace_callback('/\p{Lu}/u', static function ($m) use ($join) {
        return $join . l($m[0]);
    }, f($value, $f, $keep) ?? ""), [
        ' ' => $join,
        ' ' . $join => $join,
        $join . $join => $join
    ]);
    return "" !== $s ? $s : null;
}

function hook(...$lot) {
    return count($lot) < 2 ? Hook::get(...$lot) : (is_array($lot[1] ?? 0) ? Hook::hit(...$lot) : Hook::set(...$lot));
}

function i(string $value, $lot = [], ?string $or = null) {
    if ("" === $value) {
        return null;
    }
    $lot = (array) $lot;
    if ($lot) {
        // Also translate the argument(s)
        foreach ($lot as &$v) {
            $v = i($v);
        }
    }
    $s = $raw = _share(1, 'i')[$value] ?? $or ?? $value;
    try {
        $s = $lot ? vsprintf($s, $lot) : $s;
        // Also translate the result after the argument(s) are applied
        if ($s !== $raw) { // This prevents recursive function call(s)
            $s = i($s, [], $or);
        }
    } catch (Throwable $e) {}
    return "" !== $s ? $s : null;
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
    static $bin = "\0\x1\x2\x3\x4\x5\x6\x7\x8\xb\xc\xe\xf";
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
            foreach (_stream($path, 4096) as $s) {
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

function l(string $value) {
    return "" !== ($s = function_exists($f = 'mb_strtolower') ? $f($value) : strtolower($value)) ? $s : null;
}

function m($value, array $a, array $b) {
    // <https://stackoverflow.com/a/14224813/1163000>
    return ($value - $a[0]) * ($b[1] - $b[0]) / ($a[1] - $a[0]) + $b[0];
}

function n(string $value, $tab = '    ', string $c = ' ') {
    if ("" === ($s = $value)) {
        return null;
    }
    $s = strtr($s, ["\xef\xbb\xbf" => "", "\r\n" => "\n", "\r" => "\n"]);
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

function p(string $value, $f = false, string $keep = "") {
    $s = strtr(preg_replace_callback('/(^|[^\p{L}\p{M}\p{N}])([\p{L}\p{M}\p{N}])/u', static function ($m) use ($keep) {
        return $m[1] . u($m[2]);
    }, f($value, $f, $keep) ?? ""), [' ' => ""]);
    return "" !== $s ? $s : null;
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

function q2a(string $from, $eval = true, $value = true) {
    if ("" === ($from = trim($from ?? ""))) {
        return [];
    }
    if ('?' === $from[0]) {
        $from = substr($from, 1);
    }
    $to = [];
    foreach (explode('&', $from) as $v) {
        $v = explode('=', $v, 2);
        $v[0] = urldecode($v[0]);
        if (isset($v[1])) {
            $v[1] = urldecode($v[1]);
            $v[1] = $eval ? e($v[1]) : $v[1];
        } else {
            $v[1] = $value;
        }
        $keys = explode('[', strtr($v[0], [']' => ""]));
        $r =& $to;
        while (isset($keys[1])) {
            $r[$k = "" === ($k = array_shift($keys)) ? count($r) : $k] ??= [];
            $r =& $r[$k];
        }
        $r["" === ($k = array_shift($keys)) ? count($r) : $k] = $v[1];
        ksort($r);
    }
    return $to;
}

function r(string $value, $from, $to = null, $strict = true) {
    if ("" === $value) {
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
    return "" !== ($value = strtr($value, array_combine($from, array_replace($from, $to)))) ? $value : null;
}

function s($value, array $lot = []) {
    $e = $value;
    return match (true) {
        false === $e => $lot['false'] ?? 'false',
        is_array($e) => _map($e, fn ($ee) => s($ee, $lot), true),
        is_object($e) && !method_exists($e, '__toString') => serialize($e),
        is_string($e) => $lot[$e] ?? $e,
        null === $e => $lot['null'] ?? 'null',
        true === $e => $lot['true'] ?? 'true',
        default => (string) $e
    };
}

function state(...$lot) {
    if (count($lot) < 2) {
        $lot[] = true; // Force to array
        return State::get(...$lot);
    }
    return State::set(...$lot);
}

function t(string $value, string $open = '"', ?string $close = null) {
    if ("" === ($s = $value)) {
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

function u(string $value) {
    return "" !== ($s = function_exists($f = 'mb_strtoupper') ? $f($value) : strtoupper($value)) ? $s : null;
}

function v(string $value, string $c = "'", string $d = '!#$()*+-./:<=>?[]^{|}', ?string $e = null) {
    $c .= $d;
    if ("" === ($s = $value) || false === strpos($s, "\\")) {
        return "" !== $s ? $s : null;
    }
    static $m = [];
    if (!isset($m[$c . $e])) {
        $limit = strlen($c);
        $r = ["\\\\" => "\\"];
        for ($i = 0; $i < $limit; ++$i) {
            $r["\\" . $c[$i]] = $e ?? $c[$i];
        }
        $m[$c . $e] = $r;
    }
    return "" !== ($s = strtr($value, $m[$c . $e])) ? $s : null;
}

function w(string $value, $keep = [], $break = false) {
    // Assume HTML input
    if (($s = n($value, 0) ?? "") && ($keep || strcspn($s, " \f\n\r\t\v&<") !== strlen($s))) {
        $keep = is_string($keep) ? explode(',', $keep) : (array) $keep;
        $s = strip_tags(html_entity_decode($s, ENT_HTML5 | ENT_QUOTES, 'UTF-8'), $keep);
        $s = trim(preg_replace('/' . ($break ? '[ \f\t\v]+' : '\s+') . '/', ' ', $s));
        return "" !== $s ? $s : null;
    }
    // Assume path input
    $s = trim(rawurldecode(preg_replace('/[-]+/', ' ', trim($s, '#-.@_~'))));
    return "" !== $s ? $s : null;
}

function x(string $value, string $c = "'", string $d = '!#$()*+-./:<=>?[]^{|}', ?string $e = null) {
    $c .= $d;
    if ("" === ($s = $value) || strcspn($s, $c . "\\") === strlen($s)) {
        return "" !== $s ? $s : null;
    }
    static $m = [];
    if (!isset($m[$c . $e])) {
        $limit = strlen($c);
        $r = ["\\" => "\\\\"];
        for ($i = 0; $i < $limit; ++$i) {
            $r[$c[$i]] = $e ?? "\\" . $c[$i];
        }
        $m[$c . $e] = $r;
    }
    return "" !== ($s = strtr($value, $m[$c . $e])) ? $s : null;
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

// Watch `.\boot\kernel\**.php`
d($folder = __DIR__ . D . 'kernel', static function ($object, $f) use ($folder) {
    // Load `.\boot\plug\**.php`
    if (is_file($file = dirname($folder) . D . 'plug' . D . $f . '.php')) {
        extract(_top(), EXTR_SKIP);
        require $file;
    }
    // Load `.\[xy]\*\boot\plug\**.php`
    foreach (glob(dirname($folder) . D . '[xy]' . D . '*' . D . 'boot' . D . 'plug' . D . $f . '.php', GLOB_NOESCAPE | GLOB_NOSORT) as $v) {
        if (!is_file(dirname($v, 3) . D . 'index.php')) {
            continue; // Skip in-active extension(s) and layout(s)
        }
        require $v;
    }
});

// Map the request body to the `$_GET`, `$_POST`, and/or `$_REQUEST` variable(s) if it was sent as `application/json`
// for easier processing. For request method(s) other than “GET” and “POST”, use the `$_REQUEST` variable.
$q = strtoupper($_SERVER['REQUEST_METHOD'] ?? "");
if ('application/json' === strtolower(_type() ?? "")) {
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
                    $v = strtr($lot[$k], D, '/');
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
                    $vv = strtr($vv, D, '/');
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
            $_POST[$k] = array_replace_recursive($_POST[$k] ?? [], $tidy($v));
        }
    }
}

// Add a hook that will execute just before the response body is sent
header_register_callback(static function () {
    Hook::hit('enter');
});

// Add a hook that will execute just after the response body is sent
register_shutdown_function(static function () {
    error_get_last() && _type('text/plain');
    // This hook will also execute when the application is forced to stop by using the `exit` or `die` command
    Hook::hit('exit');
});

// Set default state(s)…
$state = is_file($file = __DIR__ . D . '..' . D . 'state.php') ? require $file : [];

$hash = $_COOKIE['hash'] ?? "";
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? "";
$port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
$scheme = 'http' . (443 === $port || 'off' !== ($_SERVER['HTTPS'] ?? 'off') ? 's' : "");

[$path, $query] = array_replace(["", ""], explode('?', $_SERVER['REQUEST_URI'], 2));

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

_top('link', $link = new Link($scheme . '://' . $host . $path . $query . $hash));
_top('state', $state = new State($state));

try {
    $eat = strlen(__DIR__ . D);
    // Load `.\[xy]\*\boot\index.php`
    foreach (glob(__DIR__ . D . '[xy]' . D . '*' . D . 'boot' . D . 'index.php', GLOB_NOESCAPE | GLOB_NOSORT) as $v) {
        [$n, $name] = explode(D, substr($v, $eat), 3);
        if (empty(_share(1, $n)[0][$name]) && is_file(dirname($v, 2) . D . 'index.php')) {
            (static function ($v) {
                extract(_top(), EXTR_SKIP);
                require $v;
            })($v);
        }
    }
    $uses = [];
    // Load `.\[xy]\*\index.php`
    foreach (glob(__DIR__ . D . '[xy]' . D . '*' . D . 'index.php', GLOB_NOESCAPE | GLOB_NOSORT) as $v) {
        [$n, $name] = explode(D, substr($v, $eat), 3);
        if (empty(_share(1, $n)[0][$name])) {
            $uses[$v] = _content(dirname($v) . D . '.stack') ?? $n . '.' . $name;
            State::set($n . '.' . ($k = x($name, '.', "")), []);
            if (is_file($v = dirname($v) . D . 'state.php')) {
                (static function ($k, $n, $v, $lot) {
                    extract(_top(), EXTR_SKIP);
                    State::set($n . '.' . $k, array_replace_recursive((array) require $v, $lot));
                })($k, $n, $v, $state[$n][$name] ?? []);
            }
        }
    }
    natsort($uses);
    $uses = array_keys($uses);
    // Watch `.\[xy]\*\boot\kernel\**.php`
    foreach ($uses as $use) {
        [$n, $name] = explode(D, substr($use, $eat), 3);
        _share(1, $n)[1][] = $name;
        d($folder = dirname($use) . D . 'boot' . D . 'kernel', static function ($object, $f) use ($folder) {
            // Load `.\[xy]\*\boot\plug\**.php`
            if (is_file($file = dirname($folder) . D . 'plug' . D . $f . '.php')) {
                extract(_top(), EXTR_SKIP);
                require $file;
            }
            foreach (glob(dirname($folder, 3) . D . '*' . D . 'boot' . D . 'plug' . D . $f . '.php', GLOB_NOESCAPE | GLOB_NOSORT) as $v) {
                if ($file !== $v && is_file(dirname($v, 3) . D . 'index.php')) {
                    require $v;
                }
            }
        });
    }
    // Load extension(s) and layout(s)…
    foreach ($uses as $use) {
        (static function ($use) {
            // Load task(s)…
            if (is_file($task = dirname($use) . D . 'task.php')) {
                (static function ($v) {
                    extract(_top(), EXTR_SKIP);
                    require $v;
                })($task);
            }
            extract(_top(), EXTR_SKIP);
            require $use;
        })($use);
    }
} catch (Throwable $e) {
    [$n, $name] = explode(D, substr($e->getFile(), $eat), 3) + [null, null];
    file_put_contents(__DIR__ . D . 'log' . D . 'error' . ('x' === $n || 'y' === $n ? '-' . $n : ""), ((string) $e) . PHP_EOL, FILE_APPEND);
    // Catch error that occurs in the extension and layout file(s) then immediately disable!
    if ('x' === $n || 'y' === $n) {
        rename(__DIR__ . D . $n . D . $name . D . 'index.php', __DIR__ . D . $n . D . $name . D . '.index.php');
    }
}

_status(403);
_type('text/' . (error_get_last() ? 'plain' : 'html'));
_with('x-powered-by', 'Mecha/' . VERSION);

_zone($state->zone);

// Load task(s)…
if (is_file($task = PATH . D . 'task.php')) {
    (static function ($v) {
        extract(_top(), EXTR_SKIP);
        require $v;
    })($task);
}

Hook::hit(['set', 'get', 'let']);