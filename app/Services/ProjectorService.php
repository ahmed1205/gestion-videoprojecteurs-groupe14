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
     * Get PJLink client for a projector
     */
    private function getClient(Projector $projector): PJLinkClient
    {
        return new PJLinkClient(
            $projector->ip_address,
            $projector->port ?? 4352,
            $projector->password
        );
    }

    /**
     * Test connection to a projector
     */
    public function testConnection(string $ipAddress, ?int $port = null, ?string $password = null): array
    {
        // Increase timeout for slow projectors
        set_time_limit(120);
        
        try {
            $client = new PJLinkClient($ipAddress, $port ?? 4352, $password);
            
            // Just get basic info for connection test (faster)
            $info = [
                'name' => $client->getName(),
                'manufacturer' => $client->getManufacturer(),
                'power' => $client->getPowerStatus(),
            ];
            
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
            $powerStatus = $client->getPowerStatus();
            
            $projector->update(['last_status' => $powerStatus['status']]);
            
            return [
                'success' => true,
                'data' => $powerStatus,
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
                'last_status' => $info['power']['status'] ?? $projector->last_status,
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
    public function setInput(Projector $projector, string $inputType, int $inputNumber): array
    {
        try {
            $client = $this->getClient($projector);
            $success = $client->setInput($inputType, $inputNumber);
            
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
     * Get current input
     */
    public function getInput(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $input = $client->getInput();
            
            return [
                'success' => true,
                'data' => $input,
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
            $success = $client->muteVideo($mute);
            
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
     * Get lamp status
     */
    public function getLampStatus(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $lamps = $client->getLampStatus();
            
            return [
                'success' => true,
                'data' => $lamps,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get error status
     */
    public function getErrorStatus(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $errors = $client->getErrorStatus();
            
            return [
                'success' => true,
                'data' => $errors,
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Get available inputs
     */
    public function getAvailableInputs(Projector $projector): array
    {
        try {
            $client = $this->getClient($projector);
            $inputs = $client->getInputList();
            
            return [
                'success' => true,
                'data' => $inputs,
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
                'last_status' => $info['power']['status'] ?? $projector->last_status,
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
