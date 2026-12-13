<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateBayRequest;
use App\Http\Requests\UpdateBayRequest;
use App\Http\Resources\BayResource;
use App\Models\Bay;
use App\Services\BayService;
use Illuminate\Http\Request;

class BayController extends Controller
{
    private $PAGE_SIZE = 10;

    public function __construct(private readonly BayService $bayService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $pageSize = (int) $request->input("page_size", $this->PAGE_SIZE);
            $bays = $this->bayService->list($pageSize);

            return response()->json([
                'success' => true,
                'data' => BayResource::collection($bays),
                'message' => 'Bays retrieved successfully',
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                'success' => false,
                'data' => $error->getMessage(),
                'message' => 'Internal server error',
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateBayRequest $request)
    {
        try {
            $createdBay = $this->bayService->create($request->validated());

            return response()->json([
                'success' => true,
                'data' => new BayResource($createdBay),
                'message' => 'Bay created successfully',
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                'success' => false,
                'data' => $error->getMessage(),
                'message' => 'Internal server error',
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Bay $bay)
    {
        try {
            $bay = $this->bayService->show($bay);

            return response()->json([
                'success' => true,
                'data' => new BayResource($bay),
                'message' => 'Bay details retrieved successfully',
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                'success' => false,
                'data' => $error->getMessage(),
                'message' => 'Internal server error',
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateBayRequest $request, Bay $bay)
    {
        try {
            $updatedBay = $this->bayService->update($bay, $request->validated());

            return response()->json([
                'success' => true,
                'data' => new BayResource($updatedBay),
                'message' => 'Bay updated successfully',
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                'success' => false,
                'data' => $error->getMessage(),
                'message' => 'Internal server error',
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Bay $bay)
    {
        try {
            $this->bayService->delete($bay);

            return response()->json([
                'success' => true,
                'data' => [],
                'message' => 'Bay deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data' => $e->getMessage(),
                'message' => 'Internal server error',
            ]);
        }
    }
}
