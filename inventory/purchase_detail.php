<?php
require __DIR__.'/../includes/inventory.php';
$p=requiredRecord('SELECT p.*,s.name FROM PurchaseOrders p JOIN Suppliers s ON p.supplier_id=s.supplier_id WHERE purchase_id=?',param('id'));
$id=$p['purchase_id'];
confirmMovement($id,true);
adminHeader('採購單 #'.$id,'purchases');
$draft=$p['status']==='DRAFT';
?>
<div class="tools"><a href="purchases.php">← 採購列表</a><?=h($p['name'])?> · <?=$p['created_at']?> · <?=$draft?'待入庫':'已入庫'?></div>
<?php
warehouseTable(['商品','料號','規格','數量','單位成本','小計'],rows('SELECT i.*,s.sku_code,s.spec_data,p.name,i.quantity*i.unit_cost subtotal FROM PurchaseOrderItems i JOIN ProductSKUs s ON s.sku_id=i.sku_id JOIN Products p ON p.product_id=s.product_id WHERE purchase_id=?',[$id]),
 fn($r)=>[h($r['name']),h($r['sku_code']),h(skuLabel($r)),$r['quantity'],money($r['unit_cost']),money($r['subtotal'])]);
echo '<h2 class="mt-3">總成本 '.money($p['total_cost']).'</h2>';
if($draft) warehouseConfirm('receive','已核對數量與成本，確認入庫');
adminEnd();
