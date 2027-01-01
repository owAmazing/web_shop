<?php
if (!isset($admin)) exit;
$warehouse = defined('WAREHOUSE_PAGE');
$menu = $warehouse
    ? ['index'=>'倉儲總覽','suppliers'=>'供應商','purchases'=>'採購入庫','stock'=>'庫存查詢','sales'=>'銷貨出貨']
    : ['index'=>'營運總覽','orders'=>'訂單管理','products'=>'商品管理','categories'=>'分類管理','users'=>'帳號與角色'];
?>
<!doctype html><html lang="zh-Hant"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=h($title)?>｜日日鮮市後台</title>
<link rel="stylesheet" href="../assets/css/tabler.min.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head><body><div class="workspace">
<aside>
<a class="brand" href="index.php">日日鮮市 <small><?=$warehouse?'倉儲後台':'管理後台'?></small></a>
<nav>
<?php foreach($menu as $key=>$text): ?>
<a href="<?=$key?>.php" <?=$key===$active?'aria-current="page"':''?>><?=$text?></a>
<?php endforeach ?>
</nav>
<div class="identity"><?=h($admin['name'])?> · <?=ROLE_LABELS[$_SESSION['role']]?></div>
<nav><a href="../index.php">返回商城 ↗</a>
<?php if(count($admin['roles'])>1): ?><a href="../switch_role.php">切換身分</a><?php endif ?>
<form method="post" action="../logout.php"><?=csrfField()?><button>登出</button></form></nav>
</aside>
<main><h1><?=h($title)?></h1>
<?php if($error): ?><div class="alert alert-danger" role="alert"><?=h($error)?></div>
<?php elseif(isset($_SESSION['admin_saved'])): ?><div class="alert alert-success" role="status">已儲存變更。</div><?php unset($_SESSION['admin_saved']); endif ?>
