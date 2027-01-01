<?php
$viewer = currentUser();
$origin = basename($_SERVER['SCRIPT_NAME']);
$back = in_array($origin,['index.php','category.php','search.php','product.php','cart.php','checkout.php'],true)
    ? $origin.($_GET ? '?'.http_build_query($_GET) : '') : param('return');
?>
<!doctype html>
<html lang="zh-Hant">
<head>
<meta charset="utf-8">
<?php if (isset($sectionPath)): ?><base href="../"><?php endif ?>
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?>｜日日鮮市</title>
<link rel="stylesheet" href="assets/css/shop.css">
<script defer src="assets/js/shop.js"></script>
</head>
<body>
<header>
<div class="bar">
<a class="logo" href="index.php"><svg viewBox="0 0 40 40" width="40" aria-hidden="true"><circle cx="19" cy="24" r="15" fill="#ff8639"/><path fill="currentColor" d="M19 11Q5 12 5 1Q18 0 19 11M20 12Q21 0 36 1Q35 13 20 12"/></svg>日日鮮市</a>
<form action="search.php" class="search">
<input name="q" value="<?=h($q)?>" list="suggest" placeholder="搜尋蔬果、料理關鍵字" aria-label="關鍵字">
<datalist id="suggest">
<?php foreach(rows("SELECT name FROM Products WHERE status='ON_SHELF' ORDER BY product_id DESC LIMIT 100") as $item): ?>
<option value="<?=h($item['name'])?>"></option>
<?php endforeach ?>
</datalist>
<button>搜尋</button>
</form>
<div class="member">
<?php if ($viewer): ?>
<details><summary><?=h($viewer['name'])?> · <?=ROLE_LABELS[$_SESSION['role']]?></summary>
<div>
<?php if ($_SESSION['role']==='CUSTOMER'): ?>
<a href="user/profile.php">會員中心</a><a href="user/orders.php">我的訂單</a>
<?php else: ?>
<a href="<?=ROLE_HOME[$_SESSION['role']]?>">進入後台</a>
<?php endif ?>
<?php if(count($viewer['roles'])>1): ?><a href="switch_role.php">切換身分</a><?php endif ?>
<form action="logout.php" method="post"><?=csrfField()?><button>登出</button></form>
</div></details>
<?php else: ?>
<a href="login.php?return=<?=rawurlencode($back)?>">登入</a> ／
<a href="register.php?return=<?=rawurlencode($back)?>">註冊</a>
<?php endif ?>
<?php if (!$viewer || $_SESSION['role']==='CUSTOMER'): ?>
<a class="basket" href="cart.php">購物車 (<?=array_sum(cartQuantities())?>)</a>
<?php endif ?></div>
</div>
<nav><a href="index.php">首頁</a><a href="category.php">全部商品</a>
<?php foreach ($children[0] ?? [] as $navId=>$navName): ?>
<a href="category.php?id=<?=$navId?>"><?=h($navName)?></a>
<?php endforeach ?>
</nav>
</header><main>
