<?php
require __DIR__.'/../includes/inventory.php';
adminHeader('採購入庫','purchases');
echo '<div class="tools"><a class="btn btn-primary" href="purchase_form.php">＋ 建立採購單</a></div>';
warehouseSearch('單號或供應商');
warehouseTable(['採購單','供應商','建立時間','總成本','狀態'],rows("SELECT p.*,s.name FROM PurchaseOrders p JOIN Suppliers s ON p.supplier_id=s.supplier_id
 WHERE LOCATE(?,s.name)>0 OR p.purchase_id=? ORDER BY p.status,p.purchase_id DESC",[$q,$q]),
 fn($r)=>['<a href="purchase_detail.php?id='.$r['purchase_id'].'">#'.$r['purchase_id'].' · 查看明細</a>',h($r['name']),$r['created_at'],money($r['total_cost']),$r['status']==='DRAFT'?'待入庫':'已入庫']);
adminEnd();
