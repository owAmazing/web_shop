<?php
require __DIR__.'/../includes/inventory.php';
adminHeader('庫存查詢','stock');
warehouseSearch('商品、料號或供應商');
$list=rows('SELECT s.*,p.name,v.name supplier FROM ProductSKUs s JOIN Products p ON s.product_id=p.product_id
 JOIN Suppliers v ON v.supplier_id=p.supplier_id WHERE LOCATE(?,p.name)>0 OR LOCATE(?,s.sku_code)>0 OR LOCATE(?,v.name)>0
 ORDER BY stock_quantity-reserved_quantity,sku_id',[$q,$q,$q]);
warehouseTable(['商品','料號','規格','供應商','最近成本','實體庫存','預留','可售'],$list,
    fn($r)=>[h($r['name']),h($r['sku_code']),h(skuLabel($r)),h($r['supplier']),money($r['cost_price']),$r['stock_quantity'],$r['reserved_quantity'],$r['stock_quantity']-$r['reserved_quantity']]);
adminEnd();
