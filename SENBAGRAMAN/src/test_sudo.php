<?php
echo "START_TEST_SUDO\n";
$apiVersion = getenv('DOCKER_API_VERSION') ?: '1.40';
echo "API Version from Env: $apiVersion\n";
$cmd = "sudo DOCKER_API_VERSION=$apiVersion docker ps 2>&1";
echo "CMD: $cmd\n";
exec($cmd, $outputLines, $returnVar);
echo "RETURN_VAR: $returnVar\n";
echo "OUTPUT:\n" . implode("\n", $outputLines) . "\n";
echo "END_TEST_SUDO\n";
?>