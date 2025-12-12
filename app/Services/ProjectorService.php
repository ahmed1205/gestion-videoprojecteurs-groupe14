<?php

namespace App\Services;

use App\Models\Projector;
use Exception;
use Illuminate\Support\Collection;

/**
 * Service to manage projector operations
 */
class ProjectorService
{
    /**
     * Get protocol client for a projector
     */
    private function getClient(Projector $projector): ProjectorProtocolClient
    {
        $protocol = $projector->protocol ?? 'http';
        $port = $projector->port ?? ($protocol === 'http' ? 80 : 9999);
        
        return new ProjectorProtocolClient(
            $projector->ip_address,
            $port,
            $protocol,
            $projector->password
        );
    }

    /**
     * Test connection to a projector
     */
    public function testConnection(string $ipAddress, ?int $port = null, ?string $protocol = 'http', ?string $password = null): array
    {
        try {
            $port = $port ?? ($protocol === 'http' ? 80 : 9999);
            $client = new ProjectorProtocolClient($ipAddress, $port, $protocol, $password);
            
            if (!$client->testConnection()) {
                return [
                    'success' => false,
                    'message' => 'Unable to connect to projector',
                ];
            }
            
            $info = $client->getProjectorInfo();
            
            return [
                'success' => true,
                'message' => 'Connection successful',
                'data' => $info,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Power on a projector
     */
    public function powerOn(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $success = $client->powerOn();
            
            if ($success) {
                $projector->update(['last_status' => 'powering_on']);
            }
            
            return [
                'success' => $success,
                'message' => $success ? 'Projector is powering on' : 'Failed to power on projector',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Power off a projector
     */
    public function powerOff(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $success = $client->powerOff();
            
            if ($success) {
                $projector->update(['last_status' => 'powering_off']);
            }
            
            return [
                'success' => $success,
                'message' => $success ? 'Projector is powering off' : 'Failed to power off projector',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get projector status
     */
    public function getStatus(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $status = $client->getStatus();
            
            $projector->update(['last_status' => $status['power']]);
            
            return [
                'success' => true,
                'data' => $status,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get complete projector information
     */
    public function getInfo(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $info = $client->getProjectorInfo();
            
            // Update projector database record with latest info
            $projector->update([
                'manufacturer' => $info['manufacturer'] ?? $projector->manufacturer,
                'model' => $info['model'] ?? $projector->model,
                'last_status' => $info['power_status'] ?? $projector->last_status,
            ]);
            
            return [
                'success' => true,
                'data' => $info,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Set input source
     */
    public function setInput(Projector $projector, string $input): array
    {
        try {
            $client = $this->getClient($projector);
            $success = $client->setInput($input);
            
            return [
                'success' => $success,
                'message' => $success ? 'Input changed successfully' : 'Failed to change input',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Mute/Unmute video
     */
    public function muteVideo(Projector $projector, bool $mute): array
    {
        try {
            $client = $this->getClient($projector);
            $success = $client->setMute($mute);
            
            return [
                'success' => $success,
                'message' => $success ? ($mute ? 'Video muted' : 'Video unmuted') : 'Failed to change mute status',
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Batch operation - power on multiple projectors
     */
    public function batchPowerOn(Collection $projectors): array
    {
        $results = [];
        
        foreach ($projectors as $projector) {
            $results[$projector->id] = $this->powerOn($projector);
        }
        
        return $results;
    }

    /**
     * Batch operation - power off multiple projectors
     */
    public function batchPowerOff(Collection $projectors): array
    {
        $results = [];
        
        foreach ($projectors as $projector) {
            $results[$projector->id] = $this->powerOff($projector);
        }
        
        return $results;
    }

    /**
     * Synchronize projector info from device
     */
    public function syncProjectorInfo(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $info = $client->getProjectorInfo();
            
            $projector->update([
                'name' => $info['name'] ?? $projector->name,
                'manufacturer' => $info['manufacturer'] ?? $projector->manufacturer,
                'model' => $info['model'] ?? $projector->model,
                'last_status' => $info['power_status'] ?? $projector->last_status,
            ]);
            
            return [
                'success' => true,
                'message' => 'Projector info synchronized',
                'data' => $projector->fresh(),
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }
}
