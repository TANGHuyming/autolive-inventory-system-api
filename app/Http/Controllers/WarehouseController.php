<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateWarehouseRequest;
use App\Http\Requests\WarehouseRequest;
use App\Http\Resources\WarehouseResource;
use App\Models\Warehouse;
use App\Services\WarehouseService;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    private $PAGE = 1;
    private $PAGE_SIZE = 10;

    public function __construct(private readonly WarehouseService $warehouseService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = [
            "name" => $request->input("name"),
            "city" => $request->input("city"),
            "district" => $request->input("district"),
            "commune" => $request->input("commune"),
            "village" => $request->input("village"),
            "street" => $request->input("street"),
            "house_number" => $request->input("house_number"),
            "limit" => $request->input("limit", $this->PAGE_SIZE),
            "page" => $request->input("page", $this->PAGE),
            "searchQuery" => $request->query("searchQuery"),
        ];

        $cacheKey = buildCacheKeyFromQuery("warehouses", $request->query());

        try {
            $warehouses = $this->warehouseService->list($data, $cacheKey, $this->PAGE_SIZE);

            return response()->json($warehouses);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(WarehouseRequest $request)
    {
        $validated = $request->validated();

        try {
            $createdWarehouse = $this->warehouseService->create($validated);

            return response()->json([
                "success" => true,
                "data" => new WarehouseResource($createdWarehouse),
                "message" => "Warehouse registered successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Warehouse $warehouse)
    {
        try {
            $warehouse = $this->warehouseService->show($warehouse);

            return response()->json([
                "success" => true,
                "data" => new WarehouseResource($warehouse),
                "message" => "Warehouse details retrieved successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Warehouse $warehouse, UpdateWarehouseRequest $request)
    {
        $validated = $request->validated();

        try {
            $updatedWarehouse = $this->warehouseService->update($warehouse, $validated);

            return response()->json([
                "success" => true,
                "data" => new WarehouseResource($updatedWarehouse),
                "message" => "Warehouse updated successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Warehouse $warehouse)
    {
        try {
            $this->warehouseService->delete($warehouse);

            return response()->json([
                "success" => true,
                "data" => [],
                "message" => "Warehouse deleted successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }
}
