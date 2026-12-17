<?php
require __DIR__ . '/../src/bootstrap.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid($_POST['csrf'] ?? null)) {
    $_SESSION = [];
    session_regenerate_id(true);
}
redirect('index.php');
