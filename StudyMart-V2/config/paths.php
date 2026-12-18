<?php
function sm_url(string $path = ''): string {
    static $base = null;
    if ($base === null) {
        $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $script = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
        $name = $_SERVER['SCRIPT_NAME'] ?? '';
        $relative = substr($script, strlen($root));
        $base = $relative && str_ends_with($name, $relative) ? substr($name, 0, -strlen($relative)) : '';
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
function sm_image($image): string {
    $image = trim((string)$image);
    if (!$image) return sm_url('assets/product-placeholder.png');
    if (preg_match('~^https?://~i', $image)) return $image;
    return sm_url('uploads/products/' . rawurlencode(basename($image)));
}
