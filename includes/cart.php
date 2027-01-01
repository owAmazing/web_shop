<?php
function skuLabel($sku) {
    $parts = [];
    foreach ((array)json_decode($sku['spec_data'] ?? '{}',true) as $key=>$value) {
        $parts[] = $key.' '.(is_scalar($value)?$value:json_encode($value,JSON_UNESCAPED_UNICODE));
    }
    return implode(' ／ ',$parts) ?: $sku['sku_code'];
}

function cartQuantities() {
    $user = currentUser();
    if (!$user) return $_SESSION['guest_cart'] ?? [];
    if ($_SESSION['role'] !== 'CUSTOMER') return [];
    return array_column(rows('SELECT i.sku_id,i.quantity FROM Carts c
        JOIN CartItems i ON i.cart_id=c.cart_id WHERE c.user_id=?',[$user['user_id']]),'quantity','sku_id');
}

function cartProducts($quantities, $lock = false) {
    if (!$quantities) return [];
    $marks = implode(',',array_fill(0,count($quantities),'?'));
    $items = rows("SELECT s.sku_id,s.sku_code,s.spec_data,s.price,s.stock_quantity-s.reserved_quantity available,
        p.product_id,p.name,p.status,
        (SELECT image_url FROM ProductImages WHERE product_id=p.product_id ORDER BY sort_order,image_id LIMIT 1) photo
        FROM ProductSKUs s JOIN Products p ON s.product_id=p.product_id WHERE s.sku_id IN ($marks)
        ORDER BY s.sku_id".($lock ? ' FOR UPDATE' : ''),array_keys($quantities));
    $result = [];
    foreach ($items as $item) {
        $id = $item['sku_id'];
        $qty = $quantities[$id];
        $item['quantity'] = $qty;
        $item['subtotal'] = (int)str_replace('.','',$item['price']) * $qty;
        $item['issue'] = match(true) {
            $item['status'] !== 'ON_SHELF' => '已下架，請移除',
            $item['available'] <= 0 => '已售完，請移除',
            $qty > $item['available'] => '庫存不足，請調整數量',
            default => ''
        };
        $result[$id] = $item;
    }
    return $result;
}

// Lock the member cart before reading or modifying its quantities.
function withMemberCart($userId, $operation) {
    global $link;
    $link->begin_transaction();
    try {
        $link->execute_query('INSERT INTO Carts(user_id) VALUES (?) ON DUPLICATE KEY UPDATE cart_id=LAST_INSERT_ID(cart_id)',[$userId]);
        $operation($link->insert_id);
        $link->commit();
    } catch (Throwable $e) {
        $link->rollback();
        throw $e;
    }
}

function mergeGuestCart($user) {
    global $link;
    $guest = $_SESSION['guest_cart'] ?? [];
    if (!$guest || !in_array('CUSTOMER',$user['roles'],true)) return;
    withMemberCart($user['user_id'],function($cartId) use ($link,$guest) {
        foreach ($guest as $sku=>$qty) {
            $link->execute_query('INSERT INTO CartItems(cart_id,sku_id,quantity)
                SELECT ?,s.sku_id,? FROM ProductSKUs s WHERE s.sku_id=?
                ON DUPLICATE KEY UPDATE quantity=LEAST(2147483647,quantity+VALUES(quantity))',[$cartId,$qty,$sku]);
        }
    });
    unset($_SESSION['guest_cart']);
    $_SESSION['cart_notice'] = '已合併訪客購物車，請確認商品數量。';
}

function changeCart($action,$sku,$qty) {
    global $link;
    $user = currentUser();
    $write = function($cartId) use ($link,$action,$sku,$qty) {
        $cart = cartQuantities();
        if ($action === 'remove') {
            if ($cartId) $link->execute_query('DELETE FROM CartItems WHERE cart_id=? AND sku_id=?',[$cartId,$sku]);
            else unset($_SESSION['guest_cart'][$sku]);
            return;
        }
        if ($action === 'update' && !isset($cart[$sku])) throw new DomainException('購物車中找不到這項商品。');
        $count = $qty + ($action === 'add' ? ($cart[$sku] ?? 0) : 0);
        $item = rows("SELECT stock_quantity-reserved_quantity available FROM ProductSKUs s
            JOIN Products p ON p.product_id=s.product_id WHERE sku_id=? AND status='ON_SHELF'",[$sku])[0] ?? null;
        if (!$item) throw new DomainException('此商品已下架或規格不存在。');
        if ($count > $item['available']) throw new DomainException('此規格最多可購買 '.$item['available'].' 件，請確認購物車內已有的數量。');
        if ($cartId) {
            $link->execute_query('INSERT INTO CartItems(cart_id,sku_id,quantity) VALUES(?,?,?)
                ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)',[$cartId,$sku,$count]);
        } else {
            $_SESSION['guest_cart'][$sku] = $count;
        }
    };
    if ($user) withMemberCart($user['user_id'],$write);
    else $write(null);
}
