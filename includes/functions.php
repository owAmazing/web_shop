<?php
require_once __DIR__.'/../connection.php';
require_once __DIR__.'/auth.php';
require_once __DIR__.'/cart.php';

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function param($key) {
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}
function money($price) {
    return 'NT$ '.number_format($price, (float)$price == (int)$price ? 0 : 2);
}
function rows($sql, $args = []) {
    global $link;
    return $link->execute_query($sql, $args)->fetch_all(MYSQLI_ASSOC);
}
function branches($parent, $depth = 0, $path = []) {
    global $children;
    foreach ($children[$parent] ?? [] as $id => $name) {
        if (isset($path[$id])) continue;
        yield $id => str_repeat('　', $depth).$name;
        yield from branches($id, $depth+1, $path+[$id=>true]);
    }
}
function missing($type) {
    global $q, $children;
    http_response_code(404);
    $title = '找不到'.$type;
    require __DIR__.'/header.php';
    echo '<h1>'.$title.'</h1><a href="category.php">瀏覽全部商品</a>';
    require __DIR__.'/footer.php';
    exit;
}
$categories = $children = [];
foreach (rows('SELECT * FROM Categories ORDER BY sort_order, category_id') as $c) {
    $categories[$c['category_id']] = $c['name'];
    $children[$c['parent_id'] ?? 0][$c['category_id']] = $c['name'];
}
$q = param('q');
$category = param('id');
$imgRoot = 'template/Fruitables/img/';
$fallback = $imgRoot.'hero-img-1.png';
