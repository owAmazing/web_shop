<?php
require __DIR__.'/functions.php';
$home = $home ?? false;
$search = $search ?? false;
if ($category !== '' && !isset($categories[$category])) missing('分類');
$title = $search ? ($q === '' ? '搜尋商品' : '搜尋「'.$q.'」') : ($categories[$category] ?? '全部商品');
$where = ["p.status='ON_SHELF'"];
$args = [];
if ($category !== '') {
    $ids = array_merge([$category], array_keys(iterator_to_array(branches($category))));
    $where[] = 'p.category_id IN ('.implode(',',array_map('intval',$ids)).')';
}
if ($q !== '') {
    $where[] = '(LOCATE(?,p.name)>0 OR LOCATE(?,p.description)>0)';
    $args = [$q,$q];
}
$error = '';
foreach (['min'=>'>=', 'max'=>'<='] as $key=>$op) {
    if (param($key) === '') continue;
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/',param($key))) $error = '請輸入有效的非負價格。';
    $where[] = "s.price $op ?";
    $args[] = param($key);
}
if (param('min') !== '' && param('max') !== '' && param('min') > param('max')) $error = '最低價不能高於最高價。';
if (param('spec') !== '') {
    $where[] = 'LOCATE(?,s.spec_data)>0';
    $args[] = param('spec');
}
$from = ' FROM Products p JOIN ProductSKUs s ON p.product_id=s.product_id WHERE '.implode(' AND ',$where);
$total = $error ? 0 : rows('SELECT COUNT(DISTINCT p.product_id) n'.$from,$args)[0]['n'];
$pages = (int)ceil($total/8);
$page = max(1,min($pages,(int)param('page')));
$sort = ['new'=>'最新上架','asc'=>'價格低到高','desc'=>'價格高到低'];
$order = ['asc'=>'low ASC,','desc'=>'low DESC,'][param('sort')] ?? '';
$items = !$total ? [] : rows("SELECT p.product_id,p.name,p.category_id,p.created_at,
 MIN(s.price) low, MAX(s.price) high, COUNT(*) variants, SUM(s.stock_quantity-s.reserved_quantity) available,
 SUBSTRING_INDEX(GROUP_CONCAT(s.sku_id ORDER BY s.price,s.sku_id),',',1) first_sku,
 (SELECT image_url FROM ProductImages i WHERE i.product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) photo
 $from GROUP BY p.product_id,p.name,p.category_id,p.created_at ORDER BY $order p.created_at DESC,p.product_id DESC LIMIT 8 OFFSET ".(($page-1)*8),$args);
require __DIR__.'/header.php';
if ($home):
$hot = rows("SELECT p.product_id,p.name FROM Products p JOIN ProductSKUs s ON p.product_id=s.product_id
 JOIN OrderItems i ON i.sku_id=s.sku_id JOIN Orders o ON o.order_id=i.order_id
 WHERE p.status='ON_SHELF' AND o.status IN ('PAID','SHIPPED','COMPLETED')
 GROUP BY p.product_id,p.name ORDER BY SUM(i.quantity) DESC LIMIT 4");
?>
<section class="hero">
<?php foreach ([['hero-img-1.png','把新鮮，帶上桌','水果'],['baner-1.png','一口清脆好滋味','蘋果']] as $i=>[$file,$headline,$keyword]): ?>
<div class="slide" <?=$i?'hidden':''?>>
<div><b>日日鮮市　/　產地選物</b><h1><?=$headline?></h1>
<a class="button" href="<?=$i?'search.php?q=蘋果':'category.php'?>"><?=$i?'探索蘋果':'瀏覽全部商品'?>　→</a></div>
<img alt="" src="<?=$imgRoot.$file?>">
</div>
<?php endforeach ?>
<button id="next" aria-label="切換橫幅">→</button>
</section>
<div class="picks"><?=$hot?'熱銷商品':'本日推薦'?>
<?php foreach ($hot ?: array_slice($items,0,4) as $pick): ?>
<a href="product.php?id=<?=$pick['product_id']?>"><?=h($pick['name'])?></a>
<?php endforeach ?>
</div>
<?php endif ?>
<h2><?=h($title)?> <small>共 <?=$total?> 件</small></h2>
<form class="filters" action="<?=$search?'search':'category'?>.php">
<?php if ($q!==''): ?><input type="hidden" name="q" value="<?=h($q)?>"><?php endif ?>
<select name="id" aria-label="分類"><option value="">全部分類</option>
<?php foreach(branches(0) as $id=>$label): ?>
<option value="<?=$id?>" <?=(string)$id===$category?'selected':''?>><?=h($label)?></option>
<?php endforeach ?>
</select>
<?php foreach(['min'=>'最低價','max'=>'最高價','spec'=>'規格（如 250g）'] as $key=>$label): ?>
<input name="<?=$key?>" aria-label="<?=$label?>" placeholder="<?=$label?>" value="<?=h(param($key))?>">
<?php endforeach ?>
<select name="sort" aria-label="排序">
<?php foreach($sort as $key=>$label): ?>
<option value="<?=$key?>" <?=param('sort')===$key?'selected':''?>><?=$label?></option>
<?php endforeach ?>
</select><button>套用篩選</button><a href="<?=$search?'search.php?q='.urlencode($q):'category.php'?>">重設</a>
</form>
<?php if (!$items): ?><p><?= $error ?: '找不到符合條件的商品，請更換關鍵字或放寬篩選條件。' ?></p><?php endif ?>
<div class="grid">
<?php foreach($items as $p): ?>
<a class="card" href="product.php?id=<?=$p['product_id']?>&amp;sku=<?=$p['first_sku']?>">
<div><img src="<?=h($p['photo'] ?: $fallback)?>" alt=""></div>
<small><?=h($categories[$p['category_id']])?>　·　<?=$p['variants']?> 種規格</small>
<h3><?=h($p['name'])?></h3>
<strong><?=money($p['low'])?><?=$p['low']!=$p['high']?' 起':''?></strong>
<?=$p['available']?'':'已售完'?></a>
<?php endforeach ?>
</div>
<div class="pages">
<?php for($i=max(1,$page-3);$i<=min($pages,$page+3) && $pages>1;$i++): ?>
<a <?=$page===$i?'aria-current="page"':''?> href="?<?=h(http_build_query(['page'=>$i]+$_GET))?>"><?=$i?></a>
<?php endfor ?>
</div>
<?php require __DIR__.'/footer.php';
