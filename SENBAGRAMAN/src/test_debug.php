<?php
echo "START_TEST\n";
$output = shell_exec('sudo docker ps 2>&1');
echo "OUTPUT: " . $output . "\n";
echo "END_TEST\n";
?>