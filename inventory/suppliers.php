<?php
require __DIR__.'/../includes/inventory.php';
adminHeader('供應商管理','suppliers');
echo '<div class="tools"><a class="btn btn-primary" href="supplier_form.php">＋ 新增供應商</a></div>';
warehouseSearch('供應商或聯絡人');
warehouseTable(['供應商','聯絡人','電話','信箱','操作'],rows('SELECT * FROM Suppliers WHERE LOCATE(?,name)>0 OR LOCATE(?,contact_person)>0 ORDER BY supplier_id DESC',[$q,$q]),
    fn($r)=>[h($r['name']),h($r['contact_person']),h($r['phone']),h($r['email']),'<a href="supplier_form.php?id='.$r['supplier_id'].'">編輯</a>']);
adminEnd();
