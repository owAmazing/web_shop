<?php
require __DIR__.'/../includes/admin.php';
adminHeader('營運總覽','index');
$counts = rows("SELECT (SELECT COUNT(*) FROM Products WHERE status='ON_SHELF') listed,
 (SELECT COUNT(*) FROM Products WHERE status='OFF_SHELF') drafts,
 (SELECT COUNT(*) FROM Users) members,(SELECT COUNT(*) FROM Orders WHERE status='PENDING') pending,
 (SELECT COUNT(*) FROM Orders WHERE status='REVIEW') review")[0];
?>
<div class="stats">
<a class="card card-body" href="orders.php?status=REVIEW">待確認收款<strong><?=$counts['review']?></strong></a>
<?php foreach(['listed'=>'上架商品','drafts'=>'下架商品','members'=>'帳號總數','pending'=>'待付款訂單'] as $key=>$label): ?>
<div class="card card-body"><?=$label?><strong><?=$counts[$key]?></strong></div>
<?php endforeach ?>
</div>
<div class="tools"><a class="btn btn-primary" href="product_form.php">＋ 新增商品</a><a class="btn" href="categories.php">管理分類</a></div>
<h2>上架商品中可售量最低的 10 個規格</h2>
<div class="card table-responsive"><table class="table"><thead><tr><th>商品</th><th>SKU</th><th>庫存</th><th>預留</th><th>可售</th></tr></thead><tbody>
<?php foreach(rows("SELECT p.name,s.* FROM Products p JOIN ProductSKUs s ON s.product_id=p.product_id WHERE p.status='ON_SHELF' ORDER BY stock_quantity-reserved_quantity,sku_id LIMIT 10") as $r): ?>
<tr><td><a href="product_skus.php?id=<?=$r['product_id']?>"><?=h($r['name'])?></a></td><td><?=h($r['sku_code'])?></td><td><?=$r['stock_quantity']?></td><td><?=$r['reserved_quantity']?></td><td><?=$r['stock_quantity']-$r['reserved_quantity']?></td></tr>
<?php endforeach ?></tbody></table></div>
<?php adminEnd();
