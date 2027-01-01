<?php
const WAREHOUSE_PAGE = true;
require __DIR__.'/admin.php';
require __DIR__.'/orders.php';

function warehouseTable($columns,$records,$render) {
    echo '<div class="card table-responsive"><table class="table"><thead><tr>';
    foreach ($columns as $column) echo '<th>'.h($column).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($records as $record) {
        echo '<tr>';
        foreach ($render($record) as $cell) echo '<td>'.$cell.'</td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
    if (!$records) echo '<p class="p-3">目前沒有符合條件的資料。</p>';
    echo '</div>';
}

function warehouseSearch($hint) {
    echo '<form class="tools"><input name="q" class="form-control" placeholder="'.h($hint).'" value="'.h(param('q')).'"><button class="btn">搜尋</button><a href="?">全部</a></form>';
}

function warehouseConfirm($action,$label) {
    echo '<form class="mt-4" method="post">'.csrfField().'<button class="btn btn-primary" name="action" value="'.$action.'">'.$label.'</button></form>';
}

// saveAdmin wraps the status transition and all stock updates in one transaction.
function confirmMovement($id,$receipt) {
    saveAdmin(function($db) use($id,$receipt) {
        ensureAdminInput(postField('action')===($receipt?'receive':'ship'),'操作無效。');
        $db->execute_query($receipt
            ? "UPDATE PurchaseOrders SET status='IN_STOCK' WHERE purchase_id=? AND status='DRAFT'"
            : "UPDATE Orders SET status='SHIPPED' WHERE order_id=? AND status='PAID'",[$id]);
        ensureAdminInput($db->affected_rows===1,'單據狀態已變更或不符合條件，未異動庫存。');
        $lines=rows($receipt
            ? 'SELECT sku_id,quantity,unit_cost FROM PurchaseOrderItems WHERE purchase_id=? ORDER BY sku_id FOR UPDATE'
            : 'SELECT sku_id,quantity FROM OrderItems WHERE order_id=? ORDER BY sku_id FOR UPDATE',[$id]);
        ensureAdminInput($lines,'單據沒有明細。');
        foreach ($lines as $line) {
            $qty=$line['quantity'];
            if ($receipt) {
                $db->execute_query('UPDATE ProductSKUs SET stock_quantity=stock_quantity+?,cost_price=?
                    WHERE sku_id=? AND stock_quantity<=2147483647-?',[$qty,$line['unit_cost'],$line['sku_id'],$qty]);
            } else {
                $db->execute_query('UPDATE ProductSKUs SET stock_quantity=stock_quantity-?,reserved_quantity=reserved_quantity-?
                    WHERE sku_id=? AND stock_quantity>=? AND reserved_quantity>=?',[$qty,$qty,$line['sku_id'],$qty,$qty]);
            }
            ensureAdminInput($db->affected_rows===1,'庫存或預留量異常，整筆作業已撤回。');
        }
        return ($receipt?'purchase_detail':'sale_detail').'.php?id='.$id;
    });
}
