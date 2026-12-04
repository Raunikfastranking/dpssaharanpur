<?php
// router.php — emulates .htaccess / web.config clean-URL rewrite rules
// for PHP's built-in server. Usage: php -S localhost:8000 router.php

$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = $_SERVER['DOCUMENT_ROOT'];
chdir($root);

$extPattern = '#\.(jpg|jpeg|png|gif|css|js|pdf|svg|ico|webp|apk|zip|rar|txt|xml|json|mp4|webm|ogg|map|woff|woff2|ttf|eot)$#i';

function serve_php(string $file, array $params = []): void
{
    foreach ($params as $k => $v) {
        $_GET[$k] = $v;
        $_REQUEST[$k] = $v;
    }
    $_SERVER['SCRIPT_FILENAME'] = $file;
    $_SERVER['SCRIPT_NAME'] = substr($file, strlen($_SERVER['DOCUMENT_ROOT']));
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
    require $file;
    exit;
}

function redirect(string $to): void
{
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . $to . ($qs !== '' ? '?' . $qs : ''), true, 301);
    exit;
}

// Strip trailing slash on extensionless URLs that aren't real directories
if ($uri !== '/' && substr($uri, -1) === '/' && !is_dir($root . rtrim($uri, '/'))) {
    redirect(rtrim($uri, '/'));
}

// Redirect direct .php URLs to clean URLs (skip /proxy/)
if (preg_match('#^(.+)\.php$#i', $uri, $m) && !preg_match('#^/proxy/#i', $uri)) {
    redirect($m[1]);
}

// Serve real existing files (assets, proxy/*.php, etc.)
if ($uri !== '/' && is_file($root . $uri)) {
    return false;
}

// /proxy/name -> /proxy/name.php
if (preg_match('#^/proxy/([A-Za-z0-9_-]+)/?$#i', $uri, $m)
    && is_file($root . '/proxy/' . $m[1] . '.php')) {
    serve_php($root . '/proxy/' . $m[1] . '.php');
}

// Directory index: /dir -> /dir/index.php
$dir = trim($uri, '/');
if ($dir !== '' && is_dir($root . '/' . $dir) && is_file($root . '/' . $dir . '/index.php')) {
    serve_php($root . '/' . $dir . '/index.php');
}

// /home and /index -> index.php
if (preg_match('#^/(home|index)/?$#i', $uri)) {
    serve_php($root . '/index.php');
}

// /blog/slug -> detail.php?slug=
if (preg_match('#^/blog/([A-Za-z0-9-]+)/?$#i', $uri, $m) && is_file($root . '/detail.php')) {
    serve_php($root . '/detail.php', ['slug' => $m[1]]);
}

// /view/slug -> detail-view.php?slug=
if (preg_match('#^/view/([A-Za-z0-9-]+)/?$#i', $uri, $m) && is_file($root . '/detail-view.php')) {
    serve_php($root . '/detail-view.php', ['slug' => $m[1]]);
}

// Clean URL -> existing .php file (e.g. /about-us -> about-us.php)
$path = ltrim($uri, '/');
if ($path !== '' && !preg_match($extPattern, $path) && is_file($root . '/' . $path . '.php')) {
    serve_php($root . '/' . $path . '.php');
}

// Single-segment CMS page -> page-template.php?page=
if (preg_match('#^/([^/]+)/?$#', $uri, $m) && !preg_match($extPattern, $m[1])
    && is_file($root . '/page-template.php')) {
    serve_php($root . '/page-template.php', ['page' => $m[1]]);
}

// Root -> let the built-in server serve index.php
if ($uri === '/' || $uri === '') {
    return false;
}

// Nothing matched -> 404
http_response_code(404);
if (is_file($root . '/404.php')) {
    serve_php($root . '/404.php');
}
echo '404 Not Found';
