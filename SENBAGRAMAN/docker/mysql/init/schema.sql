CREATE TABLE IF NOT EXISTS nodes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    container_name VARCHAR(255) NOT NULL,
    rpc_port INT DEFAULT 8545,
    network VARCHAR(50) DEFAULT 'Mainnet',
    block_height INT DEFAULT 0,
    peer_count INT DEFAULT 0,
    sync_progress INT DEFAULT 0,
    status VARCHAR(50) DEFAULT 'stopped',
    last_health_check TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key VARCHAR(64) NOT NULL UNIQUE,
    developer_name VARCHAR(100) NOT NULL,
    requests_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS system_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    node_id INT NULL,
    event_type VARCHAR(50) NOT NULL,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO nodes (name, container_name, status) VALUES ('Primary Geth Node', 'geth_node', 'running');
INSERT INTO api_keys (api_key, developer_name) VALUES ('senbaga_dev_key_7330', 'Senbagaraman');

