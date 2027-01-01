<?php
require __DIR__.'/../includes/admin.php';
$user=requiredRecord('SELECT user_id,name,email,is_active FROM Users WHERE user_id=?',param('id'));
$id=$user['user_id'];
$roles=array_column(rows('SELECT role_name,role_id FROM Roles'),'role_id','role_name');
$assigned=array_column(rows('SELECT role_id FROM UserRoles WHERE user_id=?',[$id]),'role_id');
saveAdmin(function($db) use($admin,$id,$roles){
    $choices=$_POST['roles']??[];
    $enabled=postField('active')==='1';
    ensureAdminInput(is_array($choices) && $choices,'帳號至少需要一個角色。');
    foreach($choices as $role) ensureAdminInput(is_string($role) && isset(ROLE_LABELS[$role],$roles[$role]),'角色無效。');
    ensureAdminInput($id!=$admin['user_id'] || ($enabled && in_array('ADMIN',$choices,true)),'不能停用自己或移除自己的管理員角色。');
    $actors=rows("SELECT u.user_id FROM Users u JOIN UserRoles ur ON ur.user_id=u.user_id
        WHERE u.is_active=1 AND ur.role_id=? ORDER BY u.user_id FOR UPDATE",[$roles['ADMIN']]);
    ensureAdminInput(in_array($admin['user_id'],array_column($actors,'user_id')),'管理權限已變更。');
    $db->execute_query('UPDATE Users SET is_active=? WHERE user_id=?',[(int)$enabled,$id]);
    $db->execute_query('DELETE FROM UserRoles WHERE user_id=?',[$id]);
    foreach(array_unique($choices) as $role) $db->execute_query('INSERT INTO UserRoles(user_id,role_id) VALUES(?,?)',[$id,$roles[$role]]);
    return 'users.php';
});
adminHeader('編輯帳號權限','users');
?>
<form class="card editor" method="post"><?=csrfField()?>
<h2><?=h($user['name'])?> · <?=h($user['email'])?></h2>
<label><input type="checkbox" name="active" value="1" <?=$user['is_active']?'checked':''?>> 啟用帳號</label>
<fieldset><legend>允許切換的身分</legend>
<?php foreach(ROLE_LABELS as $key=>$label): ?>
<label class="d-block mb-2"><input type="checkbox" name="roles[]" value="<?=$key?>" <?=in_array($roles[$key],$assigned)?'checked':''?>> <?=$label?></label>
<?php endforeach ?></fieldset>
<button class="btn btn-primary">儲存權限</button><a href="users.php">返回帳號列表</a></form>
<?php adminEnd();
