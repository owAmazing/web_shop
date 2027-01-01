<?php
const ROLE_LABELS = ['CUSTOMER'=>'消費者', 'INVENTORY_STAFF'=>'倉儲人員', 'ADMIN'=>'管理員'];
const ROLE_HOME = ['CUSTOMER'=>'index.php', 'INVENTORY_STAFF'=>'inventory/index.php', 'ADMIN'=>'admin/index.php'];

session_name('webshop_session');
session_start([
    'use_strict_mode'=>1, 'use_only_cookies'=>1, 'cookie_httponly'=>1,
    'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite'=>'Lax'
]);

function validPassword($password) {
    return strlen($password) <= 72 && preg_match('/^[^\x00]{8,}$/uD',$password);
}
function postField($key) {
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : '';
}
function goToPage($path) {
    header('Location: '.$path, true, 303);
    exit;
}
function csrfField() {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'">';
}
function checkPost() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['csrf'])
        || !hash_equals($_SESSION['csrf'], postField('csrf'))) {
        http_response_code(403);
        exit('請回上一頁重新整理，再送出表單。');
    }
}
function accountFor($id) {
    $data = rows('SELECT u.user_id,u.name,u.email,u.phone,SHA2(u.password_hash,256) AS credential,r.role_name
        FROM Users u JOIN UserRoles ur ON u.user_id=ur.user_id
        JOIN Roles r ON ur.role_id=r.role_id WHERE u.is_active=1 AND u.user_id=?', [$id]);
    $roles = array_values(array_intersect(array_keys(ROLE_LABELS), array_column($data,'role_name')));
    if (!$roles) return null;
    $user = $data[0];
    unset($user['role_name']);
    $user['roles'] = $roles;
    return $user;
}
function currentUser() {
    static $user;
    if (!isset($_SESSION['user_id'])) return null;
    $user ??= accountFor($_SESSION['user_id']);
    if (!$user || !hash_equals($user['credential'], $_SESSION['credential'] ?? '')
        || !in_array($_SESSION['role'], $user['roles'], true)) {
        unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['csrf'], $_SESSION['credential']);
        session_regenerate_id(true);
        return null;
    }
    return $user;
}
function requireRole($role, $sectionPath) {
    $user = currentUser();
    if (!$user) goToPage('../login.php?return='.rawurlencode($sectionPath));
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        exit('目前身分無法瀏覽此頁。<a href="../switch_role.php">查看可用身分</a> · <a href="../index.php">返回商城</a>');
    }
    return $user;
}
function returnPage($user) {
    $target = param('return');
    $path = explode('?', $target, 2)[0];
    if (in_array($path,['index.php','product.php','category.php','search.php','cart.php','checkout.php'],true)
        && !preg_match('/[\x00-\x20\x7f\\\\]/',$target)) return $target;
    foreach (['admin'=>'ADMIN','inventory'=>'INVENTORY_STAFF','user'=>'CUSTOMER'] as $dir=>$role) {
        if (preg_match('~^'.$dir.'/[a-z_]+\.php$~D',$target) && in_array($role,$user['roles'],true)) {
            $_SESSION['role'] = $role;
            return $target;
        }
    }
    return ROLE_HOME[$_SESSION['role']];
}
