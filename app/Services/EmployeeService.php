<?php

namespace App\Services;

use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class EmployeeService
{
    public function list(array $filters, string $cacheKey, int $defaultPageSize = 10): array
    {
        return Cache::tags(['employees'])->remember($cacheKey, 60, function () use ($filters, $defaultPageSize) {
            $limit = $filters['limit'] ?? $defaultPageSize;
            $applyFilters = fn (Builder $query): Builder => $this->applyFilters($query, $filters);

            $query = ! empty($filters['searchQuery'])
                ? Employee::search($filters['searchQuery'])->query($applyFilters)
                : $applyFilters(Employee::query());

            $paginated = $query->latest()->paginate($limit);

            return [
                'success' => true,
                'data' => EmployeeResource::collection($paginated),
                'meta' => [
                    'pagination' => [
                        'total_pages' => ceil($paginated->total() / $limit),
                        'current_page' => $paginated->currentPage(),
                        'limit' => $paginated->perPage(),
                    ],
                ],
                'message' => 'Employees retrieved successfully',
            ];
        });
    }

    public function show(Employee $employee): Employee
    {
        return $employee->load(['role', 'employeeDocuments', 'transactions']);
    }

    public function update(Employee $employee, array $validated): Employee
    {
        if (! empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        if (! array_key_exists('method', $validated)) {
            throw new \Exception('method field must be specified in request');
        }

        if (! in_array($validated['method'], ['PUT', 'PATCH'])) {
            throw new \Exception('Invalid method used. Set method to PUT OR PATCH');
        }

        $updatedEmployee = DB::transaction(function () use ($employee, $validated) {
            if (! empty($validated['avatar'])) {
                $avatarPath = Storage::disk('public')->putFile('avatars', $validated['avatar']);
                EmployeeDocument::updateOrCreate([
                    'document_type' => 'avatar',
                ], [
                    'employee_id' => $employee->id,
                    'file_original_name' => $validated['avatar']->getClientOriginalName(),
                    'file_mime_type' => $validated['avatar']->getMimeType(),
                    'file_path' => $avatarPath,
                    'file_size' => $validated['avatar']->getSize(),
                    'document_type' => 'avatar',
                    'status' => 'pending',
                ]);
            }

            $employee->update([
                ...$validated,
                'role_id' => $validated['role_id'] ?? $employee->role_id,
            ]);

            Cache::tags(['employees'])->flush();

            return $employee;
        });

        $updatedEmployee->refresh();

        return $updatedEmployee->load(['role', 'employeeDocuments']);
    }

    public function delete(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee->employeeDocuments()->delete();
            $employee->delete();
            Cache::tags(['employees'])->flush();
        });
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->with(['role'])
            ->when($filters['role'] ?? null, function ($query) use ($filters) {
                return $query->whereHas('role', function ($roleQuery) use ($filters) {
                    return $roleQuery->where('name', $filters['role']);
                });
            });
    }
}
