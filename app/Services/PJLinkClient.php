<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

/**
 * PJLink Protocol Client Implementation
 * Supports PJLink Class 1 commands for projector control
 */
class PJLinkClient
{
    private $host;
    private $port;
    private $password;
    private $socket;
    private $timeout = 10;
    private $authHash = null;

    // PJLink Commands
    const CMD_POWER = 'POWR';
    const CMD_INPUT = 'INPT';
    const CMD_MUTE_VIDEO = 'AVMT';
    const CMD_ERROR_STATUS = 'ERST';
    const CMD_LAMP_STATUS = 'LAMP';
    const CMD_INPUT_LIST = 'INST';
    const CMD_NAME = 'NAME';
    const CMD_MANUFACTURER = 'INF1';
    const CMD_MODEL = 'INF2';
    const CMD_INFO = 'INFO';

    // Power Status
    const POWER_OFF = '0';
    const POWER_ON = '1';
    const POWER_COOLING = '2';
    const POWER_WARMUP = '3';

    // Input Types
    const INPUT_RGB = '1';
    const INPUT_VIDEO = '2';
    const INPUT_DIGITAL = '3';
    const INPUT_STORAGE = '4';
    const INPUT_NETWORK = '5';

    // Mute Status
    const MUTE_VIDEO_OFF = '30';
    const MUTE_VIDEO_ON = '31';
    const MUTE_AUDIO_OFF = '20';
    const MUTE_AUDIO_ON = '21';
    const MUTE_AV_OFF = '30';
    const MUTE_AV_ON = '31';

    public function __construct(string $host, int $port = 4352, ?string $password = null)
    {
        $this->host = $host;
        $this->port = $port;
        $this->password = $password;
    }

    /**
     * Connect to the projector
     */
    private function connect(): void
    {
        Log::info("PJLink: Attempting to connect to {$this->host}:{$this->port}");
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        
        if (!$this->socket) {
            Log::error("PJLink: Failed to connect - {$errstr} ({$errno})");
            throw new Exception("Failed to connect to projector at {$this->host}:{$this->port} - {$errstr} ({$errno})");
        }

        Log::info("PJLink: Socket connected successfully");
        stream_set_timeout($this->socket, $this->timeout);

        // Read initial handshake
        Log::info("PJLink: Reading handshake...");
        $response = fgets($this->socket, 128);
        
        if (!$response) {
            Log::error("PJLink: No handshake response received");
            $this->disconnect();
            throw new Exception("No response from projector during handshake");
        }

        Log::info("PJLink: Handshake received: " . trim($response));

        // Check if authentication is required
        if (strpos($response, 'PJLINK 1') === 0) {
            $authData = trim(substr($response, 9));
            Log::info("PJLink: Auth data: {$authData}");
            
            if ($authData !== '0') {
                // Authentication required
                if (empty($this->password)) {
                    $this->disconnect();
                    throw new Exception("Projector requires authentication but no password provided");
                }
                
                Log::info("PJLink: Authentication required, password provided");
                // Generate MD5 hash for authentication
                $this->authHash = md5($authData . $this->password);
                Log::info("PJLink: Auth hash generated: {$this->authHash}");
                return; // Authentication will be included in command
            }
        }
    }

    /**
     * Disconnect from the projector
     */
    private function disconnect(): void
    {
        if ($this->socket) {
            fclose($this->socket);
            $this->socket = null;
        }
    }

