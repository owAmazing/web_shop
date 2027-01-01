<?php
require_once __DIR__.'/includes/functions.php';
$customer = currentUser();
if (!$customer) goToPage('login.php?return=checkout.php');
if ($_SESSION['role'] !== 'CUSTOMER') {
    http_response_code(403);
    exit('請使用消費者身分結帳。');
}
require __DIR__.'/includes/orders.php';
$shipping = ['一般宅配','低溫宅配'];
$payments = ['銀行轉帳','信用卡'];
$fields = ['recipient'=>'收件人姓名','phone'=>'手機號碼','zip'=>'郵遞區號','address'=>'完整配送地址'];
$form = ['recipient'=>$customer['name'],'phone'=>$customer['phone'] ?? '','zip'=>'','address'=>'','shipping'=>'','payment'=>''];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkPost();
    foreach ($form as $key=>$value) $form[$key] = trim(postField($key));
    if (!preg_match('/^.{1,100}$/uD',$form['recipient'])) {
        $error = '請填寫收件人姓名，最多 100 字。';
    } elseif (!preg_match('/^09[0-9]{8}$/D',$form['phone'])) {
        $error = '手機號碼請填寫 09 開頭的 10 位數字。';
    } elseif (!preg_match('/^[0-9]{3}([0-9]{2,3})?$/D',$form['zip']) || !preg_match('/^.{1,248}$/uD',$form['address'])) {
        $error = '請填寫 3、5 或 6 位郵遞區號與配送地址。';
    } elseif (!in_array($form['shipping'],$shipping,true) || !in_array($form['payment'],$payments,true)) {
        $error = '請選擇配送及付款方式。';
    } else {
        try {
            $orderId = placeOrder($customer['user_id'],$form,postField('ticket'));
            unset($_SESSION['checkout']);
            goToPage('user/order_detail.php?id='.$orderId);
        } catch (DomainException $e) {
            $_SESSION['cart_notice'] = $e->getMessage();
            goToPage('cart.php');
        } catch (mysqli_sql_exception $e) {
            error_log('Checkout database error '.$e->getCode());
            $error = '訂單建立遇到問題，請先查看我的訂單再重試。';
        }
    }
}
$preview = true;
require __DIR__.'/cart.php';
