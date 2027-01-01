<?php
if (!isset($requiredRole, $sectionPath)) {
    http_response_code(404);
    exit;
}
require __DIR__.'/functions.php';
$member = requireRole($requiredRole, $sectionPath);
require __DIR__.'/header.php';
?>
<section class="account">
<h1><?=h($title)?></h1>
<p><?=h($member['name'])?> · <?=ROLE_LABELS[$requiredRole]?></p>
<?php if ($sectionPath === 'user/profile.php'): ?>
<p><?=h($member['email'])?><br><?=h($member['phone'])?></p>
<?php else: ?>
<p>此功能尚在開發中。</p>
<?php endif ?>
<a href="index.php">回商城</a>
</section>
<?php require __DIR__.'/footer.php';
