<?php
require __DIR__.'/includes/functions.php';
if ($useMailpit ?? false) {
    ini_set('SMTP', '127.0.0.1');
    ini_set('smtp_port', '1025');
}
$title = '忘記密碼';
$email = trim(postField('email'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    if (strlen($email)>255 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
        $error = '請輸入有效的電子信箱。';
    } else {
        $base = rtrim($shopUrl ?? 'http://localhost/web_shop','/');
        $from = $mailFrom ?? 'no-reply@localhost.localdomain';
        $token = bin2hex(random_bytes(32));
        $digest = hash('sha256',$token);
        // Limit each account to one email per minute, including concurrent requests.
        $link->execute_query('UPDATE Users SET reset_hash=?,reset_expires=UTC_TIMESTAMP()+INTERVAL 30 MINUTE
            WHERE email=? AND is_active=1 AND (reset_expires IS NULL OR reset_expires<=UTC_TIMESTAMP()+INTERVAL 29 MINUTE)',
            [$digest,$email]);
        if ($link->affected_rows === 1) {
            $to = rows('SELECT email FROM Users WHERE reset_hash=?',[$digest])[0]['email'] ?? '';
            $url = $base.'/reset_password.php?token='.$token;
            $subject = '=?UTF-8?B?'.base64_encode('日日鮮市｜重設密碼').'?=';
            $message = "請在 30 分鐘內開啟以下連結設定新密碼：\r\n$url\r\n\r\n若您未申請重設密碼，請忽略此信。";
            if (!filter_var($to,FILTER_VALIDATE_EMAIL) || !filter_var($from,FILTER_VALIDATE_EMAIL)
                || !@mail($to,$subject,$message,['From'=>$from,'Content-Type'=>'text/plain; charset=UTF-8'])) {
                error_log('web_shop: password reset mail delivery failed');
                $link->execute_query('UPDATE Users SET reset_hash=NULL WHERE reset_hash=?',[$digest]);
            }
        }
        goToPage('forgot_password.php?sent=1');
    }
}
require __DIR__.'/includes/header.php';
?>
<form class="account" method="post" action="forgot_password.php">
<h1><?=$title?></h1>
<?php if (param('sent')==='1'): ?>
<p>若此信箱已註冊且帳號可用，請到信箱查看重設連結。連結有效 30 分鐘，請使用最新一封信。</p>
<p>未收到信？請查看垃圾郵件，或等一分鐘後<a href="forgot_password.php">重新申請</a>。</p>
<?php else: ?>
<?=csrfField()?>
<p>輸入註冊時使用的信箱，我們會寄送密碼重設連結。</p>
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<label>電子信箱<input type="email" autocomplete="email" name="email" maxlength="255" value="<?=h($email)?>" required></label>
<button>寄送重設連結</button>
<?php endif ?>
<p><a href="login.php">返回登入</a></p>
</form>
<?php require __DIR__.'/includes/footer.php';
