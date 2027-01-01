<?php
require __DIR__.'/includes/functions.php';
if (currentUser()) goToPage(ROLE_HOME[$_SESSION['role']]);
$name = trim(postField('name'));
$phone = trim(postField('phone'));
$email = trim(postField('email'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    $password = postField('password');
    if (!preg_match('/^.{1,100}$/uD',$name)) {
        $error = '請填寫姓名，最多 100 字。';
    } elseif (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>255) {
        $error = '請輸入有效的電子信箱。';
    } elseif ($phone !== '' && !preg_match('/^09[0-9]{8}$/D',$phone)) {
        $error = '手機請填寫 09 開頭的 10 位數字。';
    } elseif (!validPassword($password)) {
        $error = '密碼至少 8 個字元，最多 72 位元組。';
    } elseif ($password !== postField('confirm')) {
        $error = '兩次輸入的密碼不同。';
    } else {
        $link->begin_transaction();
        try {
            $link->execute_query('INSERT INTO Users(name,email,phone,password_hash) VALUES(?,?,?,?)',
                [$name,$email,$phone === '' ? null : $phone,password_hash($password,PASSWORD_DEFAULT)]);
            $link->execute_query("INSERT INTO UserRoles(user_id,role_id) SELECT ?,role_id FROM Roles WHERE role_name='CUSTOMER'",[$link->insert_id]);
            if ($link->affected_rows !== 1) throw new RuntimeException('Missing CUSTOMER');
            $link->commit();
            goToPage('login.php?created=1&return='.rawurlencode(param('return')));
        } catch (Throwable $e) {
            $link->rollback();
            $error = $e->getCode() === 1062 ? '此信箱已註冊，請直接登入。' : '目前無法建立帳號，請稍後再試。';
        }
    }
}
$title = '註冊會員';
require __DIR__.'/includes/account_form.php';
