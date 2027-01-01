<?php
require __DIR__.'/../includes/inventory.php';
adminHeader('倉儲總覽','index');
$counts=rows("SELECT (SELECT COUNT(*) FROM PurchaseOrders WHERE status='DRAFT') purchases,
 (SELECT COUNT(*) FROM Orders WHERE status='PAID') sales,
 (SELECT COUNT(*) FROM ProductSKUs WHERE stock_quantity=reserved_quantity) stock,
 (SELECT COUNT(*) FROM Suppliers) suppliers")[0];
?>
<div class="stats">
<?php foreach(['purchases'=>'待驗收入庫','sales'=>'已付款待出貨','stock'=>'可售量為零的規格','suppliers'=>'供應商'] as $key=>$label): ?>
<a class="card card-body" href="<?=$key?>.php"><?=$label?><strong><?=$counts[$key]?></strong></a>
<?php endforeach ?>
</div>
<div class="tools"><a class="btn btn-primary" href="purchase_form.php">＋ 建立採購單</a><a class="btn" href="sales.php">處理出貨</a></div>
<h2>待出貨訂單（最早下單優先）</h2>
<?php
warehouseTable(['訂單','下單時間','配送方式','金額'],rows("SELECT order_id,created_at,shipping_method,total_amount FROM Orders WHERE status='PAID' ORDER BY created_at,order_id LIMIT 10"),
    fn($r)=>['<a href="sale_detail.php?id='.$r['order_id'].'">#'.$r['order_id'].'</a>',$r['created_at'],h($r['shipping_method']),money($r['total_amount'])]);
adminEnd();
