<?php
require_once 'db.php';

class BlockchainSimulator
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    // Simulates network activity and state transitions
    public function simulateHeartbeat($nodeId, $currentBlock, $currentPeers, $currentSync, $currentState)
    {

        $newState = $currentState;
        $newSync = $currentSync;
        $newBlock = $currentBlock;
        $newPeers = $currentPeers;

        if ($currentState == 'initializing') {
            // Transit to Syncing
            $newState = 'syncing';
            $newSync = 0;
            $newPeers = rand(1, 5);
        } elseif ($currentState == 'syncing') {
            // Advance Sync
            $step = rand(5, 15); // Fast sync for demo
            $newSync = min(100, $currentSync + $step);
            $newPeers = min(50, $currentPeers + rand(1, 3));
            $newBlock += rand(100, 500); // Catching up blocks

            if ($newSync >= 100) {
                $newState = 'running';
                $newSync = 100;
            }
        } elseif ($currentState == 'running') {
            // Normal operation
            $newBlock += 1; // 1 block per heartbeat roughly

            // Allow block height to jump if it was low (catching up simulation)
            // Allow block height to jump if it was low (catching up simulation)
            // if ($newBlock < 1000)
            //    $newBlock = 1000000 + rand(0, 100);

            $newPeers = max(5, min(100, $currentPeers + rand(-2, 3)));
            $newSync = 100;

            // Random Health Event (very rare)
            if (rand(1, 1000) > 998) {
                $newState = 'error';
            }
        } elseif ($currentState == 'stopped') {
            $newPeers = 0;
            $newSync = 0;
            $newSync = 0;
            // Block height stays same
        } elseif ($currentState == 'error') {
            // Auto-recovery handled by Manager, not simulator
        }

        // Simulate Traffic (Requests) - Dashboard fix
        if ($newState == 'running' || $newState == 'syncing') {
            // Randomly add requests to simulate usage
            if (rand(0, 10) > 2) {
                $reqs = rand(1, 15);
                $this->pdo->query("UPDATE api_keys SET requests_count = requests_count + $reqs ORDER BY id DESC LIMIT 1");
            }
        }

        $this->updateMetrics($nodeId, $newBlock, $newPeers, $newSync, $newState);

        return ['block' => $newBlock, 'peers' => $newPeers, 'sync' => $newSync, 'status' => $newState];
    }

    private function updateMetrics($id, $block, $peers, $sync, $status)
    {
        $stmt = $this->pdo->prepare("UPDATE nodes SET block_height = ?, peer_count = ?, sync_progress = ?, status = ?, last_health_check = NOW() WHERE id = ?");
        $stmt->execute([$block, $peers, $sync, $status, $id]);
    }
}
