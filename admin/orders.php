<?php
require __DIR__.'/../includes/admin.php';
require __DIR__.'/../includes/orders.php';
$status = isset(ORDER_STATUS[param('status')]) ? param('status') : '';
$args = [$q,$q,$q,$q];
$sql = 'SELECT o.*,u.email FROM Orders o JOIN Users u ON u.user_id=o.user_id
    WHERE (LENGTH(?)=0 OR CAST(o.order_id AS CHAR)=? OR LOCATE(?,o.recipient_name)>0 OR LOCATE(?,u.email)>0)';
if ($status) {
    $sql .= ' AND o.status=?';
    $args[] = $status;
}
$orders = rows($sql." ORDER BY (o.status='REVIEW') DESC,o.order_id DESC",$args);
adminHeader('訂單管理','orders');
?>
<form class="tools">
<input class="form-control" name="q" value="<?=h($q)?>" placeholder="訂單編號、收件人或會員信箱">
<select class="form-select w-auto" name="status" aria-label="訂單狀態">
<?php foreach ([''=>'全部狀態']+ORDER_STATUS as $key=>$label): ?>
<option value="<?=$key?>" <?=$key===$status?'selected':''?>><?=$label?></option>
<?php endforeach ?>
</select>
<button class="btn btn-primary">查詢</button><a href="orders.php?status=REVIEW">待確認收款</a><a href="orders.php">全部</a>
</form>
<div class="card table-responsive"><table class="table"><thead><tr>
<th>訂單</th><th>下單時間</th><th>會員信箱</th><th>收件人</th><th>付款方式</th><th>總額</th><th>狀態</th>
</tr></thead><tbody>
<?php foreach ($orders as $o): ?>
<tr><td><a href="order_detail.php?id=<?=$o['order_id']?>">#<?=$o['order_id']?> · 查看明細</a></td>
<td><?=h($o['created_at'])?></td><td><?=h($o['email'])?></td><td><?=h($o['recipient_name'])?></td>
<td><?=h($o['payment_method'])?></td><td><?=money($o['total_amount'])?></td><td><?=ORDER_STATUS[$o['status']]?></td></tr>
<?php endforeach ?>
</tbody></table>
<?php if (!$orders): ?><p class="p-3">目前沒有符合條件的訂單。</p><?php endif ?>
</div>
<?php adminEnd(); ?>
