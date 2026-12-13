<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Http\Requests\CreateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Services\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function login(Request $request)
    {
        try {
            $request->validate([
                "email" => "email|required|string",
                "password" => "string|required",
            ]);

            $user = $this->authService->login($request->only('email', 'password'));

            return response()->json([
                "success" => true,
                "data" => [
                    "employee" => new EmployeeResource($user),
                ],
                "message" => "Login successful",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    public function register(CreateEmployeeRequest $request)
    {
        try {
            $createdEmployee = $this->authService->register($request->validated());

            return response()->json([
                "success" => true,
                "data" => new EmployeeResource($createdEmployee),
                "message" => "New employee registered successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    public function logout(Request $request)
    {
        try {
            $this->authService->logout($request);

            return response()->json([
                "success" => true,
                "data" => [],
                "message" => "Employee logged out successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => $error->getMessage(),
                "message" => "Internal server error",
            ]);
        }
    }

    public function me(Request $request)
    {
        try {
            $employee = $this->authService->currentEmployee();

            return response()->json([
                "success" => true,
                "data" => new EmployeeResource($employee),
                "message" => "Authenticated",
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
