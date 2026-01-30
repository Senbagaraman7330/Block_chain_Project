<?php
require_once 'db.php';

class Logger {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function log($nodeId, $eventType, $message) {
        $stmt = $this->pdo->prepare("INSERT INTO system_logs (node_id, event_type, message) VALUES (?, ?, ?)");
        $stmt->execute([$nodeId, $eventType, $message]);
    }

    public function getRecentLogs($limit = 50) {
        $stmt = $this->pdo->prepare("SELECT * FROM system_logs ORDER BY created_at DESC LIMIT ?");
        $stmt-> bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
