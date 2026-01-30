<?php
echo "START_TEST_SUDO_ENV\n";
echo "DOCKER_API_VERSION (PHP): " . getenv('DOCKER_API_VERSION') . "\n";
// We expect sudo to keep the env now.
$cmd = "sudo docker ps 2>&1";
echo "CMD: $cmd\n";
exec($cmd, $outputLines, $returnVar);
echo "RETURN_VAR: $returnVar\n";
echo "OUTPUT:\n" . implode("\n", $outputLines) . "\n";
echo "END_TEST_SUDO_ENV\n";
?>