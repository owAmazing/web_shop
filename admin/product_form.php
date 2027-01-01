<?php
require __DIR__.'/../includes/admin.php';
$id=param('id');
$p=$id==='' ? ['name'=>'','category_id'=>null,'supplier_id'=>null,'description'=>''] : requiredRecord('SELECT * FROM Products WHERE product_id=?',$id);
$suppliers=array_column(rows('SELECT supplier_id,name FROM Suppliers ORDER BY name'),'name','supplier_id');
$photos=$id ? rows('SELECT * FROM ProductImages WHERE product_id=? ORDER BY sort_order,image_id',[$id]) : [];
$uploaded=[];
saveAdmin(function($db) use($id,$categories,$suppliers,$photos,&$uploaded){
    $name=adminText('name',255);
    $cat=postField('category');
    $supplier=postField('supplier');
    $desc=trim(postField('description'));
    ensureAdminInput(isset($categories[$cat],$suppliers[$supplier]),'請選擇分類與供應商。');
    ensureAdminInput(strlen($desc)<=65535,'商品描述過長。');
    $args=[$name,$cat,$supplier,$desc];
    if($id===''){
        $db->execute_query('INSERT INTO Products(name,category_id,supplier_id,description) VALUES(?,?,?,?)',$args);
        $id=$db->insert_id;
    } else {
        $db->execute_query('UPDATE Products SET name=?,category_id=?,supplier_id=?,description=? WHERE product_id=?',[...$args,$id]);
    }
    foreach($photos as $photo){
        $key=$photo['image_id'];
        if(postField('remove'.$key)==='1') $db->execute_query('DELETE FROM ProductImages WHERE image_id=? AND product_id=?',[$key,$id]);
        else $db->execute_query('UPDATE ProductImages SET sort_order=? WHERE image_id=? AND product_id=?',[(int)postField('sort'.$key),$key,$id]);
    }
    foreach($_FILES['photos']['error']??[] as $i=>$code){
        if($code===UPLOAD_ERR_NO_FILE) continue;
        ensureAdminInput($code===UPLOAD_ERR_OK && $_FILES['photos']['size'][$i]<=2097152,'單張圖片請限制在 2 MB 以內。');
        $tmp=$_FILES['photos']['tmp_name'][$i];
        $info=@getimagesize($tmp);
        $ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$info[2]??0]??null;
        ensureAdminInput($ext && $info[0]*$info[1]<=25000000,'請使用 2500 萬像素以下的 JPG、PNG 或 WebP 圖片。');
        $dir=__DIR__.'/../assets/uploads/';
        $file=bin2hex(random_bytes(16)).'.'.$ext;
        ensureAdminInput((is_dir($dir)||mkdir($dir,0755,true)) && move_uploaded_file($tmp,$dir.$file),'無法儲存圖片，請檢查目錄權限。');
        $uploaded[]=$dir.$file;
        $db->execute_query('INSERT INTO ProductImages(product_id,image_url,sort_order) VALUES(?,?,?)',[$id,'assets/uploads/'.$file,count($photos)+$i]);
    }
    return 'product_skus.php?id='.$id;
});
if($error) foreach($uploaded as $file) unlink($file);
adminHeader($id?'編輯商品':'新增商品','products');
?>
<form class="card editor" method="post" enctype="multipart/form-data"><?=csrfField()?>
<label>商品名稱<input class="form-control" required maxlength="255" name="name" value="<?=h($error?postField('name'):$p['name'])?>"></label>
<label>商品分類<select name="category" class="form-select" required><option value="">請選擇</option><?php categoryOptions($error?postField('category'):$p['category_id']) ?></select></label>
<label>供應商<select name="supplier" class="form-select" required><option value="">請選擇</option>
<?php foreach($suppliers as $key=>$label): ?><option value="<?=$key?>" <?=($error?postField('supplier'):$p['supplier_id'])==$key?'selected':''?>><?=h($label)?></option><?php endforeach ?>
</select></label>
<?php if(!$suppliers): ?><p>尚無供應商，請先建立供應商資料。</p><?php endif ?>
<label>商品描述<textarea class="form-control" rows="5" name="description"><?=h($error?postField('description'):$p['description'])?></textarea></label>
<?php if($photos): ?><h3>圖片排序（第一張為封面）</h3><?php endif ?>
<?php foreach($photos as $photo): $key=$photo['image_id']; ?>
<div class="checks"><img src="../<?=h($photo['image_url'])?>" alt=""><label>順序 <input type="number" style="width:75px" name="sort<?=$key?>" value="<?=$photo['sort_order']?>"></label>
<label><input type="checkbox" name="remove<?=$key?>" value="1"> 移除</label></div>
<?php endforeach ?>
<label>上傳圖片（每張最多 2 MB）<input class="form-control" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp"></label>
<button class="btn btn-primary">儲存並管理規格</button><a href="products.php">返回商品列表</a></form>
<?php adminEnd();
