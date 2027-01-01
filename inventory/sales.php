<?php
require __DIR__.'/../includes/inventory.php';
adminHeader('銷貨出貨','sales');
$status=in_array(param('status'),['SHIPPED','COMPLETED'],true)?param('status'):'PAID';
?>
<div class="tools">
<?php foreach(['PAID'=>'已付款待出貨','SHIPPED'=>'已出貨','COMPLETED'=>'已完成'] as $key=>$label): ?>
<a class="btn <?=$status===$key?'btn-primary':''?>" href="?status=<?=$key?>"><?=$label?></a>
<?php endforeach ?></div>
<?php
warehouseTable(['訂單','時間','收件人','配送方式','金額'],rows('SELECT * FROM Orders WHERE status=? ORDER BY created_at,order_id',[$status]),
 fn($r)=>['<a href="sale_detail.php?id='.$r['order_id'].'">#'.$r['order_id'].' · 查看明細</a>',$r['created_at'],h($r['recipient_name']),h($r['shipping_method']),money($r['total_amount'])]);
adminEnd();
