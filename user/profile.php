<?php
require __DIR__.'/../includes/functions.php';
$sectionPath = 'user/profile.php';
$member = requireRole('CUSTOMER',$sectionPath);
$title = '會員中心';
$fullName = $member['name'];
$phone = $member['phone'] ?? '';
$error = '';
$notice = $_SESSION['profile_notice'] ?? '';
unset($_SESSION['profile_notice']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    $notice = '';
    if (postField('action') === 'profile') {
        $fullName = trim(postField('name'));
        $phone = trim(postField('phone'));
        if (!preg_match('/^.{1,100}$/uD',$fullName)) {
            $error = '請填寫姓名，最多 100 字。';
        } elseif ($phone !== '' && !preg_match('/^09[0-9]{8}$/D',$phone)) {
            $error = '手機請填寫 09 開頭的 10 位數字。';
        } else {
            $link->execute_query('UPDATE Users SET name=?,phone=? WHERE user_id=? AND is_active=1',
                [$fullName,$phone === '' ? null : $phone,$member['user_id']]);
            $_SESSION['profile_notice'] = '個人資料已更新，下次結帳將帶入新資料。';
            goToPage('profile.php');
        }
    } elseif (postField('action') === 'password') {
        $old = rows('SELECT password_hash FROM Users WHERE user_id=?',[$member['user_id']])[0]['password_hash'];
        $new = postField('password');
        if (!password_verify(postField('current'),$old)) {
            $error = '目前密碼不正確。';
        } elseif (!validPassword($new) || password_verify($new,$old)) {
            $error = '請使用與目前密碼不同的新密碼，至少 8 個字元，最多 72 位元組。';
        } elseif ($new !== postField('confirm')) {
            $error = '兩次輸入的新密碼不同。';
        } else {
            $hash = password_hash($new,PASSWORD_DEFAULT);
            $link->execute_query('UPDATE Users SET password_hash=?,reset_hash=NULL,reset_expires=NULL
                WHERE user_id=? AND password_hash=? AND is_active=1',[$hash,$member['user_id'],$old]);
            if ($link->affected_rows === 1) {
                session_regenerate_id(true);
                unset($_SESSION['csrf'],$_SESSION['reset_digest']);
                $_SESSION['credential'] = hash('sha256',$hash);
                $_SESSION['profile_notice'] = '密碼已更新，其他裝置需要重新登入。';
                goToPage('profile.php');
            }
            $error = '帳號狀態已變更，請重新登入。';
        }
    }
}
require __DIR__.'/../includes/header.php';
?>
<div class="receipt">
<h1>會員中心</h1>
<a class="button" href="user/orders.php">查看我的訂單 →</a>
<?php if ($notice): ?><p role="status" class="cart-note"><?=h($notice)?></p><?php endif ?>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<div class="profile-forms">
<form class="account" action="user/profile.php" method="post">
<?=csrfField()?>
<h2>個人資料</h2>
<p>登入信箱<br><?=h($member['email'])?></p>
<label>姓名<input name="name" autocomplete="name" maxlength="100" required value="<?=h($fullName)?>"></label>
<label>手機（選填）<input type="tel" name="phone" autocomplete="tel" pattern="09[0-9]{8}" value="<?=h($phone)?>"></label>
<button name="action" value="profile">儲存資料</button>
</form>
<form class="account" action="user/profile.php" method="post">
<?=csrfField()?>
<h2>變更密碼</h2>
<label>目前密碼<input type="password" name="current" autocomplete="current-password" required></label>
<label>新密碼<input type="password" name="password" autocomplete="new-password" required></label>
<small>至少 8 個字元，最多 72 位元組。</small>
<label>確認新密碼<input type="password" name="confirm" autocomplete="new-password" required></label>
<button name="action" value="password">更新密碼</button>
</form>
</div></div>
<?php require __DIR__.'/../includes/footer.php';
