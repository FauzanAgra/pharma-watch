<?php

namespace App\Http\Controllers;

use App\Models\StorageLocation;
use App\Services\ShelfHeatmapService;
use Illuminate\Http\JsonResponse;

class ShelfInspectorController extends Controller
{
    public function __construct(
        private readonly ShelfHeatmapService $heatmapService,
    ) {}

    public function show(StorageLocation $location): JsonResponse
    {
        return response()->json(
            $this->heatmapService->inspectLocation($location),
        );
    }
}
