<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Managed Blockchain Cloud</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Custom CSS -->
    <link href="assets/css/style.css?v=<?php echo time(); ?>" rel="stylesheet">
</head>

<body>
    <!-- Advanced Background Animation -->
    <div class="bg-fixed"></div>
    <div class="bg-mesh">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="blob blob-3"></div>
        <div class="blob blob-4"></div>
    </div>
    <div class="noise-overlay"></div>

    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fa-solid fa-cube me-2"></i>BlockCloud
            </a>
            <div class="d-flex align-items-center">
                <button class="btn btn-sm btn-outline-theme me-3" onclick="toggleTheme()" id="theme-toggle">
                    <i class="fa-solid fa-moon"></i>
                </button>
                <button class="btn btn-outline-danger btn-sm me-3" onclick="resetSystem()">
                    <i class="fa-solid fa-trash me-1"></i> Reset System
                </button>
                <small class="me-3 text-muted">Dev Key: <span class="text-info">Senbagaraman_7330</span></small>
                <div class="dropdown">
                    <button class="btn btn-outline-theme btn-sm dropdown-toggle" type="button"
                        data-bs-toggle="dropdown">
                        <i class="fa-solid fa-user me-1"></i> Developer
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0">
                        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-code me-2"></i>API Refs</a></li>
                        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-key me-2"></i>Keys</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item text-danger" href="#"><i
                                    class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container" style="margin-top: 100px;">
        <div class="hero-section">
            <h1 class="hero-title">Managed Node Infrastructure</h1>
            <p class="hero-subtitle">Deploy, Monitor, and Scale your Web3 Infrastructure with enterprise-grade
                reliability.</p>
        </div>

        <!-- Global Stats Row -->
        <div class="row mb-5">
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="metric-label">Total Requests</div>
                    <div class="metric-value" id="total-requests">0</div>
                    <div class="small d-flex align-items-center" style="color:rgba(255,255,255,0.7);">
                        <div class="live-pulse-container">
                            <span id="requests-indicator" class="live-indicator inactive"></span>
                            <span id="requests-status-text"
                                style="font-size:0.8rem; font-weight:600; text-transform: uppercase;">paused</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="metric-label">Active Nodes</div>
                    <div class="metric-value" id="active-nodes">0</div>
                    <div class="text-info small">Healthy</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="text-muted small">Avg. Latency</div>
                    <div class="metric-value" id="avg-latency">45ms</div>
                    <div class="text-warning small">-2ms improvement</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stats-card">
                    <div class="text-muted small">Service Status</div>
                    <div class="metric-value text-success" id="service-status">Operational</div>
                    <div class="text-muted small">All systems normal</div>
                </div>
            </div>
        </div>

        <!-- Node Management & Logs -->
        <div class="row">
            <div class="col-lg-8">
                <h4 class="mb-4"><i class="fa-solid fa-server me-2"></i>Your Nodes</h4>
                <div id="node-list" class="row">
                    <!-- Nodes injected here -->
                    <div class="col-12 text-center py-5">
                        <div class="spinner-border text-primary" role="status"></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <h4 class="mb-4"><i class="fa-solid fa-terminal me-2"></i>Audit Logs</h4>
                <div class="log-console shadow-sm" id="log-container">
                    <div class="mb-2"><span class="text-muted">[SYSTEM]</span> Initializing console...</div>
                </div>

                <div class="mt-4 p-3 border rounded info-box">
                    <h6 class="mb-3">Developer Quick Start</h6>
                    <code class="d-block mb-2 p-2 code-box rounded small">
                        curl -X POST -H "X-API-Key: senbaga_dev_key_7330" \<br>
                        -d '{"method":"eth_blockNumber"}' \<br>
                        http://<span id="host-placeholder">localhost:2009</span>/rpc.php
                    </code>
                    <script>document.getElementById('host-placeholder').textContent = window.location.host;</script>

                    <small class="text-muted">Use standard JSON-RPC 2.0 to access your nodes.</small>
                </div>
            </div>
        </div>

    </div>

    <footer class="text-center py-4 mt-5">
        <div class="credit-container" id="powered-by" style="cursor: pointer;">
            <span class="text-muted small">Powered by</span>
            <div class="credit-name">Senbaga Raman</div>
        </div>
    </footer>

    <!-- Node Template -->
    <template id="node-card-template">
        <div class="col-12 mb-4">
            <div class="node-card p-4">
                <div class="d-flex justify-content-between align-items-start mb-4">
                    <div>
                        <div class="d-flex align-items-center">
                            <h5 class="card-title mb-0 node-name">Geth Mainnet</h5>
                            <span class="badge bg-secondary ms-2 node-network">Mainnet</span>
                        </div>
                        <small class="text-muted">Container: <span
                                class="node-container font-monospace">geth_node</span></small>
                    </div>
                    <span class="badge rounded-pill node-status">UNKNOWN</span>
                </div>

                <!-- Metrics -->
                <div class="row g-3 mb-4">
                    <div class="col-4">
                        <small class="text-muted d-block uppercase" style="font-size:0.75rem">Block Height</small>
                        <span class="fw-bold text-info node-block">0</span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block uppercase" style="font-size:0.75rem">Peers</small>
                        <span class="fw-bold node-peers">0</span>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block uppercase" style="font-size:0.75rem">Sync</small>
                        <div class="progress" style="height: 8px; margin-top:8px;">
                            <div class="progress-bar premium-sync-bar node-sync-bar" style="width: 0%"></div>
                        </div>
                    </div>
                </div>

                <!-- Controls -->
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-success btn-start"><i class="fa-solid fa-play me-1"></i>
                        Start</button>
                    <button class="btn btn-sm btn-danger btn-stop"><i class="fa-solid fa-stop me-1"></i> Stop</button>
                    <button class="btn btn-sm btn-outline-theme btn-restart"><i class="fa-solid fa-rotate me-1"></i>
                        Restart</button>
                    <button class="btn btn-sm btn-outline-secondary btn-logs ms-auto"
                        onclick="document.getElementById('log-container').scrollIntoView({behavior: 'smooth'})"><i
                            class="fa-solid fa-list-ul"></i></button>
                </div>
                <div class="mt-2">
                    <small class="text-muted node-message"></small>
                </div>
            </div>
        </div>
    </template>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
</body>

</html>