<?php
require __DIR__.'/../includes/admin.php';
$p=requiredRecord('SELECT * FROM Products WHERE product_id=?',param('id'));
$id=$p['product_id'];
$list=array_column(rows('SELECT * FROM ProductSKUs WHERE product_id=? ORDER BY sku_id',[$id]),null,'sku_id');
$key=param('sku');
if($key!=='' && !isset($list[$key])) { http_response_code(404); exit('找不到規格。'); }
$sku=$list[$key]??['sku_code'=>'','price'=>'','cost_price'=>'','spec_data'=>'{}','stock_quantity'=>0];
saveAdmin(function($db) use($id,$key){
    $code=adminText('sku_code',50);
    $spec=trim(postField('spec_data')) ?: '{}';
    $data=json_decode($spec);
    ensureAdminInput(is_object($data),'規格請使用 JSON 物件，例如 {"包裝":"250g"}。');
    foreach($data as $k=>$v) ensureAdminInput(trim($k)!=='' && is_scalar($v),'規格名稱不可空白，值請使用文字或數字。');
    $args=[$code,$spec];
    foreach(['price','cost_price'] as $field){
        ensureAdminInput(preg_match('/^[0-9]{1,8}([.][0-9]{1,2})?$/D',postField($field)),'價格須為非負數，最多兩位小數。');
        $args[]=postField($field);
    }
    if($key===''){
        $stock=filter_var(postField('stock_quantity'),FILTER_VALIDATE_INT);
        ensureAdminInput($stock!==false && $stock>=0 && $stock<=2147483647,'初始庫存須為非負整數。');
        $db->execute_query('INSERT INTO ProductSKUs(sku_code,spec_data,price,cost_price,product_id,stock_quantity) VALUES(?,?,?,?,?,?)',[...$args,$id,$stock]);
    } else {
        $db->execute_query('UPDATE ProductSKUs SET sku_code=?,spec_data=?,price=?,cost_price=? WHERE product_id=? AND sku_id=?',[...$args,$id,$key]);
    }
    return 'product_skus.php?id='.$id;
});
adminHeader($p['name'].' · 規格管理','products');
?>
<div class="tools"><a href="products.php">← 商品列表與上下架</a><a href="product_form.php?id=<?=$id?>">編輯商品</a></div>
<div class="card table-responsive mb-4"><table class="table"><thead><tr><th>SKU</th><th>規格</th><th>售價</th><th>成本</th><th>庫存 / 預留</th><th></th></tr></thead><tbody>
<?php foreach($list as $k=>$item): ?>
<tr><td><?=h($item['sku_code'])?></td><td><?=h(skuLabel($item))?></td><td><?=money($item['price'])?></td><td><?=money($item['cost_price'])?></td><td><?=$item['stock_quantity']?> / <?=$item['reserved_quantity']?></td><td><a href="?id=<?=$id?>&amp;sku=<?=$k?>">編輯</a></td></tr>
<?php endforeach ?></tbody></table></div>
<form method="post" class="card editor"><?=csrfField()?>
<h2><?=$key?'編輯':'新增'?>規格</h2>
<?php foreach(['sku_code'=>'SKU 代碼','spec_data'=>'規格 JSON，例如 {"包裝":"250g"}','price'=>'售價','cost_price'=>'成本價','stock_quantity'=>'初始庫存'] as $field=>$label):
if($key && $field==='stock_quantity') continue; ?>
<label><?=h($label)?><input class="form-control" required name="<?=$field?>" value="<?=h($error?postField($field):$sku[$field])?>"></label>
<?php endforeach ?>
<button class="btn btn-primary">儲存規格</button>
<?php if($key): ?><a href="?id=<?=$id?>">返回新增規格</a><?php endif ?>
</form>
<?php adminEnd();
