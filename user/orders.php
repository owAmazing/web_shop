<?php
require __DIR__.'/../includes/functions.php';
require __DIR__.'/../includes/orders.php';
$sectionPath = 'user/orders.php';
$member = requireRole('CUSTOMER',$sectionPath);
$title = '我的訂單';
$status = isset(ORDER_STATUS[param('status')]) ? param('status') : '';
$orders = rows('SELECT order_id,status,total_amount,created_at FROM Orders WHERE user_id=?'
    .($status ? ' AND status=?' : '').' ORDER BY order_id DESC',
    $status ? [$member['user_id'],$status] : [$member['user_id']]);
require __DIR__.'/../includes/header.php';
?>
<div class="receipt"><h1>我的訂單</h1>
<nav class="order-filter" aria-label="訂單狀態">
<?php foreach ([''=>'全部'] + ORDER_STATUS as $key=>$label): ?>
<a href="user/orders.php?status=<?=$key?>" <?=$status===$key?'aria-current="page"':''?>><?=$label?></a>
<?php endforeach ?>
</nav>
<?php if (!$orders): ?><p><?=$status?'此狀態下沒有訂單。':'目前尚無訂單。'?></p><a class="button" href="category.php">去逛逛</a><?php endif ?>
<?php foreach ($orders as $order): ?>
<section>
<a href="user/order_detail.php?id=<?=$order['order_id']?>">訂單 #<?=$order['order_id']?>　<?=ORDER_STATUS[$order['status']]?>　查看明細 →</a>
<p><?=h($order['created_at'])?>　<strong><?=money($order['total_amount'])?></strong></p>
</section>
<?php endforeach ?>
</div>
<?php require __DIR__.'/../includes/footer.php';
