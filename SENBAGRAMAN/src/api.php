<?php
require_once 'db.php';
require_once 'NodeManager.php';
require_once 'Logger.php';

header('Content-Type: application/json');

$manager = new NodeManager($pdo);
$logger = new Logger($pdo);

$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? 0;

try {
    switch ($action) {
        case 'list':
            // Sync all for demo realism
            $nodes = $manager->getAllNodes();
            foreach ($nodes as $node) {
                $manager->syncStatus($node['id']);
            }
            // Re-fetch to get updated statuses
            echo json_encode(['success' => true, 'data' => $manager->getAllNodes()]);
            break;

        case 'reset_stats':
            // Reset all metrics to zero
            $pdo->exec("UPDATE api_keys SET requests_count = 0");
            // Reset nodes but keep them running if they are
            $pdo->exec("UPDATE nodes SET block_height = 0, peer_count = 0, sync_progress = 0");
            $pdo->exec("TRUNCATE TABLE system_logs");

            echo json_encode(['success' => true, 'message' => 'System statistics reset successfully']);
            break;

        case 'start':
            if (!$id)
                throw new Exception('ID required');
            echo json_encode($manager->startNode($id));
            break;

        case 'stop':
            if (!$id)
                throw new Exception('ID required');
            echo json_encode($manager->stopNode($id));
            break;

        case 'restart':
            if (!$id)
                throw new Exception('ID required');
            echo json_encode($manager->restartNode($id));
            break;

        case 'sync':
            if (!$id)
                throw new Exception('ID required');
            echo json_encode(['success' => true, 'status' => $manager->syncStatus($id)]);
            break;

        case 'logs':
            echo json_encode(['success' => true, 'data' => $logger->getRecentLogs()]);
            break;

        case 'stats':
            // Aggregate stats from DB
            $stmt = $pdo->query("SELECT SUM(requests_count) as total_requests FROM api_keys");
            $totalReq = $stmt->fetchColumn() ?: 0;

            // Active Nodes (Running or Syncing or Initializing)
            $stmtNodes = $pdo->query("SELECT count(*) FROM nodes WHERE status IN ('running', 'syncing', 'initializing')");
            $activeNodes = $stmtNodes->fetchColumn() ?: 0;

            // Service Status & Latency Simulation
            $stmtStatus = $pdo->query("SELECT count(*) FROM nodes WHERE status = 'error'");
            $errorCount = $stmtStatus->fetchColumn();

            $serviceStatus = 'Operational';
            if ($errorCount > 0)
                $serviceStatus = 'Degraded';
            if ($activeNodes == 0)
                $serviceStatus = 'Maintenance'; // Or just idle

            // Calculate "Latency" - inverse to peer count + random jitter for realism
            // More peers = better connectivity = lower latency typically, but for simulation:
            $avgLatency = 45; // Base
            $stmtPeers = $pdo->query("SELECT AVG(peer_count) FROM nodes WHERE status='running'");
            $avgPeers = $stmtPeers->fetchColumn() ?: 0;

            if ($avgPeers > 0) {
                $avgLatency = max(10, 100 - ($avgPeers * 1.5)) + rand(-5, 5);
            }

            echo json_encode([
                'success' => true,
                'data' => [
                    'total_requests' => $totalReq,
                    'active_nodes' => $activeNodes,
                    'avg_latency' => floor($avgLatency) . 'ms',
                    'service_status' => $serviceStatus
                ]
            ]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}