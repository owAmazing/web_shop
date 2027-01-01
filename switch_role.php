<?php
require __DIR__.'/includes/functions.php';
$user = currentUser();
if (!$user) goToPage('login.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    $role = postField('role');
    if (!in_array($role,$user['roles'],true)) {
        http_response_code(403);
        exit('帳號沒有這個角色的權限。');
    }
    session_regenerate_id(true);
    $_SESSION['role'] = $role;
    goToPage(ROLE_HOME[$role]);
}
$title = '切換身分';
require __DIR__.'/includes/header.php';
?>
<form method="post" class="account">
<h1>切換身分</h1>
<p><?=h($user['name'])?>，目前身分為<?=ROLE_LABELS[$_SESSION['role']]?>。</p>
<?=csrfField()?>
<?php foreach ($user['roles'] as $role): ?>
<button name="role" value="<?=$role?>" <?=$role === $_SESSION['role']?'disabled':''?>><?=ROLE_LABELS[$role]?></button>
<?php endforeach ?>
</form>
<?php require __DIR__.'/includes/footer.php';
