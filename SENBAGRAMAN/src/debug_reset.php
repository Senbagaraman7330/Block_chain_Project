<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT * FROM api_keys");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "\nRunning Reset...\n";
$pdo->exec("UPDATE api_keys SET requests_count = 0");

$stmt = $pdo->query("SELECT * FROM api_keys");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
