<?php
require_once 'db.php';
require_once 'AuthManager.php';
require_once 'NodeManager.php';

header('Content-Type: application/json');

$auth = new AuthManager($pdo);
$manager = new NodeManager($pdo);

// 1. Authenticate
$headers = getallheaders();
$apiKey = $headers['X-API-Key'] ?? $_GET['apikey'] ?? null;

$authResult = $auth->validateApiKey($apiKey);

if (!$authResult['valid']) {
    http_response_code(401);
    echo json_encode(['error' => ['code' => -32001, 'message' => 'Unauthorized: Invalid API Key']]);
    exit;
}
$devName = $authResult['name'];

// 2. Parse JSON-RPC Request
$input = json_decode(file_get_contents('php://input'), true);

// Support simple GET for demo if JSON body missing
$method = $input['method'] ?? $_GET['method'] ?? null;
$params = $input['params'] ?? $_GET['params'] ?? [];
$id = $input['id'] ?? 1;

if (!$method) {
    echo json_encode(['error' => ['code' => -32600, 'message' => 'Invalid Request']]);
    exit;
}

// 3. Handle Methods
$response = ['jsonrpc' => '2.0', 'id' => $id];

// Log Access
$logger = new Logger($pdo);
// Mapping arbitrary request to node 1 for logging context
$logger->log(1, 'API_ACCESS', "Dev '$devName' called $method");

try {
    // We arbitrarily pick the "First" running node to answer queries for now, 
    // or we could require a nodeID in params. Let's start with primary node id=1.
    // In a real system, the API key might map to a specific project/node.
    $node = $manager->getNode(1);

    switch ($method) {
        case 'eth_blockNumber':
            $response['result'] = '0x' . dechex($node['block_height']);
            break;

        case 'net_peerCount':
            $response['result'] = '0x' . dechex($node['peer_count']);
            break;

        case 'eth_syncing':
            if ($node['sync_progress'] < 100) {
                $response['result'] = [
                    'startingBlock' => '0x0',
                    'currentBlock' => '0x' . dechex($node['block_height']),
                    'highestBlock' => '0x' . dechex($node['block_height'] + 100) // fake target
                ];
            } else {
                $response['result'] = false;
            }
            break;

        case 'eth_chainId':
            $response['result'] = '0x1'; // Mainnet
            break;

        default:
            $response['error'] = ['code' => -32601, 'message' => 'Method not found'];
            unset($response['result']);
    }

} catch (Exception $e) {
    $response['error'] = ['code' => -32000, 'message' => $e->getMessage()];
    unset($response['result']);
}

echo json_encode($response);
