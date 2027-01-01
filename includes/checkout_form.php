<?php
$_SESSION['checkout'] = ['user'=>$customer['user_id'],'items'=>checkoutSnapshot($items),'ticket'=>bin2hex(random_bytes(24))];
?>
<form class="checkout" action="checkout.php" method="post">
<?=csrfField()?>
<input type="hidden" name="ticket" value="<?=$_SESSION['checkout']['ticket']?>">
<?php if ($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<?php foreach ($fields as $key=>$label): ?>
<label><?=$label?><input name="<?=$key?>" value="<?=h($form[$key])?>" required
 autocomplete="<?=['recipient'=>'name','phone'=>'tel','zip'=>'postal-code','address'=>'street-address'][$key]?>"
 maxlength="<?=['recipient'=>100,'phone'=>10,'zip'=>6,'address'=>248][$key]?>"></label>
<?php endforeach ?>
<?php foreach (['shipping'=>$shipping,'payment'=>$payments] as $key=>$options): ?>
<label><?=$key==='shipping'?'配送方式':'付款方式'?>
<select name="<?=$key?>" required><option value="">請選擇</option>
<?php foreach ($options as $option): ?><option <?=$form[$key]===$option?'selected':''?>><?=h($option)?></option><?php endforeach ?>
</select></label>
<?php endforeach ?>
<p>本次免運。下單後會保留庫存，請至訂單明細提交模擬付款。兩種付款方式都不會實際扣款。</p>
<button>確認送出訂單</button>
</form>
<p><a href="cart.php">返回修改購物車</a></p>
