<?php
require __DIR__.'/includes/functions.php';
checkPost();
unset($_SESSION['user_id'], $_SESSION['role'], $_SESSION['csrf'], $_SESSION['credential']);
session_regenerate_id(true);
goToPage('index.php');
