<?php
require __DIR__ . '/../src/bootstrap.php';

[, $requestId, $sellerId, $startAt, $delayMs] = $argv;

$seller = UserRepository::findById((int) $sellerId);
Database::get();

while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

RequestService::$testDelayMs = (int) $delayMs;
try {
    RequestService::accept($seller, (int) $requestId);
    echo 'OK';
} catch (AppException $e) {
    echo 'FAIL: ' . $e->getMessage();
}
