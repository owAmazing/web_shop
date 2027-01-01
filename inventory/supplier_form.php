<?php
require __DIR__.'/../includes/inventory.php';
$id=param('id');
$row=$id===''?[]:requiredRecord('SELECT * FROM Suppliers WHERE supplier_id=?',$id);
saveAdmin(function($db) use($id){
    if(postField('action')==='delete'){
        ensureAdminInput($id!=='' && postField('confirmed')==='yes','請確認刪除。');
        ensureAdminInput(!rows('SELECT product_id FROM Products WHERE supplier_id=? LIMIT 1',[$id])
            && !rows('SELECT purchase_id FROM PurchaseOrders WHERE supplier_id=? LIMIT 1',[$id]),'已有商品或採購紀錄使用此供應商，無法刪除。');
        $db->execute_query('DELETE FROM Suppliers WHERE supplier_id=?',[$id]);
    } else {
        $email=trim(postField('email'));
        ensureAdminInput($email==='' || (strlen($email)<=255 && filter_var($email,FILTER_VALIDATE_EMAIL)),'請輸入有效信箱。');
        $args=[adminText('name',150),trim(postField('contact_person'))===''?null:adminText('contact_person',100),
            trim(postField('phone'))===''?null:adminText('phone',20),$email===''?null:$email];
        if($id==='') $db->execute_query('INSERT INTO Suppliers(name,contact_person,phone,email) VALUES(?,?,?,?)',$args);
        else $db->execute_query('UPDATE Suppliers SET name=?,contact_person=?,phone=?,email=? WHERE supplier_id=?',[...$args,$id]);
    }
    return 'suppliers.php';
});
adminHeader($id?'編輯供應商':'新增供應商','suppliers');
?>
<form method="post" class="card editor"><?=csrfField()?>
<?php foreach(['name'=>'公司名稱','contact_person'=>'聯絡人','phone'=>'聯絡電話','email'=>'電子信箱'] as $key=>$label): ?>
<label><?=$label?><input class="form-control" name="<?=$key?>" <?=$key==='name'?'required':''?> value="<?=h($error && postField('action')!=='delete'?postField($key):($row[$key]??''))?>"></label>
<?php endforeach ?>
<button class="btn btn-primary">儲存</button><a href="suppliers.php">返回列表</a></form>
<?php if($id): ?><details><summary>刪除供應商</summary><form method="post" class="tools"><?=csrfField()?>
<label><input type="checkbox" required name="confirmed" value="yes"> 確認永久刪除</label>
<button class="btn btn-danger" name="action" value="delete">刪除</button></form></details><?php endif ?>
<?php adminEnd();
