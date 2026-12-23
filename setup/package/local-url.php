<?php
/* Used by setup.bat: prints the local web address of this folder under XAMPP Apache (empty if it is not under htdocs). */
$root = str_replace('\\', '/', (string) realpath(dirname(__DIR__)));
$candidates = [];
foreach (['C:/xampp/apache/conf/httpd.conf', 'D:/xampp/apache/conf/httpd.conf', 'E:/xampp/apache/conf/httpd.conf'] as $conf) {
    if (!is_file($conf)) {
        continue;
    }
    $text = (string) file_get_contents($conf);
    $docRoot = preg_match('/^\s*DocumentRoot\s+"?([^"\r\n]+)"?/mi', $text, $m) ? str_replace('\\', '/', rtrim($m[1], '/\\')) : '';
    $listen = preg_match('/^\s*Listen\s+(?:[\d.]+:)?(\d+)/mi', $text, $m) ? (int) $m[1] : 80;
    if ($docRoot !== '') {
        $candidates[] = [$docRoot, $listen];
    }
}
foreach ($candidates as $c) {
    if (stripos($root, $c[0]) === 0) {
        $rel = implode('/', array_map('rawurlencode', explode('/', substr($root, strlen($c[0])))));
        echo 'http://localhost' . ($c[1] !== 80 ? ':' . $c[1] : '') . $rel;
        exit;
    }
}
