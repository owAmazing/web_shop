<?php
require __DIR__.'/functions.php';
$page = basename($_SERVER['SCRIPT_NAME']);
$admin = defined('WAREHOUSE_PAGE')
    ? requireRole('INVENTORY_STAFF','inventory/'.$page)
    : requireRole('ADMIN','admin/'.$page);
$error = '';
function requiredRecord($sql,$id) {
    $record = ctype_digit((string)$id) ? (rows($sql,[$id])[0] ?? null) : null;
    if (!$record) {
        http_response_code(404);
        exit('找不到資料。');
    }
    return $record;
}
function ensureAdminInput($condition,$message) {
    if (!$condition) throw new DomainException($message);
}
function adminText($key,$length) {
    $value = trim(postField($key));
    ensureAdminInput(preg_match('/^.{1,'.$length.'}$/uD',$value),'請確認必填文字與長度。');
    return $value;
}
function saveAdmin($operation) {
    global $link,$error;
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    checkPost();
    $link->begin_transaction();
    try {
        $destination = $operation($link);
        $link->commit();
        $_SESSION['admin_saved'] = true;
        goToPage($destination);
    } catch (Throwable $e) {
        $link->rollback();
        if ($e instanceof DomainException) $error = $e->getMessage();
        else {
            error_log('Admin save failed '.$e->getCode());
            $error = $e->getCode()===1062 ? '代碼重複，請換一個代碼。' : '儲存失敗，請確認欄位後再試。';
        }
    }
}
function adminHeader($title,$active) {
    global $admin,$error;
    require __DIR__.'/sidebar.php';
}
function adminEnd() {
    echo '</main></div></body></html>';
}
function categoryOptions($selected,$exclude=[]) {
    foreach(branches(0) as $id=>$label) {
        if (!isset($exclude[$id])) echo '<option value="'.$id.'" '.($selected==$id?'selected':'').'>'.h($label).'</option>';
    }
}
