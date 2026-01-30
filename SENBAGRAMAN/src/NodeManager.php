<?php
require_once 'db.php';
require_once 'Logger.php';
require_once 'BlockchainSimulator.php';

class NodeManager
{
    private $pdo;
    private $logger;
    private $simulator;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->logger = new Logger($pdo);
        $this->simulator = new BlockchainSimulator($pdo);
    }

    public function getAllNodes()
    {
        $stmt = $this->pdo->query("SELECT * FROM nodes ORDER BY id DESC");
        return $stmt->fetchAll();
    }

    public function getNode($id)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM nodes WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function startNode($id)
    {
        $node = $this->getNode($id);
        if (!$node)
            return ['success' => false, 'message' => 'Node not found'];

        $containerName = $node['container_name'];
        $cmd = "sudo docker start $containerName 2>&1";

        $this->logger->log($id, 'LIFECYCLE', "Starting node $containerName...");

        exec($cmd, $outputLines, $returnVar);
        $output = implode("\n", $outputLines);

        if ($returnVar !== 0) {
            $this->logger->log($id, 'ERROR', "Failed to start node: $output");
            return ['success' => false, 'message' => "Docker Error: $output"];
        }

        // Transition to INITIALIZING (Lifecycle Requirement 1)
        $this->updateStatus($id, 'initializing');

        $this->logger->log($id, 'LIFECYCLE', "Node started. State: INITIALIZING");

        return ['success' => true, 'output' => $output];
    }

    public function stopNode($id)
    {
        $node = $this->getNode($id);
        if (!$node)
            return ['success' => false, 'message' => 'Node not found'];

        $containerName = $node['container_name'];
        $this->logger->log($id, 'LIFECYCLE', "Stopping node $containerName...");

        $cmd = "sudo docker stop $containerName 2>&1";

        exec($cmd, $outputLines, $returnVar);
        $output = implode("\n", $outputLines);

        if ($returnVar !== 0) {
            // Even if stop fails, we might want to force status update or log it? 
            // Usually if stop fails it's because it's already stopped or doesn't exist.
            $this->logger->log($id, 'ERROR', "Failed to stop node: $output");
        }

        // Reset volatile metrics on stop
        $this->updateStatus($id, 'stopped');
        $this->resetMetrics($id);

        $this->logger->log($id, 'LIFECYCLE', "Node stopped.");

        return ['success' => true, 'output' => $output];
    }

    private function resetMetrics($id)
    {
        $stmt = $this->pdo->prepare("UPDATE nodes SET peer_count = 0, sync_progress = 0 WHERE id = ?");
        $stmt->execute([$id]);
    }

    public function restartNode($id)
    {
        $this->stopNode($id);
        sleep(1);
        return $this->startNode($id);
    }

    public function syncStatus($id)
    {
        $node = $this->getNode($id);
        if (!$node)
            return;

        $containerName = $node['container_name'];
        // Check actual docker status only effectively checks if "up"
        $output = shell_exec("sudo docker inspect -f '{{.State.Running}}' $containerName 2>&1");
        $isContainerRunning = trim($output) === 'true';

        // Logic: Docker running != Blockchain Running. 
        // We defer state management to the database/app logic mostly, but if docker dies, it's STOPPED/ERROR.

        $currentDbState = $node['status'];

        if (!$isContainerRunning) {
            if ($currentDbState != 'stopped') {
                $this->updateStatus($id, 'stopped');
                $this->logger->log($id, 'LIFECYCLE', "Node container stopped unexpectedly.");
            }
            return 'stopped';
        }

        // If Docker is running, we simulate the internal blockchain state
        if ($currentDbState == 'stopped') {
            // It was just started manually maybe?
            $this->updateStatus($id, 'initializing');
            $currentDbState = 'initializing';
        }

        // Run Simulation step
        $metrics = $this->simulator->simulateHeartbeat(
            $id,
            $node['block_height'],
            $node['peer_count'],
            $node['sync_progress'],
            $currentDbState
        );

        // Check for Auto-Recovery if Error
        if ($metrics['status'] == 'error') {
            $this->healthCheck($id);
        }

        return $metrics['status'];
    }

    // Auto-recovery
    public function healthCheck($id)
    {
        $node = $this->getNode($id);
        if ($node['status'] == 'error') {
            $this->logger->log($id, 'HEALTH', "Node detected in ERROR state. Initiating Auto-Recovery...");
            $this->restartNode($id);
            $this->logger->log($id, 'HEALTH', "Auto-Recovery Triggered: Node Restarted.");
        }
    }

    private function updateStatus($id, $status)
    {
        $stmt = $this->pdo->prepare("UPDATE nodes SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
    }
}