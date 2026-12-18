<?php
require_once __DIR__ . '/paths.php';
if (session_status() === PHP_SESSION_NONE) {
    session_name('STUDYMARTV2');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>sm_url(),'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
// Do not echo stack traces or sensitive request data in the browser.
ini_set('display_errors','0');ini_set('log_errors','1');
date_default_timezone_set('Asia/Ho_Chi_Minh');
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
function redirect_to(string $path): void { header('Location: '.sm_url($path)); exit; }
function require_post(): void { if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Chỉ hỗ trợ POST.'); } }
function strval_input($v): string { return is_string($v)?trim($v):''; }
function text_length(string $v): int { return function_exists('mb_strlen')?mb_strlen($v,'UTF-8'):strlen($v); }
function require_member(): void {
    if (empty($_SESSION['user']['id'])) redirect_to('auth/login.php');
}
function refresh_user(PDO $pdo): void {
    if (empty($_SESSION['user']['id'])) return;
    $stmt=$pdo->prepare('SELECT id,full_name,email,phone,address,role FROM users WHERE id=?');
    $stmt->execute([(int)$_SESSION['user']['id']]);
    $user=$stmt->fetch();
    if (!$user) unset($_SESSION['user']); else $_SESSION['user']=$user;
}
function format_money($value): string { return number_format((float)$value,0,',','.').'đ'; }
function status_text($status): string {
    return ['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','shipping'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy','paid'=>'Đã thanh toán','unpaid'=>'Chưa thanh toán'][$status]??(string)$status;
}
foreach ($_GET as $value) { if(!is_string($value)){http_response_code(400);exit('Dữ liệu không hợp lệ.');} }
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    foreach ($_POST as $key=>$value) {
        if ($key==='quantities' && is_array($value)) continue;
        if (!is_string($value)) { http_response_code(400); exit('Dữ liệu không hợp lệ.'); }
    }
    $token=$_POST['_csrf']??null;
    if (!is_string($token)||!hash_equals(csrf_token(),$token)) {
        http_response_code(403); exit('Phiên hoặc mã bảo mật không hợp lệ. Hãy tải lại trang rồi thử lại.');
    }
}
