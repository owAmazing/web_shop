<?php
require __DIR__.'/../includes/admin.php';
saveAdmin(function($db){
    $id=postField('id');
    $status=postField('status');
    ensureAdminInput(in_array($status,['ON_SHELF','OFF_SHELF'],true) && ctype_digit($id),'商品或狀態無效。');
    if($status==='ON_SHELF') ensureAdminInput(rows('SELECT sku_id FROM ProductSKUs WHERE product_id=? LIMIT 1',[$id]),'請先新增商品規格再上架。');
    $db->execute_query('UPDATE Products SET status=? WHERE product_id=?',[$status,$id]);
    return 'products.php?q='.rawurlencode(param('q'));
});
adminHeader('商品管理','products');
$list=rows('SELECT p.*,c.name category,(SELECT COUNT(*) FROM ProductSKUs WHERE product_id=p.product_id) variants,
 (SELECT image_url FROM ProductImages WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) photo
 FROM Products p JOIN Categories c ON c.category_id=p.category_id WHERE LOCATE(?,p.name)>0 ORDER BY product_id DESC',[$q]);
?>
<form class="tools"><input class="form-control" name="q" value="<?=h($q)?>" placeholder="搜尋商品名稱"><button class="btn">搜尋</button>
<a class="btn btn-primary" href="product_form.php">＋ 新增商品</a></form>
<div class="card table-responsive"><table class="table"><thead><tr><th>商品</th><th>分類</th><th>規格</th><th>狀態</th><th>操作</th></tr></thead><tbody>
<?php foreach($list as $p): $on=$p['status']==='ON_SHELF'; ?>
<tr><td><img alt="" src="../<?=h($p['photo'] ?: $fallback)?>"> <?=h($p['name'])?></td><td><?=h($p['category'])?></td>
<td><a href="product_skus.php?id=<?=$p['product_id']?>"><?=$p['variants']?> 個規格 · 管理</a></td>
<td><?=$on?'已上架':'已下架'?></td><td><form method="post"><?=csrfField()?>
<input type="hidden" name="id" value="<?=$p['product_id']?>">
<a class="btn btn-sm" href="product_form.php?id=<?=$p['product_id']?>">編輯</a>
<button class="btn btn-sm" name="status" value="<?=$on?'OFF_SHELF':'ON_SHELF'?>"><?=$on?'下架':'上架'?></button></form></td></tr>
<?php endforeach ?></tbody></table><?php if(!$list): ?><p class="p-3">沒有符合的商品。</p><?php endif ?></div>
<?php adminEnd();
