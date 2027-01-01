<?php
require __DIR__.'/../includes/admin.php';
adminHeader('帳號與角色','users');
$users=rows("SELECT u.user_id,u.email,u.name,u.is_active,
 (SELECT GROUP_CONCAT(r.role_name) FROM UserRoles ur JOIN Roles r ON r.role_id=ur.role_id WHERE ur.user_id=u.user_id) roles
 FROM Users u WHERE LOCATE(?,name)>0 OR LOCATE(?,email)>0 ORDER BY user_id DESC",[$q,$q]);
?>
<form class="tools"><input class="form-control" name="q" placeholder="搜尋姓名或信箱" value="<?=h($q)?>"><button class="btn">搜尋</button></form>
<div class="card table-responsive"><table class="table"><thead><tr><th>姓名</th><th>信箱</th><th>角色</th><th>狀態</th><th></th></tr></thead><tbody>
<?php foreach($users as $user): ?>
<tr><td><?=h($user['name'])?></td><td><?=h($user['email'])?></td>
<td><?=implode('、',array_intersect_key(ROLE_LABELS,array_flip(explode(',',$user['roles']??''))))?></td>
<td><?=$user['is_active']?'啟用':'停用'?></td><td><a href="user_form.php?id=<?=$user['user_id']?>">編輯權限</a></td></tr>
<?php endforeach ?></tbody></table><?php if(!$users): ?><p class="p-3">找不到帳號。</p><?php endif ?></div>
<?php adminEnd();
