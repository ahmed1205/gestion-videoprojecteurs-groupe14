<?php

$host = '192.168.0.71';
$port = 4352;

echo "Connecting to {$host}:{$port}...\n";
$socket = fsockopen($host, $port, $errno, $errstr, 10);

if (!$socket) {
    die("Failed to connect: {$errstr} ({$errno})\n");
}

echo "Connected!\n";
stream_set_timeout($socket, 10);

// Read handshake
echo "Reading handshake...\n";
$handshake = fgets($socket, 128);
echo "Handshake: " . var_export($handshake, true) . "\n";

// Send POWER query command (with ?)
$command = "%1POWR ?\r";
echo "Sending command: " . var_export($command, true) . "\n";
$bytes = fwrite($socket, $command);
fflush($socket);
echo "Sent {$bytes} bytes\n";

// Try to read response
echo "Reading response...\n";
$response = fgets($socket, 256);
echo "Response: " . var_export($response, true) . "\n";

// Check socket status
$meta = stream_get_meta_data($socket);
echo "Socket meta: " . json_encode($meta, JSON_PRETTY_PRINT) . "\n";

fclose($socket);
echo "Done!\n";
