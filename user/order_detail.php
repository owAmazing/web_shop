<?php
require __DIR__.'/../includes/functions.php';
require __DIR__.'/../includes/orders.php';
$sectionPath = 'user/orders.php';
$member = requireRole('CUSTOMER',$sectionPath);
$id = param('id');
$order = ctype_digit($id) ? (rows('SELECT * FROM Orders WHERE order_id=? AND user_id=?',[$id,$member['user_id']])[0] ?? null) : null;
if (!$order) {
    http_response_code(404);
    exit('找不到訂單。');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    if (postField('confirm') !== 'yes') {
        http_response_code(400);
        exit('請確認訂單操作。');
    }
    try {
        $_SESSION['order_notice'][$id] = customerOrderAction($order['order_id'],$member['user_id'],postField('action'));
    } catch (DomainException $e) {
        $_SESSION['order_notice'][$id] = $e->getMessage();
    } catch (mysqli_sql_exception $e) {
        error_log('Order action error '.$e->getCode());
        $_SESSION['order_notice'][$id] = '處理時發生錯誤，請確認訂單狀態。';
    }
    goToPage('order_detail.php?id='.$order['order_id']);
}
$notice = $_SESSION['order_notice'][$id] ?? '';
unset($_SESSION['order_notice'][$id]);
$lines = rows('SELECT i.*,s.sku_code,i.quantity*i.unit_price subtotal FROM OrderItems i
 JOIN ProductSKUs s ON s.sku_id=i.sku_id WHERE i.order_id=? ORDER BY i.order_item_id',[$order['order_id']]);
$title = '訂單明細';
require __DIR__.'/../includes/header.php';
?>
<div class="receipt">
<a href="user/orders.php">← 我的訂單</a>
<h1>訂單 #<?=$order['order_id']?></h1>
<?php if ($notice): ?><p class="cart-note" role="status"><?=h($notice)?></p><?php endif ?>
<p><?=ORDER_STATUS[$order['status']]?> · <?=h($order['created_at'])?></p>
<section>
<h3>收件資訊</h3>
<p><?=h($order['recipient_name'])?>　<?=h($order['recipient_phone'])?><br><?=h($order['shipping_address'])?></p>
<?=h($order['shipping_method'])?> · <?=h($order['payment_method'])?>
</section>
<?php foreach ($lines as $line): ?>
<section>
<h3><?=h($line['product_name'])?></h3>
<?=h(skuLabel($line))?>　<?=money($line['unit_price'])?> × <?=$line['quantity']?>　<strong><?=money($line['subtotal'])?></strong>
</section>
<?php endforeach ?>
<section>訂單合計　<strong><?=money($order['total_amount'])?></strong></section>
<?php if ($order['status']==='PENDING'): ?>
<form method="post" action="user/order_detail.php?id=<?=$order['order_id']?>">
<?=csrfField()?><input type="hidden" name="action" value="pay">
<p>模擬<?=h($order['payment_method'])?>，不會實際扣款。送出後須等待管理員確認，期間無法取消。</p>
<button name="confirm" value="yes">提交模擬付款 · <?=money($order['total_amount'])?></button>
</form>
<details class="cancel-order">
<summary>取消訂單</summary>
<form method="post" action="user/order_detail.php?id=<?=$order['order_id']?>">
<?=csrfField()?>
<input type="hidden" name="action" value="cancel">
<p>取消後會釋放所有預留商品，訂單無法復原。</p>
<button name="confirm" value="yes">確認取消整筆訂單</button>
</form>
</details>
<?php elseif ($order['status']==='REVIEW'): ?>
<p>已於 <?=h($order['submitted_at'])?> 提交模擬付款，等待管理員確認。</p>
<?php elseif ($order['status']==='PAID'): ?>
<p>已確認模擬收款，等待倉儲出貨。</p>
<?php elseif ($order['status']==='SHIPPED'): ?>
<form method="post" action="user/order_detail.php?id=<?=$order['order_id']?>">
<?=csrfField()?><input type="hidden" name="action" value="receive">
<p>請收到並核對商品後再完成訂單。</p>
<button name="confirm" value="yes">確認已收貨，完成訂單</button>
</form>
<?php elseif ($order['status']==='COMPLETED' && $order['completed_at']): ?>
<p>收貨時間 <?=h($order['completed_at'])?></p>
<?php endif ?>
<a class="button" href="category.php">繼續購物</a>
</div>
<?php require __DIR__.'/../includes/footer.php';
