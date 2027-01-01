<?php
require_once __DIR__.'/includes/functions.php';
$customer = currentUser();
if ($customer && $_SESSION['role'] !== 'CUSTOMER') {
    http_response_code(403);
    exit('請使用消費者身分購物。<a href="switch_role.php">查看身分</a>');
}
if (empty($preview) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    $action = postField('action');
    $sku = filter_var(postField('sku'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $qty = filter_var(postField('qty'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]);
    try {
        $messages = ['add'=>'已加入購物車。','update'=>'已更新數量。','remove'=>'已移除商品。'];
        if (!$sku || !isset($messages[$action]) || (!$qty && $action !== 'remove')) {
            throw new DomainException('請選擇商品規格並輸入正整數數量。');
        }
        changeCart($action,$sku,$qty);
        $_SESSION['cart_notice'] = $messages[$action];
        if ($action==='add' && postField('buy')==='1') goToPage('checkout.php');
    } catch (DomainException $e) {
        $_SESSION['cart_notice'] = $e->getMessage();
    }
    goToPage('cart.php');
}
$preview = $preview ?? false;
$quantities = cartQuantities();
$items = cartProducts($quantities);
$notice = $_SESSION['cart_notice'] ?? '';
unset($_SESSION['cart_notice']);
if (!$customer && count($items) !== count($quantities)) {
    $_SESSION['guest_cart'] = array_intersect_key($quantities,$items);
    $notice = '已移除不存在的商品規格。';
}
$ready = $items && !array_filter(array_column($items,'issue'));
$preview = $preview && $ready;
$title = $preview ? '結帳前確認' : '購物車';
$total = 0;
require __DIR__.'/includes/header.php';
?>
<h1><?=$title?></h1>
<?php if ($notice): ?><p role="status" class="cart-note"><?=h($notice)?></p><?php endif ?>
<?php if (!$items): ?>
<p>購物車還是空的。</p><a class="button" href="category.php">去逛逛</a>
<?php else: ?>
<div class="cart-layout">
<section>
<?php foreach ($items as $sku=>$item):
    if (!$item['issue']) $total += $item['subtotal'];
?>
<div class="cart-line">
<img alt="" src="<?=h($item['photo'] ?: $fallback)?>">
<div>
<h3><?php if ($item['status']==='ON_SHELF'): ?><a href="product.php?id=<?=$item['product_id']?>"><?=h($item['name'])?></a>
<?php else: ?><?=h($item['name'])?><?php endif ?></h3>
<div><?=h(skuLabel($item))?></div>
<small>單價 <?=money($item['price'])?> · 可售 <?=$item['available']?> 件</small>
<?php if ($item['issue']): ?><div role="alert"><?=$item['issue']?></div><?php endif ?>
</div>
<div>
<?php if ($preview): ?>數量 <?=$item['quantity']?>
<?php else: ?>
<form action="cart.php" method="post">
<?=csrfField()?>
<input type="hidden" name="sku" value="<?=$sku?>">
<?php if ($item['available'] && $item['status']==='ON_SHELF'): ?>
<input aria-label="<?=h($item['name'].' '.skuLabel($item))?> 數量" type="number" name="qty" min="1" max="<?=$item['available']?>" required value="<?=$item['quantity']?>">
<button name="action" value="update">更新</button>
<?php else: ?>數量 <?=$item['quantity']?><?php endif ?>
<button class="remove" name="action" value="remove" formnovalidate>移除</button>
</form>
<?php endif ?>
<small>小計</small> <strong><?=$item['issue']?'未計入':money($item['subtotal']/100)?></strong>
</div>
</div>
<?php endforeach ?>
</section>
<aside>
<h3>共 <?=count($items)?> 種規格 · <?=array_sum(array_column($items,'quantity'))?> 件</h3>
<p>商品合計　<strong><?=money($total/100)?></strong></p>
<?php if (!$ready): ?><p>請先調整或移除無法購買的商品。</p>
<?php elseif ($preview): ?>
<?php require __DIR__.'/includes/checkout_form.php'; ?>
<?php else: ?>
<a class="button" href="checkout.php">前往結帳</a>
<?php if (!$customer): ?><p><small>結帳前請先登入，登入後會合併會員購物車。</small></p><?php endif ?>
<?php endif ?>
<p><a href="category.php">繼續購物 →</a></p>
</aside>
</div>
<?php endif ?>
<?php require __DIR__.'/includes/footer.php';
