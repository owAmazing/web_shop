<?php
$signup = isset($name);
require __DIR__.'/header.php';
?>
<form method="post" class="account">
<?=csrfField()?>
<h1><?=$title?></h1>
<?php if ($error): ?><p role="alert"><?=h($error)?></p>
<?php elseif (!$signup && param('reset')==='1'): ?><p>密碼已更新，請用新密碼登入。</p>
<?php elseif (!$signup && param('created')==='1'): ?><p>註冊成功，請使用新帳號登入。</p><?php endif ?>
<?php if ($signup): ?>
<label>姓名<input name="name" value="<?=h($name)?>" maxlength="100" autocomplete="name" required></label>
<label>手機（選填）<input name="phone" type="tel" autocomplete="tel" placeholder="0912345678(範例)" value="<?=h($phone)?>"></label>
<?php endif ?>
<label>電子信箱<input type="email" name="email" value="<?=h($email)?>" autocomplete="username" required></label>
<label>密碼<input type="password" name="password" autocomplete="<?=$signup?'new':'current'?>-password" required></label>
<?php if ($signup): ?>
<small>至少 8 個字元，最多 72 位元組。</small>
<label>確認密碼<input type="password" name="confirm" autocomplete="new-password" required></label>
<?php endif ?>
<button><?=$signup?'建立帳號':'登入'?></button>
<?php if (!$signup): ?><p><a href="forgot_password.php">忘記密碼？</a></p><?php endif ?>
<p><a href="<?=$signup?'login':'register'?>.php?return=<?=rawurlencode(param('return'))?>"><?=$signup?'已有帳號？登入':'第一次來？註冊會員'?></a></p>
</form>
<?php require __DIR__.'/footer.php';