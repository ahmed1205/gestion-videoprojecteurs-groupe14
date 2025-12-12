<?php

namespace App\Services;

use Exception;

/**
 * Generic Projector Protocol Client
 * Supports HTTP and TCP protocols for projector control
 */
class ProjectorProtocolClient
{
    private $host;
    private $port;
    private $password;
    private $protocol; // 'http' or 'tcp'
    private $socket;
    private $timeout = 5;

    // Common Projector Commands
    const CMD_POWER = 'power';
    const CMD_STATUS = 'status';
    const CMD_INPUT = 'input';
    const CMD_MUTE = 'mute';
    const CMD_INFO = 'info';

    // Power States
    const POWER_OFF = 'off';
    const POWER_ON = 'on';
    const POWER_STANDBY = 'standby';
    const POWER_WARMING = 'warming';
    const POWER_COOLING = 'cooling';

    // Input Sources
    const INPUT_HDMI1 = 'hdmi1';
    const INPUT_HDMI2 = 'hdmi2';
    const INPUT_VGA = 'vga';
    const INPUT_NETWORK = 'network';

    public function __construct(string $host, int $port, string $protocol = 'http', ?string $password = null)
    {
        $this->host = $host;
        $this->port = $port;
        $this->protocol = strtolower($protocol);
        $this->password = $password;

        if (!in_array($this->protocol, ['http', 'tcp'])) {
            throw new Exception("Unsupported protocol: {$this->protocol}. Use 'http' or 'tcp'.");
        }
    }

    /**
     * Power on the projector
     */
    public function powerOn(): bool
    {
        try {
            if ($this->protocol === 'http') {
                return $this->sendHttpCommand('power', ['action' => 'on']);
            } else {
                return $this->sendTcpCommand('POWER ON');
            }
        } catch (Exception $e) {
            throw new Exception("Failed to power on projector: " . $e->getMessage());
        }
    }

    /**
     * Power off the projector
     */
    public function powerOff(): bool
    {
        try {
            if ($this->protocol === 'http') {
                return $this->sendHttpCommand('power', ['action' => 'off']);
            } else {
                return $this->sendTcpCommand('POWER OFF');
            }
        } catch (Exception $e) {
            throw new Exception("Failed to power off projector: " . $e->getMessage());
        }
    }

    /**
     * Get projector power status
     */
    public function getPowerStatus(): string
    {
        try {
            if ($this->protocol === 'http') {
                $response = $this->sendHttpCommand('status', [], 'GET');
                return $response['power'] ?? self::POWER_OFF;
            } else {
                $response = $this->sendTcpCommand('POWER ?');
                return $this->parsePowerStatus($response);
            }
        } catch (Exception $e) {
            throw new Exception("Failed to get power status: " . $e->getMessage());
        }
    }

    /**
     * Change input source
     */
    public function setInput(string $input): bool
    {
        try {
            if ($this->protocol === 'http') {
                return $this->sendHttpCommand('input', ['source' => $input]);
            } else {
                return $this->sendTcpCommand("INPUT {$input}");
            }
        } catch (Exception $e) {
            throw new Exception("Failed to set input: " . $e->getMessage());
        }
    }

    /**
     * Mute/unmute video
     */
    public function setMute(bool $mute): bool
    {
        try {
            $action = $mute ? 'on' : 'off';
            if ($this->protocol === 'http') {
                return $this->sendHttpCommand('mute', ['action' => $action]);
            } else {
                return $this->sendTcpCommand("MUTE " . strtoupper($action));
            }
        } catch (Exception $e) {
            throw new Exception("Failed to set mute: " . $e->getMessage());
        }
    }

    /**
     * Get projector information
     */
    public function getProjectorInfo(): array
    {
        try {
            if ($this->protocol === 'http') {
                return $this->sendHttpCommand('info', [], 'GET');
            } else {
                $name = $this->sendTcpCommand('INFO NAME');
                $manufacturer = $this->sendTcpCommand('INFO MANUFACTURER');
                $model = $this->sendTcpCommand('INFO MODEL');
                
                return [
                    'name' => trim($name),
                    'manufacturer' => trim($manufacturer),
                    'model' => trim($model),
                    'power_status' => $this->getPowerStatus(),
                ];
            }
        } catch (Exception $e) {
            throw new Exception("Failed to get projector info: " . $e->getMessage());
        }
    }

