document.addEventListener('DOMContentLoaded', () => {
    updateThemeIcon(localStorage.getItem('theme') || 'dark');
    fetchNodes();
    fetchLogs();


    // Poll for updates every 5 seconds
    setInterval(() => {
        fetchNodes(true);
        fetchLogs(true);
        fetchStats();
    }, 5000);



    // Footer Glow Effect
    const footerCredit = document.getElementById('powered-by');
    if (footerCredit) {
        footerCredit.addEventListener('click', () => {
            // Reset animation if already active
            footerCredit.classList.remove('glow-active');
            void footerCredit.offsetWidth; // Trigger reflow
            footerCredit.classList.add('glow-active');

            // Optional: Remove class after animation ends to allow clean re-click
            setTimeout(() => {
                footerCredit.classList.remove('glow-active');
            }, 1500);
        });
    }
});

function fetchStats() {
    fetch('api.php?action=stats')
        .then(response => response.json())
        .then(data => {
            if (data.success && data.data) {
                document.getElementById('total-requests').textContent = data.data.total_requests;
                document.getElementById('active-nodes').textContent = data.data.active_nodes;
                document.getElementById('avg-latency').textContent = data.data.avg_latency;

                const statusElem = document.getElementById('service-status');
                statusElem.textContent = data.data.service_status;

                // Dynamic Status Color
                statusElem.className = 'metric-value'; // Reset
                if (data.data.service_status === 'Operational') {
                    statusElem.classList.add('text-success');
                } else if (data.data.service_status === 'Degraded') {
                    statusElem.classList.add('text-warning');
                } else {
                    statusElem.classList.add('text-danger');
                }

                // Live Indicator Logic
                const indicator = document.getElementById('requests-indicator');
                const statusText = document.getElementById('requests-status-text');

                if (parseInt(data.data.active_nodes) > 0) {
                    indicator.classList.remove('inactive');
                    statusText.textContent = 'processing';
                    statusText.classList.add('text-success');
                    statusText.classList.remove('text-muted');
                } else {
                    indicator.classList.add('inactive');
                    statusText.textContent = 'paused';
                    statusText.classList.add('text-muted');
                    statusText.classList.remove('text-success');
                }
            }
        })
        .catch(console.error);
}

function fetchNodes(silent = false) {
    if (!silent) {
        // Only clear if not silent update to avoid flickering
        // Actually best not to clear, just diff update. 
        // For simplicity, we'll re-render but optimized
    }

    fetch('api.php?action=list')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderNodes(data.data);
            }
        })
        .catch(error => console.error('Error:', error));
}

function fetchLogs(silent = false) {
    fetch('api.php?action=logs')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderLogs(data.data);
            }
        })
        .catch(console.error);
}

function renderLogs(logs) {
    const container = document.getElementById('log-container');
    // Simple render: join
    const html = logs.map(log => {
        const time = new Date(log.created_at).toLocaleTimeString();
        const color = log.event_type === 'ERROR' ? 'text-danger' : (log.event_type === 'LIFECYCLE' ? 'text-info' : 'text-success');
        return `<div class="mb-1"><span class="text-secondary">[${time}]</span> <span class="${color}">[${log.event_type}]</span> ${log.message}</div>`;
    }).join('');

    if (container.innerHTML !== html) {
        container.innerHTML = html;
    }
}

