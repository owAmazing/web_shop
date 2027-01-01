<?php
require __DIR__.'/includes/functions.php';
$id = param('id');
if (!ctype_digit($id)) missing('商品');
$product = rows("SELECT * FROM Products WHERE product_id=? AND status='ON_SHELF'",[$id])[0] ?? null;
if (!$product) missing('商品');
$title = $product['name'];
$images = rows('SELECT image_url FROM ProductImages WHERE product_id=? ORDER BY sort_order,image_id',[$id]);
$skus = rows('SELECT sku_id,sku_code,spec_data,price,stock_quantity-reserved_quantity available FROM ProductSKUs WHERE product_id=? ORDER BY price,sku_id',[$id]);
$byId = array_column($skus,null,'sku_id');
$first = $byId[param('sku')] ?? $skus[0] ?? null;
require __DIR__.'/includes/header.php';
?>
<p><a href="category.php">全部商品</a>　/　<a href="category.php?id=<?=$product['category_id']?>"><?=h($categories[$product['category_id']])?></a></p>
<article>
<div>
<img id="photo" src="<?=h($images[0]['image_url'] ?? $fallback)?>" alt="<?=h($title)?>">
<?php if(count($images)>1): foreach ($images as $i=>$image): ?>
<button class="thumb"><img src="<?=h($image['image_url'])?>" alt="圖片 <?=$i+1?>"></button>
<?php endforeach; endif ?>
</div>
<section>
<h1><?=h($title)?></h1>
<p><?=nl2br(h($product['description']))?></p>
<?php if ($first): ?>
<strong id="price"><?=money($first['price'])?></strong>
<form action="cart.php" method="post">
<?=csrfField()?>
<input type="hidden" name="action" value="add">
<label>商品規格<select id="variant" name="sku">
<?php foreach($skus as $sku): ?>
<option value="<?=$sku['sku_id']?>" <?=$first['sku_id']===$sku['sku_id']?'selected':''?> data-price="<?=money($sku['price'])?>" data-stock="<?=$sku['available']?>"><?=h(skuLabel($sku))?><?=$sku['available']?'':'（售完）'?></option>
<?php endforeach ?>
</select></label>
<label>數量 <input id="qty" name="qty" type="number" min="1" required value="1" max="<?=$first['available']?>"></label>
<p id="stock" aria-live="polite">可售 <?=$first['available']?> 件</p>
<?php if (!$viewer || $_SESSION['role']==='CUSTOMER'): ?>
<button class="buy" <?=$first['available']?'':'disabled'?>>加入購物車</button>
<button class="buy" name="buy" value="1" <?=$first['available']?'':'disabled'?>>立即購買</button>
<?php else: ?><p>請使用消費者身分購物。</p><?php endif ?>
</form>
<?php else: ?><p>暫無可售規格</p><?php endif ?>
</section>
</article>
<?php require __DIR__.'/includes/footer.php';