    /**
     * Send a command to the projector
     */
    private function sendCommand(string $command, ?string $parameter = null): string
    {
        Log::info("PJLink: Attempting to connect to {$this->host}:{$this->port}");
        $this->socket = @fsockopen($this->host, $this->port, $errno, $errstr, $this->timeout);
        
        if (!$this->socket) {
            Log::error("PJLink: Failed to connect - {$errstr} ({$errno})");
            throw new Exception("Failed to connect to projector at {$this->host}:{$this->port} - {$errstr} ({$errno})");
        }

        try {
            Log::info("PJLink: Socket connected successfully");
            stream_set_timeout($this->socket, $this->timeout);

            // Read initial handshake
            Log::info("PJLink: Reading handshake...");
            $handshake = fgets($this->socket, 128);
            
            if (!$handshake) {
                Log::error("PJLink: No handshake response received");
                throw new Exception("No response from projector during handshake");
            }

            Log::info("PJLink: Handshake received: " . trim($handshake));

            // Build command string
            $cmdString = '';
            
            // Check if authentication is required
            if (strpos($handshake, 'PJLINK 1') === 0) {
                $authData = trim(substr($handshake, 9));
                Log::info("PJLink: Auth data: {$authData}");
                
                if ($authData !== '0') {
                    // Authentication required
                    if (empty($this->password)) {
                        throw new Exception("Projector requires authentication but no password provided");
                    }
                    
                    Log::info("PJLink: Authentication required, generating hash");
                    $authHash = md5($authData . $this->password);
                    $cmdString = $authHash;
                    Log::info("PJLink: Auth hash: {$authHash}");
                }
            }
            
            $cmdString .= '%1' . $command;
            
            if ($parameter !== null) {
                $cmdString .= ' ' . $parameter;
            }
            
            $cmdString .= "\r";

            Log::info("PJLink: Sending command: " . json_encode($cmdString));
            
            // Send command immediately after handshake
            $bytes = fwrite($this->socket, $cmdString);
            fflush($this->socket);
            Log::info("PJLink: Command sent, {$bytes} bytes written");

            // Read response immediately (keep blocking mode)
            Log::info("PJLink: Waiting for response...");
            $response = fgets($this->socket, 256);
            
            // Reset to blocking
            stream_set_blocking($this->socket, true);
            
            if (!$response || $response === false) {
                $info = stream_get_meta_data($this->socket);
                Log::error("PJLink: No response received from projector. Stream info: " . json_encode($info));
                throw new Exception("No response received from projector");
            }

            $response = trim($response);
            Log::info("PJLink: Response received: {$response}");

            // Parse response
            if (strpos($response, '%1') === 0) {
                $response = substr($response, 2);
            }

            // Check for errors
            if (strpos($response, 'ERR') === 0) {
                throw new Exception($this->getErrorMessage($response));
            }

            // Extract response data
            if (strpos($response, $command . '=') === 0) {
                return substr($response, strlen($command) + 1);
            }

            return $response;
        } finally {
            $this->disconnect();
        }
    }

    /**
     * Get error message from error code
     */
    private function getErrorMessage(string $errorCode): string
    {
        $errors = [
            'ERR1' => 'Undefined command',
            'ERR2' => 'Out of parameter',
            'ERR3' => 'Unavailable time',
            'ERR4' => 'Projector/Display failure',
            'ERRA' => 'Authentication error',
        ];

        return $errors[$errorCode] ?? "Unknown error: {$errorCode}";
    }

    /**
     * Power on the projector
     */
    public function powerOn(): bool
    {
        $response = $this->sendCommand(self::CMD_POWER, self::POWER_ON);
        return $response === 'OK';
    }

    /**
     * Power off the projector
     */
    public function powerOff(): bool
    {
        $response = $this->sendCommand(self::CMD_POWER, self::POWER_OFF);
        return $response === 'OK';
    }

    /**
     * Get power status
     */
    public function getPowerStatus(): array
    {
        $response = $this->sendCommand(self::CMD_POWER, '?');
        
        $statuses = [
            self::POWER_OFF => 'off',
            self::POWER_ON => 'on',
            self::POWER_COOLING => 'cooling',
            self::POWER_WARMUP => 'warming_up',
        ];

        return [
            'status' => $statuses[$response] ?? 'unknown',
            'code' => $response,
        ];
    }