function renderNodes(nodes) {
    const container = document.getElementById('node-list');
    const template = document.getElementById('node-card-template');

    // Naive implementation: wipe and recreate. 
    // Ideally we'd update by ID.
    // Let's do a simple wipe for now, but to avoid flicker, maybe check if we have children.

    if (container.children.length === 0 || container.querySelector('.spinner-border')) {
        container.innerHTML = '';
    } else {
        // Update existing?
        // Let's just re-render. It's fast enough for 3 nodes.
        container.innerHTML = '';
    }

    nodes.forEach(node => {
        const clone = template.content.cloneNode(true);

        clone.querySelector('.node-name').textContent = node.name || 'Unknown Node';
        clone.querySelector('.node-network').textContent = node.network || 'Mainnet';
        clone.querySelector('.node-container').textContent = node.container_name;

        // Metrics
        clone.querySelector('.node-block').textContent = '#' + (node.block_height || 0).toLocaleString();
        clone.querySelector('.node-peers').textContent = node.peer_count || 0;

        const syncBar = clone.querySelector('.node-sync-bar');
        syncBar.style.width = (node.sync_progress || 0) + '%';

        // Status Badge
        const statusBadge = clone.querySelector('.node-status');
        const status = (node.status || 'stopped').toUpperCase();
        statusBadge.textContent = status;

        let badgeClass = 'bg-secondary';
        if (status === 'RUNNING') badgeClass = 'bg-success';
        if (status === 'STOPPED') badgeClass = 'bg-danger';
        if (status === 'INITIALIZING') badgeClass = 'bg-warning text-dark';
        if (status === 'SYNCING') badgeClass = 'bg-info text-dark';
        if (status === 'ERROR') badgeClass = 'bg-danger border border-white';

        statusBadge.className = `badge rounded-pill node-status ${badgeClass}`;

        // Buttons
        const btnStart = clone.querySelector('.btn-start');
        const btnStop = clone.querySelector('.btn-stop');
        const btnRestart = clone.querySelector('.btn-restart');
        const messageBox = clone.querySelector('.node-message');

        const isRunning = (status === 'RUNNING' || status === 'SYNCING' || status === 'INITIALIZING');

        btnStart.disabled = isRunning;
        btnStop.disabled = !isRunning;
        btnRestart.disabled = !isRunning;

        // Important: Pass these exact button elements to controlNode so it can update them!
        btnStart.onclick = () => controlNode(node.id, 'start', messageBox, statusBadge, btnStart, btnStop, btnRestart);
        btnStop.onclick = () => controlNode(node.id, 'stop', messageBox, statusBadge, btnStart, btnStop, btnRestart);
        btnRestart.onclick = () => controlNode(node.id, 'restart', messageBox, statusBadge, btnStart, btnStop, btnRestart);

        container.appendChild(clone);
    });
}

function controlNode(id, action, messageBox, badge, btnStart, btnStop, btnRestart) {
    const loaderHTML = `
        <div class="premium-loader-container">
            <div class="yala-loader-bar"><div class="yala-bar-fill"></div></div>
            <span class="yala-text">PROCESSING</span>
        </div>
    `;
    messageBox.innerHTML = loaderHTML;
    messageBox.classList.remove('text-danger');

    // Visual feedback based on action
    if (action === 'start') {
        const customLoader = loaderHTML.replace('PROCESSING', 'IGNITING ENGINE');
        messageBox.innerHTML = customLoader;
    } else if (action === 'stop') {
        const customLoader = loaderHTML.replace('PROCESSING', 'SHUTTING DOWN');
        messageBox.innerHTML = customLoader;
    }

    fetch(`api.php?action=${action}&id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageBox.textContent = 'Success.';
                fetchNodes(true); // Immediate refresh
                // Poll rapidly for a few seconds to catch state changes
                let checks = 0;
                const rapid = setInterval(() => {
                    fetchNodes(true);
                    checks++;
                    if (checks > 5) clearInterval(rapid);
                }, 1000);
            } else {
                messageBox.classList.add('text-danger');
                messageBox.textContent = 'Error: ' + data.message;
                fetchNodes(true);
            }
        })
        .catch(error => {
            messageBox.classList.add('text-danger');
            messageBox.textContent = 'Network Error';
            fetchNodes(true);
        });

}

function resetSystem() {
    if (confirm('Are you sure you want to completely RESET the system stats?\nThis will clear Total Requests, Block Height, and Logs.')) {
        fetch('api.php?action=reset_stats')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('System reset successfully.');
                    // Force refresh visuals
                    document.getElementById('total-requests').textContent = '0';
                    document.getElementById('active-nodes').textContent = '0'; // Will update on next poll
                    // Clear logs visually immediately
                    document.getElementById('log-container').innerHTML = '<div class="mb-2"><span class="text-muted">[SYSTEM]</span> System reset verified.</div>';

                    fetchNodes(true);
                    fetchStats();
                } else {
                    alert('Error resetting system: ' + data.message);
                }
            })
            .catch(err => alert('Network error during reset'));
    }
}


// Theme Logic
const savedTheme = localStorage.getItem('theme') || 'dark';
document.documentElement.setAttribute('data-theme', savedTheme);
updateThemeIcon(savedTheme);

function toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme');
    const target = current === 'dark' ? 'light' : 'dark';

    document.documentElement.setAttribute('data-theme', target);
    localStorage.setItem('theme', target);
    updateThemeIcon(target);
}

function updateThemeIcon(theme) {
    const btn = document.getElementById('theme-toggle');
    if (btn) {
        if (theme === 'light') {
            btn.innerHTML = '<i class="fa-solid fa-sun text-warning"></i>';
            btn.classList.remove('btn-outline-light');
            btn.classList.add('btn-light');
        } else {
            btn.innerHTML = '<i class="fa-solid fa-moon"></i>';
            btn.classList.add('btn-outline-light');
            btn.classList.remove('btn-light');
        }
    }
}
