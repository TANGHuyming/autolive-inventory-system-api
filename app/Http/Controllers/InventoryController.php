<?php

namespace App\Http\Controllers;

use App\Http\Requests\InventoryRequest;
use App\Http\Requests\UpdateInventoryRequest;
use App\Http\Resources\InventoryResource;
use App\Models\Inventory;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function __construct(private readonly InventoryService $inventoryService)
    {
    }

    public function indexUpToDate(Request $request)
    {
        try {
            $inventories = $this->inventoryService->listUpToDate((int) ($request->input('limit') ?? 10));

            return response()->json([
                "success" => true,
                "data" => InventoryResource::collection($inventories),
                "meta" => [
                    'pagination' => [
                        "total" => Inventory::count(),
                    ],
                ],
                "message" => "Inventories retrieved successfully",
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
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = [
            "searchQuery" => $request->input("searchQuery"),
            "limit" => (int) ($request->input("limit") ?? 10),
            "page" => (int) ($request->input("page") ?? 1),
            "shelfId" => $request->input("shelfId"),
            "makeId" => $request->query("make"),
            "modelId" => $request->query("model"),
            "yearRange" => $request->query("yearRange"),
        ];

        $cacheKey = buildCacheKeyFromQuery("inventories", $request->query());

        try {
            $inventories = $this->inventoryService->list($data, $cacheKey);

            return response()->json($inventories);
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
    public function store(InventoryRequest $request)
    {
        try {
            $createdInventories = $this->inventoryService->create($request->validated());

            return response()->json([
                "success" => true,
                "data" => InventoryResource::collection($createdInventories),
                "message" => "Item created successfully",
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
    public function show(Inventory $inventory, Request $request)
    {
        try {
            $inventory = $this->inventoryService->show($inventory);

            return response()->json([
                "success" => true,
                "data" => new InventoryResource($inventory),
                "message" => "Item details queried successfully",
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
    public function update(Inventory $inventory, UpdateInventoryRequest $request)
    {
        try {
            $updatedItem = $this->inventoryService->update($inventory, $request->validated());

            return response()->json([
                "success" => true,
                "data" => new InventoryResource($updatedItem),
                "message" => "Item updated successfully",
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
    public function destroy(Inventory $inventory)
    {
        try {
            $this->inventoryService->delete($inventory);

            return response()->json([
                "success" => true,
                "data" => [],
                "message" => "Item deleted successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    public function summary()
    {
        try {
            $summary = $this->inventoryService->summary();

            return response()->json([
                "success" => true,
                "data" => $summary,
                "message" => "Transaction details retrieved successfully",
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
