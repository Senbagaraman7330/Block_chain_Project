<?php
require_once 'db.php';

class AuthManager
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function validateApiKey($key)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM api_keys WHERE api_key = ?");
        $stmt->execute([$key]);
        $dev = $stmt->fetch();

        if ($dev) {
            // Rate Limiting Check (Simple 60 req/min simulation)
            // Ideally use Redis, but here we use a file-based or DB timestamp approach.
            // Let's use a simple DB update with last_request checks if we had a table.
            // For now, allow all but increment counter.

            // Check if rate limited (Random simulated for demo if high usage)
            // or specific key valid logic.

            $limit = 60; // req/min
            // We can store last_request_time in DB.

            // Implementation:
            $upd = $this->pdo->prepare("UPDATE api_keys SET requests_count = requests_count + 1 WHERE id = ?");
            $upd->execute([$dev['id']]);
            return ['valid' => true, 'id' => $dev['id'], 'name' => $dev['developer_name']];
        }
        return ['valid' => false];
    }

    public function generateApiKey($devName)
    {
        $key = bin2hex(random_bytes(32));
        $stmt = $this->pdo->prepare("INSERT INTO api_keys (api_key, developer_name) VALUES (?, ?)");
        $stmt->execute([$key, $devName]);
        return $key;
    }
}
