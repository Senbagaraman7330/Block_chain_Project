<?php
echo "Current User: " . exec('whoami') . "\n";
echo "Docker Version: " . shell_exec('docker --version 2>&1') . "\n";
echo "Sudo Docker Version: " . shell_exec('sudo docker --version 2>&1') . "\n";
echo "Docker PS: " . shell_exec('sudo docker ps 2>&1') . "\n";
?>