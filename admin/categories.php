<?php
require __DIR__.'/../includes/admin.php';
$id=param('id');
$row=$id==='' ? ['name'=>'','parent_id'=>null,'sort_order'=>0] : requiredRecord('SELECT * FROM Categories WHERE category_id=?',$id);
$exclude=$id==='' ? [] : [$id=>true]+iterator_to_array(branches($id));
saveAdmin(function($db) use($id){
    $name=adminText('name',100);
    $parent=postField('parent');
    $order=filter_var(postField('sort'),FILTER_VALIDATE_INT);
    ensureAdminInput($order!==false && abs($order)<=2147483647,'排序請輸入有效整數。');
    $parents=array_column(rows('SELECT category_id,parent_id FROM Categories FOR UPDATE'),'parent_id','category_id');
    $seen=[$id=>true];
    for($p=$parent;$p!=='' && $p!==null;$p=$parents[$p]){
        ensureAdminInput(array_key_exists($p,$parents) && !isset($seen[$p]),'上層分類無效或形成循環。');
        $seen[$p]=true;
    }
    $args=[$name,$parent===''?null:$parent,$order];
    if($id==='') $db->execute_query('INSERT INTO Categories(name,parent_id,sort_order) VALUES(?,?,?)',$args);
    else $db->execute_query('UPDATE Categories SET name=?,parent_id=?,sort_order=? WHERE category_id=?',[...$args,$id]);
    return 'categories.php';
});
adminHeader('分類管理','categories');
$sorts=array_column(rows('SELECT category_id,sort_order FROM Categories'),'sort_order','category_id');
?>
<form class="card editor" method="post">
<?=csrfField()?><h2><?=$id?'編輯':'新增'?>分類</h2>
<label>分類名稱<input class="form-control" name="name" required maxlength="100" value="<?=h($row['name'])?>"></label>
<label>上層分類<select class="form-select" name="parent"><option value="">主分類</option><?php categoryOptions($row['parent_id'],$exclude) ?></select></label>
<label>排序（小到大）<input class="form-control" type="number" name="sort" required value="<?=$row['sort_order']?>"></label>
<button class="btn btn-primary">儲存分類</button>
<?php if($id): ?><a href="categories.php">取消編輯</a><?php endif ?>
</form>
<div class="card table-responsive"><table class="table"><thead><tr><th>分類階層</th><th>排序</th><th></th></tr></thead><tbody>
<?php foreach(branches(0) as $key=>$label): ?>
<tr><td><?=h($label)?></td><td><?=$sorts[$key]?></td><td><a href="?id=<?=$key?>">編輯</a></td></tr>
<?php endforeach ?></tbody></table></div>
<?php adminEnd();
