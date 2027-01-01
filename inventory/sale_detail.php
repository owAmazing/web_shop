<?php
require __DIR__.'/../includes/inventory.php';
$order=requiredRecord("SELECT * FROM Orders WHERE order_id=? AND status IN ('PAID','SHIPPED','COMPLETED')",param('id'));
$id=$order['order_id'];
confirmMovement($id,false);
adminHeader('出貨明細 #'.$id,'sales');
?>
<div class="tools"><a href="sales.php">← 出貨列表</a><?=ORDER_STATUS[$order['status']]?> · <?=h($order['shipping_method'])?></div>
<section class="card card-body mb-4"><h2><?=h($order['recipient_name'])?>　<?=h($order['recipient_phone'])?></h2><?=h($order['shipping_address'])?></section>
<?php
warehouseTable(['商品','料號','規格','揀貨數量','單價','小計'],rows('SELECT i.*,s.sku_code,i.quantity*i.unit_price subtotal FROM OrderItems i JOIN ProductSKUs s ON s.sku_id=i.sku_id WHERE order_id=?',[$id]),
 fn($r)=>[h($r['product_name']),h($r['sku_code']),h(skuLabel($r)),$r['quantity'],money($r['unit_price']),money($r['subtotal'])]);
echo '<h2 class="mt-3">合計 '.money($order['total_amount']).'</h2>';
if($order['status']==='PAID') warehouseConfirm('ship','已核對揀貨明細，確認出貨');
adminEnd();
