<?php
require_once 'db.php';

function safeExec($pdo, $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        // Ignore "Duplicate column name" error (Code 42S21)
        if ($e->getCode() != '42S21') {
            echo "Notice: " . $e->getMessage() . "\n";
        }
    }
}

try {
    // 1. Extend Nodes Table - One by one for safety on older MySQL
    safeExec($pdo, "ALTER TABLE nodes ADD COLUMN network VARCHAR(50) DEFAULT 'Mainnet'");
    safeExec($pdo, "ALTER TABLE nodes ADD COLUMN block_height INT DEFAULT 0");
    safeExec($pdo, "ALTER TABLE nodes ADD COLUMN peer_count INT DEFAULT 0");
    safeExec($pdo, "ALTER TABLE nodes ADD COLUMN sync_progress INT DEFAULT 0");
    safeExec($pdo, "ALTER TABLE nodes ADD COLUMN last_health_check TIMESTAMP NULL");

    // 2. API Keys Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS api_keys (
            id INT AUTO_INCREMENT PRIMARY KEY,
            api_key VARCHAR(64) NOT NULL UNIQUE,
            developer_name VARCHAR(100) NOT NULL,
            requests_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // 3. Logs Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS system_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            node_id INT NULL,
            event_type VARCHAR(50) NOT NULL,
            message TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    // Seed Data
    $stmt = $pdo->query("SELECT count(*) FROM api_keys");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO api_keys (api_key, developer_name) VALUES ('demo_dev_key_123', 'Demo Developer')");
    }

    echo "Database schema setup complete.\n";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
