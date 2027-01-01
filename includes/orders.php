<?php
const ORDER_STATUS = ['PENDING'=>'待付款','REVIEW'=>'待確認收款','PAID'=>'已付款','SHIPPED'=>'已出貨','COMPLETED'=>'已完成','CANCELLED'=>'已取消'];

function customerOrderAction($id,$userId,$action) {
    global $link;
    if ($action === 'cancel') {
        cancelPendingOrder($id,$userId);
        return '已取消訂單，並釋放預留庫存。';
    }
    if ($action === 'pay') {
        $link->execute_query("UPDATE Orders SET status='REVIEW',submitted_at=NOW(6)
            WHERE order_id=? AND user_id=? AND status='PENDING'",[$id,$userId]);
        $notice = '已提交模擬付款，等待管理員確認。沒有實際扣款。';
    } elseif ($action === 'receive') {
        $link->execute_query("UPDATE Orders SET status='COMPLETED',completed_at=NOW()
            WHERE order_id=? AND user_id=? AND status='SHIPPED'",[$id,$userId]);
        $notice = '已確認收貨，訂單完成。';
    } else {
        throw new DomainException('無效的訂單操作。');
    }
    if ($link->affected_rows !== 1) throw new DomainException('訂單狀態已變更，請重新確認。');
    return $notice;
}

function cancelPendingOrder($id,$userId) {
    global $link;
    $link->begin_transaction();
    try {
        // Only the request that changes PENDING to CANCELLED can release stock.
        $link->execute_query("UPDATE Orders SET status='CANCELLED'
            WHERE order_id=? AND user_id=? AND status='PENDING'",[$id,$userId]);
        if ($link->affected_rows !== 1) throw new DomainException('訂單狀態已變更，無法取消。');
        $lines = rows('SELECT sku_id,quantity FROM OrderItems WHERE order_id=? ORDER BY sku_id FOR UPDATE',[$id]);
        if (!$lines) throw new DomainException('訂單缺少明細，請聯絡管理員。');
        foreach ($lines as $line) {
            $link->execute_query('UPDATE ProductSKUs SET reserved_quantity=reserved_quantity-?
                WHERE sku_id=? AND reserved_quantity>=?',[$line['quantity'],$line['sku_id'],$line['quantity']]);
            if ($link->affected_rows !== 1) throw new DomainException('預留庫存異常，未取消訂單，請聯絡管理員。');
        }
        $link->commit();
    } catch (Throwable $e) {
        $link->rollback();
        throw $e;
    }
}

function checkoutSnapshot($items) {
    return array_map(fn($item)=>[$item['sku_id'],$item['quantity'],$item['price'],$item['name'],$item['spec_data']],$items);
}

function placeOrder($userId,$form,$ticket) {
    global $link;
    $checkout = $_SESSION['checkout'] ?? null;
    if (!$checkout || $checkout['user'] !== $userId || !hash_equals($checkout['ticket'],$ticket)) {
        throw new DomainException('此結帳頁已失效，請確認購物車與我的訂單。');
    }
    withMemberCart($userId,function($cartId) use ($link,$userId,$checkout,$form,&$orderId) {
        $quantities = array_column(rows('SELECT sku_id,quantity FROM CartItems WHERE cart_id=? FOR UPDATE',[$cartId]),'quantity','sku_id');
        $items = cartProducts($quantities,true);
        if (!$items || checkoutSnapshot($items) !== $checkout['items'] || array_filter(array_column($items,'issue'))) {
            throw new DomainException('購物車、價格或庫存已變更，請重新確認。');
        }
        $cents = array_sum(array_column($items,'subtotal'));
        if ($cents > 9999999999) throw new DomainException('金額超出訂單上限，請分批下單。');
        $link->execute_query("INSERT INTO Orders(user_id,total_amount,recipient_name,recipient_phone,
            shipping_address,shipping_method,payment_method,status) VALUES(?,?,?,?,?,?,?,'PENDING')",
            [$userId,number_format($cents/100,2,'.',''),$form['recipient'],$form['phone'],
            $form['zip'].' '.$form['address'],$form['shipping'],$form['payment']]);
        $orderId = $link->insert_id;
        foreach ($items as $sku=>$item) {
            $qty = $item['quantity'];
            $link->execute_query('UPDATE ProductSKUs SET reserved_quantity=reserved_quantity+?
                WHERE sku_id=? AND stock_quantity-reserved_quantity>=?',[$qty,$sku,$qty]);
            if ($link->affected_rows !== 1) throw new DomainException('可售庫存不足，請重新確認。');
            $link->execute_query('INSERT INTO OrderItems(order_id,sku_id,product_name,spec_data,quantity,unit_price)
                VALUES(?,?,?,?,?,?)',[$orderId,$sku,$item['name'],$item['spec_data'],$qty,$item['price']]);
        }
        $link->execute_query('DELETE FROM CartItems WHERE cart_id=?',[$cartId]);
    });
    return $orderId;
}
