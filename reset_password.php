<?php
require __DIR__.'/includes/functions.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
$title = '重設密碼';
$error = '';
if (isset($_GET['token'])) {
    $token = param('token');
    $_SESSION['reset_digest'] = preg_match('/^[a-f0-9]{64}$/D',$token) ? hash('sha256',$token) : '';
    goToPage('reset_password.php');
}
$digest = $_SESSION['reset_digest'] ?? '';
$condition = 'reset_hash=? AND reset_expires>UTC_TIMESTAMP() AND is_active=1';
$valid = $digest && rows("SELECT user_id FROM Users WHERE $condition",[$digest]);
if ($valid && $_SERVER['REQUEST_METHOD']==='POST') {
    checkPost();
    $password = postField('password');
    if (!hash_equals($digest,postField('request_id'))) {
        $valid = false;
    } elseif (!validPassword($password)) {
        $error = '密碼至少 8 個字元，最多 72 位元組。';
    } elseif ($password !== postField('confirm')) {
        $error = '兩次輸入的密碼不同。';
    } else {
        $link->execute_query("UPDATE Users SET password_hash=?,reset_hash=NULL,reset_expires=NULL WHERE $condition",
            [password_hash($password,PASSWORD_DEFAULT),$digest]);
        if ($link->affected_rows === 1) {
            unset($_SESSION['reset_digest'],$_SESSION['csrf'],$_SESSION['user_id'],$_SESSION['role'],$_SESSION['credential']);
            session_regenerate_id(true);
            goToPage('login.php?reset=1');
        }
        $valid = false;
    }
}
require __DIR__.'/includes/header.php';
?>
<form class="account" method="post">
<h1><?=$title?></h1>
<?php if (!$valid): ?>
<p>連結已過期、已使用或無效。</p><a href="forgot_password.php">重新申請連結</a>
<?php else: ?>
<?=csrfField()?>
<input type="hidden" name="request_id" value="<?=h($digest)?>">
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<label>新密碼<input type="password" autocomplete="new-password" name="password" required></label>
<small>至少 8 個字元，最多 72 位元組。</small>
<label>確認新密碼<input type="password" autocomplete="new-password" name="confirm" required></label>
<button>更新密碼</button>
<?php endif ?>
</form>
<?php require __DIR__.'/includes/footer.php';
