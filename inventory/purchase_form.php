<?php
require __DIR__.'/../includes/inventory.php';
$suppliers=array_column(rows('SELECT supplier_id,name FROM Suppliers ORDER BY name'),'name','supplier_id');
$supplier=$_SERVER['REQUEST_METHOD']==='POST'?postField('supplier'):param('supplier');
saveAdmin(function($db) use($supplier,$suppliers){
    ensureAdminInput(isset($suppliers[$supplier]),'請選擇供應商。');
    $qty=$_POST['qty']??[];
    $cost=$_POST['cost']??[];
    ensureAdminInput(is_array($qty) && is_array($cost) && count($qty)<=200,'每張採購單最多 200 個規格。');
    $total=0;
    $lines=[];
    foreach($qty as $id=>$value){
        if($value==='') continue;
        $price=$cost[$id]??null;
        ensureAdminInput(is_int($id) && $id>0 && is_string($value) && preg_match('/^[1-9][0-9]{0,9}$/D',$value)
            && $value<=2147483647 && is_string($price) && preg_match('/^[0-9]{1,8}([.][0-9]{1,2})?$/D',$price),'請確認數量為正整數，成本為非負數且最多兩位小數。');
        ensureAdminInput(rows('SELECT s.sku_id FROM ProductSKUs s JOIN Products p ON p.product_id=s.product_id
            WHERE s.sku_id=? AND p.supplier_id=? FOR UPDATE',[$id,$supplier]),'商品不屬於此供應商，請重新選擇。');
        $total+=(int)round($price*100)*(int)$value;
        ensureAdminInput($total<=9999999999,'採購總額超出上限，請拆單。');
        $lines[]=[$id,$value,$price];
    }
    ensureAdminInput($lines,'請至少加入一個規格並輸入數量。');
    $db->execute_query('INSERT INTO PurchaseOrders(supplier_id,total_cost) VALUES(?,?)',[$supplier,number_format($total/100,2,'.','')]);
    $purchase=$db->insert_id;
    foreach($lines as $line) $db->execute_query('INSERT INTO PurchaseOrderItems(purchase_id,sku_id,quantity,unit_cost) VALUES(?,?,?,?)',[$purchase,...$line]);
    return 'purchase_detail.php?id='.$purchase;
});
adminHeader('建立採購單','purchases');
?>
<form class="tools"><select class="form-select w-auto" name="supplier" required><option value="">選擇供應商</option>
<?php foreach($suppliers as $id=>$label): ?><option value="<?=$id?>" <?=$id==$supplier?'selected':''?>><?=h($label)?></option><?php endforeach ?>
</select><button class="btn">載入商品</button><a href="supplier_form.php">新增供應商</a></form>
<?php if(isset($suppliers[$supplier])):
$skus=rows('SELECT s.*,p.name FROM ProductSKUs s JOIN Products p ON p.product_id=s.product_id WHERE p.supplier_id=? ORDER BY p.name,s.sku_id',[$supplier]); ?>
<form method="post" id="purchase"><?=csrfField()?>
<input type="hidden" name="supplier" value="<?=h($supplier)?>">
<h2><?=h($suppliers[$supplier])?></h2>
<div class="tools"><input class="form-control" id="filter" placeholder="搜尋名稱、料號或規格"><span>填入數量即加入採購單，留空略過。</span></div>
<?php
warehouseTable(['商品','料號','規格','目前庫存','採購數量','單位成本'],$skus,function($r){
    $id=$r['sku_id'];
    $qty=is_string($_POST['qty'][$id]??null)?$_POST['qty'][$id]:'';
    $price=is_string($_POST['cost'][$id]??null)?$_POST['cost'][$id]:$r['cost_price'];
    return [h($r['name']),h($r['sku_code']),h(skuLabel($r)),$r['stock_quantity'],
        '<input aria-label="採購數量" class="form-control" type="number" min="1" name="qty['.$id.']" value="'.h($qty).'">',
        '<input aria-label="單位成本" class="form-control" type="number" min="0" step="0.01" name="cost['.$id.']" value="'.h($price).'">'];
});
?>
<div class="tools mt-3"><output id="summary"></output><button class="btn btn-primary" disabled>建立草稿</button></div>
</form><script src="../assets/js/purchase.js"></script>
<?php endif; adminEnd();