    /**
     * Get full projector status
     */
    public function getStatus(): array
    {
        try {
            $powerStatus = $this->getPowerStatus();
            $info = $this->getProjectorInfo();
            
            return [
                'power' => $powerStatus,
                'is_on' => in_array($powerStatus, [self::POWER_ON, self::POWER_WARMING]),
                'name' => $info['name'] ?? 'Unknown',
                'manufacturer' => $info['manufacturer'] ?? 'Unknown',
                'model' => $info['model'] ?? 'Unknown',
            ];
        } catch (Exception $e) {
            throw new Exception("Failed to get status: " . $e->getMessage());
        }
    }

    /**
     * Send HTTP command to projector
     */
    private function sendHttpCommand(string $endpoint, array $data = [], string $method = 'POST'): mixed
    {
        $url = "http://{$this->host}:{$this->port}/api/{$endpoint}";
        
        $options = [
            'http' => [
                'method' => $method,
                'header' => "Content-Type: application/json\r\n",
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
        ];

        // Add authentication if password is provided
        if ($this->password) {
            $options['http']['header'] .= "Authorization: Bearer {$this->password}\r\n";
        }

        if ($method === 'POST' && !empty($data)) {
            $options['http']['content'] = json_encode($data);
        }

        $context = stream_context_create($options);
        $response = @file_get_contents($url, false, $context);

        if ($response === false) {
            throw new Exception("HTTP request failed to {$url}");
        }

        $result = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Response is not JSON, treat as success if status is 2xx
            $statusLine = $http_response_header[0] ?? '';
            if (preg_match('/2\d{2}/', $statusLine)) {
                return true;
            }
            throw new Exception("Invalid JSON response from projector");
        }

        return $result;
    }

    /**
     * Send TCP command to projector
     */
    private function sendTcpCommand(string $command): string
    {
        $this->connectTcp();

        try {
            // Send command
            $command = trim($command) . "\r\n";
            fwrite($this->socket, $command);

            // Read response
            $response = '';
            $endTime = time() + $this->timeout;
            
            while (time() < $endTime) {
                $line = fgets($this->socket, 1024);
                if ($line === false) {
                    break;
                }
                $response .= $line;
                
                // Check if we have a complete response
                if (strpos($response, "\r\n") !== false) {
                    break;
                }
            }

            $this->disconnectTcp();

            if (empty($response)) {
                throw new Exception("No response from projector");
            }

            return trim($response);
        } catch (Exception $e) {
            $this->disconnectTcp();
            throw $e;
        }
    }

    /**
     * Connect via TCP
     */
    private function connectTcp(): void
    {
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        
        if (!$this->socket) {
            throw new Exception("Failed to connect to projector at {$this->host}:{$this->port} - {$errstr} ({$errno})");
        }

        stream_set_timeout($this->socket, $this->timeout);
    }

    /**
     * Disconnect TCP
     */
    private function disconnectTcp(): void
    {
        if (is_resource($this->socket)) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Parse power status from TCP response
     */
    private function parsePowerStatus(string $response): string
    {
        $response = strtolower(trim($response));
        
        if (strpos($response, 'on') !== false || strpos($response, '1') !== false) {
            return self::POWER_ON;
        } elseif (strpos($response, 'warming') !== false) {
            return self::POWER_WARMING;
        } elseif (strpos($response, 'cooling') !== false) {
            return self::POWER_COOLING;
        } elseif (strpos($response, 'standby') !== false) {
            return self::POWER_STANDBY;
        } else {
            return self::POWER_OFF;
        }
    }

    /**
     * Test connection to projector
     */
    public function testConnection(): bool
    {
        try {
            if ($this->protocol === 'http') {
                $url = "http://{$this->host}:{$this->port}/";
                $context = stream_context_create([
                    'http' => [
                        'timeout' => $this->timeout,
                        'ignore_errors' => true,
                    ],
                ]);
                $response = @file_get_contents($url, false, $context);
                return $response !== false;
            } else {
                $this->connectTcp();
                $this->disconnectTcp();
                return true;
            }
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Destructor - ensure connection is closed
     */
    public function __destruct()
    {
        $this->disconnectTcp();
    }
}
