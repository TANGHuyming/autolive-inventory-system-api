<?php

namespace App\Http\Controllers;

use App\Http\Resources\MakeResource;
use App\Services\MakeService;
use Illuminate\Http\Request;

class MakeController extends Controller
{
    public function __construct(private readonly MakeService $makeService)
    {
    }

    public function index(Request $request)
    {
        try {
            $makes = $this->makeService->list();

            return response()->json([
                "success" => true,
                "data" => MakeResource::collection($makes),
                "message" => 'Makes retrieved successfully',
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => 'Internal server error',
            ]);
        }
    }
}
