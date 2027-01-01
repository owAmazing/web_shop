<?php
require __DIR__.'/../includes/admin.php';
require __DIR__.'/../includes/orders.php';
$id = param('id');
if (!ctype_digit($id)) { http_response_code(404); exit('找不到訂單。'); }
saveAdmin(function($db) use ($id,$admin) {
    $action = postField('action');
    ensureAdminInput(in_array($action,['approve','reject'],true),'無效的收款操作。');
    $sql = $action==='approve'
        ? "UPDATE Orders SET status='PAID',paid_at=NOW(),confirmed_by=?"
        : "UPDATE Orders SET status='PENDING',submitted_at=NULL";
    $args = $action==='approve' ? [$admin['user_id']] : [];
    $db->execute_query($sql." WHERE order_id=? AND status='REVIEW' AND submitted_at=?",
        [...$args,$id,postField('submitted')]);
    ensureAdminInput($db->affected_rows===1,'此筆付款已處理或已重新提交，請確認目前狀態。');
    return 'order_detail.php?id='.$id;
});
$o = requiredRecord('SELECT o.*,u.email,a.name reviewer FROM Orders o JOIN Users u ON u.user_id=o.user_id
    LEFT JOIN Users a ON a.user_id=o.confirmed_by WHERE o.order_id=?',$id);
$lines = rows('SELECT i.*,s.sku_code,i.quantity*i.unit_price subtotal FROM OrderItems i
    JOIN ProductSKUs s ON s.sku_id=i.sku_id WHERE i.order_id=? ORDER BY i.order_item_id',[$id]);
adminHeader('訂單 #'.$o['order_id'],'orders');
?>
<div class="tools"><a href="orders.php">← 訂單管理</a><?=ORDER_STATUS[$o['status']]?> · <?=h($o['created_at'])?></div>
<section class="card card-body mb-3">
<h2><?=h($o['recipient_name'])?>　<?=h($o['recipient_phone'])?></h2>
<p>會員信箱　<?=h($o['email'])?></p>
<p><?=h($o['shipping_method'])?> · <?=h($o['shipping_address'])?></p>
<strong><?=h($o['payment_method'])?> · <?=money($o['total_amount'])?></strong>
<?php if ($o['submitted_at']): ?><div>提交模擬付款　<?=h($o['submitted_at'])?></div><?php endif ?>
<?php if ($o['paid_at']): ?><div>確認收款　<?=h($o['paid_at'])?> · <?=h($o['reviewer'])?></div><?php endif ?>
<?php if ($o['completed_at']): ?><div>確認收貨　<?=h($o['completed_at'])?></div><?php endif ?>
</section>
<div class="card table-responsive mb-3"><table class="table"><thead><tr>
<th>商品</th><th>規格</th><th>單價</th><th>數量</th><th>小計</th></tr></thead><tbody>
<?php foreach ($lines as $line): ?>
<tr><td><?=h($line['product_name'])?></td><td><?=h(skuLabel($line))?></td><td><?=money($line['unit_price'])?></td>
<td><?=$line['quantity']?></td><td><?=money($line['subtotal'])?></td></tr>
<?php endforeach ?>
</tbody></table></div>
<?php if ($o['status']==='REVIEW'): ?>
<p>此為模擬付款，沒有實際金流。確認後倉儲即可出貨，退回後會員可重新提交或取消。</p>
<form method="post" class="tools"><?=csrfField()?>
<input type="hidden" name="submitted" value="<?=h($o['submitted_at'])?>">
<button name="action" value="approve" class="btn btn-primary">確認模擬收款 <?=money($o['total_amount'])?></button>
<button name="action" value="reject" class="btn">退回待付款</button>
</form>
<?php endif; adminEnd(); ?>