    /**
     * Set input source
     */
    public function setInput(string $inputType, int $inputNumber): bool
    {
        $parameter = $inputType . $inputNumber;
        $response = $this->sendCommand(self::CMD_INPUT, $parameter);
        return $response === 'OK';
    }

    /**
     * Get current input
     */
    public function getInput(): array
    {
        $response = $this->sendCommand(self::CMD_INPUT, '?');
        
        return [
            'type' => substr($response, 0, 1),
            'number' => substr($response, 1),
        ];
    }

    /**
     * Mute/Unmute video
     */
    public function muteVideo(bool $mute): bool
    {
        $parameter = $mute ? self::MUTE_VIDEO_ON : self::MUTE_VIDEO_OFF;
        $response = $this->sendCommand(self::CMD_MUTE_VIDEO, $parameter);
        return $response === 'OK';
    }

    /**
     * Get projector name
     */
    public function getName(): string
    {
        return $this->sendCommand(self::CMD_NAME, '?');
    }

    /**
     * Get manufacturer name
     */
    public function getManufacturer(): string
    {
        return $this->sendCommand(self::CMD_MANUFACTURER, '?');
    }

    /**
     * Get model name
     */
    public function getModel(): string
    {
        return $this->sendCommand(self::CMD_MODEL, '?');
    }

    /**
     * Get other information
     */
    public function getInfo(): string
    {
        return $this->sendCommand(self::CMD_INFO, '?');
    }

    /**
     * Get lamp status
     */
    public function getLampStatus(): array
    {
        $response = $this->sendCommand(self::CMD_LAMP_STATUS, '?');
        $parts = explode(' ', $response);
        
        $lamps = [];
        for ($i = 0; $i < count($parts); $i += 2) {
            if (isset($parts[$i]) && isset($parts[$i + 1])) {
                $lamps[] = [
                    'hours' => (int)$parts[$i],
                    'active' => $parts[$i + 1] === '1',
                ];
            }
        }

        return $lamps;
    }

    /**
     * Get error status
     */
    public function getErrorStatus(): array
    {
        $response = $this->sendCommand(self::CMD_ERROR_STATUS, '?');
        
        // Response format: XXXXXX (6 digits)
        // Fan, Lamp, Temperature, Cover, Filter, Other
        $errors = [
            'fan' => substr($response, 0, 1),
            'lamp' => substr($response, 1, 1),
            'temperature' => substr($response, 2, 1),
            'cover' => substr($response, 3, 1),
            'filter' => substr($response, 4, 1),
            'other' => substr($response, 5, 1),
        ];

        $statuses = [
            '0' => 'ok',
            '1' => 'warning',
            '2' => 'error',
        ];

        foreach ($errors as $key => $value) {
            $errors[$key] = $statuses[$value] ?? 'unknown';
        }

        return $errors;
    }

    /**
     * Get available input list
     */
    public function getInputList(): array
    {
        $response = $this->sendCommand(self::CMD_INPUT_LIST, '?');
        $inputs = explode(' ', $response);
        
        $inputList = [];
        foreach ($inputs as $input) {
            if (!empty($input)) {
                $inputList[] = [
                    'type' => substr($input, 0, 1),
                    'number' => substr($input, 1),
                ];
            }
        }

        return $inputList;
    }

    /**
     * Get complete projector information
     */
    public function getProjectorInfo(): array
    {
        return [
            'name' => $this->getName(),
            'manufacturer' => $this->getManufacturer(),
            'model' => $this->getModel(),
            'info' => $this->getInfo(),
            'power' => $this->getPowerStatus(),
            'input' => $this->getInput(),
            'lamps' => $this->getLampStatus(),
            'errors' => $this->getErrorStatus(),
            'available_inputs' => $this->getInputList(),
        ];
    }

    /**
     * Set connection timeout
     */
    public function setTimeout(int $timeout): void
    {
        $this->timeout = $timeout;
    }
}
