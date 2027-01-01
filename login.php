<?php
require __DIR__.'/includes/functions.php';
if (currentUser()) goToPage(ROLE_HOME[$_SESSION['role']]);
$email = trim(postField('email'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    $record = rows('SELECT user_id,password_hash FROM Users WHERE email=? AND is_active=1',[$email])[0] ?? null;
    if ($record && password_verify(postField('password'),$record['password_hash'])
        && ($user = accountFor($record['user_id']))) {
        mergeGuestCart($user);
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['credential'] = hash('sha256',$record['password_hash']);
        $_SESSION['role'] = $user['roles'][0];
        goToPage(returnPage($user));
    }
    $error = '信箱或密碼錯誤，或帳號目前無法使用。';
}
$title = '會員登入';
require __DIR__.'/includes/account_form.php';
