<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    private $PAGE = 1;
    private $PAGE_SIZE = 10;

    public function __construct(private readonly EmployeeService $employeeService)
    {
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $data = [
            "searchQuery" => $request->input("searchQuery"),
            "limit" => $request->input("limit", $this->PAGE_SIZE),
            "page" => $request->input("page", $this->PAGE),
            "first_name" => $request->input("first_name"),
            "last_name" => $request->input("last_name"),
            "email" => $request->input("email"),
            "telephone" => $request->input("telephone"),
            "role" => $request->query("role"),
        ];

        $cacheKey = buildCacheKeyFromQuery("employees", $request->query());

        try {
            $employees = $this->employeeService->list($data, $cacheKey, $this->PAGE_SIZE);

            return response()->json($employees);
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
    public function show(Employee $employee)
    {
        try {
            $employee = $this->employeeService->show($employee);

            return response()->json([
                "success" => true,
                "data" => new EmployeeResource($employee),
                "message" => "Employee details retrieved successfully",
            ]);
        } catch (\Throwable $error) {
            return response()->json([
                "success" => false,
                "data" => [],
                "message" => "Internal server error",
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee)
    {
        try {
            $updatedEmployee = $this->employeeService->update($employee, $request->validated());

            return response()->json([
                "success" => true,
                "data" => new EmployeeResource($updatedEmployee),
                "message" => "Employee updated successfully",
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
    public function destroy(Employee $employee)
    {
        try {
            $this->employeeService->delete($employee);

            return response()->json([
                "success" => true,
                "data" => [],
                "message" => "Employee deleted successfully",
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
