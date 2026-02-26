<?php

namespace App\Http\Controllers;

use App\Models\Projector;
use App\Services\ProjectorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectorController extends Controller
{
    private ProjectorService $projectorService;

    public function __construct(ProjectorService $projectorService)
    {
        $this->projectorService = $projectorService;
    }

    /**
     * Get all projectors
     */
    public function index(Request $request): JsonResponse
    {
        $query = Projector::query();

        // Filter by location
        if ($request->has('location')) {
            $query->byLocation($request->location);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter active only
        if ($request->boolean('active_only')) {
            $query->active();
        }

        $projectors = $query->get();

        return response()->json([
            'success' => true,
            'data' => $projectors,
        ]);
    }

    /**
     * Get a single projector with detailed information
     * Automatically fetches real-time data from the device
     */
    public function show(Projector $projector): JsonResponse
    {
        // Get real-time information from the device
        $liveInfo = $this->projectorService->getInfo($projector);
        $status = $this->projectorService->getStatus($projector);
        $lampStatus = $this->projectorService->getLampStatus($projector);
        $errorStatus = $this->projectorService->getErrorStatus($projector);

        // Merge database info with live data
        $detailedData = [
            'id' => $projector->id,
            'name' => $projector->name,
            'ip_address' => $projector->ip_address,
            'port' => $projector->port,
            'location' => $projector->location,
            'manufacturer' => $projector->manufacturer,
            'model' => $projector->model,
            'is_active' => $projector->is_active,
            'created_at' => $projector->created_at,
            'updated_at' => $projector->updated_at,
            
            // Live data
            'live_status' => $status['success'] ? $status['data'] : null,
            'live_info' => $liveInfo['success'] ? $liveInfo['data'] : null,
            'lamp_status' => $lampStatus['success'] ? $lampStatus['data'] : null,
            'error_status' => $errorStatus['success'] ? $errorStatus['data'] : null,
            
            // Connection status
            'is_online' => $status['success'],
            'last_check' => now()->toIso8601String(),
        ];

        return response()->json([
            'success' => true,
            'data' => $detailedData,
        ]);
    }

    /**
     * Create a new projector
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'ip_address' => 'required|ip',
            'port' => 'nullable|integer|min:1|max:65535',
            'password' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $projector = Projector::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Projector created successfully',
            'data' => $projector,
        ], 201);
    }

    /**
     * Update a projector
     */
    public function update(Request $request, Projector $projector): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'ip_address' => 'sometimes|ip',
            'port' => 'nullable|integer|min:1|max:65535',
            'password' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);

        $projector->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Projector updated successfully',
            'data' => $projector,
        ]);
    }

    /**
     * Delete a projector
     */
    public function destroy(Projector $projector): JsonResponse
    {
        $projector->delete();

        return response()->json([
            'success' => true,
            'message' => 'Projector deleted successfully',
        ]);
    }

    /**
     * Test connection to a projector
     */
    public function testConnection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ip_address' => 'required|ip',
            'port' => 'nullable|integer|min:1|max:65535',
            'password' => 'nullable|string',
        ]);

        $result = $this->projectorService->testConnection(
            $validated['ip_address'],
            $validated['port'] ?? null,
            $validated['password'] ?? null
        );

        return response()->json($result);
    }

    /**
     * Power on a projector
     */
    public function powerOn(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->powerOn($projector);
        return response()->json($result);
    }

    /**
     * Power off a projector
     */
    public function powerOff(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->powerOff($projector);
        return response()->json($result);
    }

    /**
     * Get projector status
     */
    public function status(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->getStatus($projector);
        return response()->json($result);
    }

    /**
     * Get complete projector information
     */
    public function info(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->getInfo($projector);
        return response()->json($result);
    }

    /**
     * Set input source
     */
    public function setInput(Request $request, Projector $projector): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['1', '2', '3', '4', '5'])],
            'number' => 'required|integer|min:1|max:9',
        ]);

        $result = $this->projectorService->setInput(
            $projector,
            $validated['type'],
            $validated['number']
        );

        return response()->json($result);
    }

    /**
     * Get current input
     */
    public function getInput(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->getInput($projector);
        return response()->json($result);
    }

    /**
     * Mute/Unmute video
     */
    public function muteVideo(Request $request, Projector $projector): JsonResponse
    {
        $validated = $request->validate([
            'mute' => 'required|boolean',
        ]);

        $result = $this->projectorService->muteVideo($projector, $validated['mute']);
        return response()->json($result);
    }

    /**
     * Get lamp status
     */
    public function lampStatus(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->getLampStatus($projector);
        return response()->json($result);
    }

    /**
     * Get error status
     */
    public function errorStatus(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->getErrorStatus($projector);
        return response()->json($result);
    }

    /**
     * Get available inputs
     */
    public function availableInputs(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->getAvailableInputs($projector);
        return response()->json($result);
    }

    /**
     * Synchronize projector info from device
     */
    public function sync(Projector $projector): JsonResponse
    {
        $result = $this->projectorService->syncProjectorInfo($projector);
        return response()->json($result);
    }

    /**
     * Batch power on projectors
     */
    public function batchPowerOn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'projector_ids' => 'required|array',
            'projector_ids.*' => 'exists:projectors,id',
        ]);

        $projectors = Projector::whereIn('id', $validated['projector_ids'])->get();
        $results = $this->projectorService->batchPowerOn($projectors);

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    /**
     * Batch power off projectors
     */
    public function batchPowerOff(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'projector_ids' => 'required|array',
            'projector_ids.*' => 'exists:projectors,id',
        ]);

        $projectors = Projector::whereIn('id', $validated['projector_ids'])->get();
        $results = $this->projectorService->batchPowerOff($projectors);

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }
}
