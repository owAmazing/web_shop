<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__.'/../connection.php';
$accounts = [
    'customer'=>['CUSTOMER'],
    'warehouse'=>['INVENTORY_STAFF'],
    'manager'=>['ADMIN'],
    'multi'=>['CUSTOMER','INVENTORY_STAFF','ADMIN'],
];
$created = [];
$link->begin_transaction();
try {
    foreach ($accounts as $name=>$roles) {
        $email = $name.'@example.test';
        if ($link->execute_query('SELECT user_id FROM Users WHERE email=?',[$email])->num_rows) {
            echo "Skipped $email\n";
            continue;
        }
        $password = bin2hex(random_bytes(12));
        $link->execute_query('INSERT INTO Users(name,email,password_hash) VALUES(?,?,?)',
            ['Demo '.$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
        $id = $link->insert_id;
        foreach ($roles as $role) {
            $link->execute_query('INSERT INTO UserRoles(user_id,role_id) SELECT ?,role_id FROM Roles WHERE role_name=?',[$id,$role]);
            if ($link->affected_rows !== 1) throw new RuntimeException("Missing $role");
        }
        $created[] = "$email  $password";
    }
    $link->commit();
    foreach ($created as $line) echo $line.PHP_EOL;
} catch (Throwable $e) {
    $link->rollback();
    throw $e;
}
