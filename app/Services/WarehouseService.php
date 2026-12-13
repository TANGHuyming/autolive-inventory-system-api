<?php

namespace App\Services;

use App\Http\Resources\WarehouseResource;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WarehouseService
{
    private const FILTERABLE_FIELDS = [
        'name',
        'city',
        'district',
        'commune',
        'village',
        'street',
        'house_number',
    ];

    /**
     * Retrieve paginated, cached warehouses matching the given filters.
     */
    public function list(array $filters, string $cacheKey, int $defaultPageSize = 10): array
    {
        return Cache::tags(['warehouses'])->remember($cacheKey, 60, function () use ($filters, $defaultPageSize) {
            $limit = $filters['limit'] ?? $defaultPageSize;
            $applyFilters = fn (Builder $query): Builder => $this->applyFilters($query, $filters);

            $query = ! empty($filters['searchQuery'])
                ? Warehouse::search($filters['searchQuery'])->query($applyFilters)
                : $applyFilters(Warehouse::query());

            $paginated = $query->latest()->paginate($limit);

            return [
                'success' => true,
                'data' => WarehouseResource::collection($paginated),
                'meta' => [
                    'pagination' => [
                        'total_pages' => $paginated->lastPage(),
                        'current_page' => $paginated->currentPage(),
                        'limit' => $paginated->perPage(),
                    ],
                ],
                'message' => 'Warehouses retrieved successfully',
            ];
        });
    }

    /**
     * Create a new warehouse and invalidate the warehouses cache.
     */
    public function create(array $data): Warehouse
    {
        return DB::transaction(function () use ($data) {
            $warehouse = Warehouse::create($data);
            Cache::tags(['warehouses'])->flush();

            return $warehouse;
        });
    }

    /**
     * Load relations for displaying a single warehouse.
     */
    public function show(Warehouse $warehouse): Warehouse
    {
        return $warehouse->load(['bays.shelves']);
    }

    /**
     * Update a warehouse, invalidate cache, and return the refreshed model.
     */
    public function update(Warehouse $warehouse, array $data): Warehouse
    {
        DB::transaction(function () use ($warehouse, $data) {
            $warehouse->update($data);
            Cache::tags(['warehouses'])->flush();
        });

        $warehouse->refresh();
        $warehouse->load(['bays']);

        return $warehouse;
    }

    /**
     * Delete a warehouse and invalidate the warehouses cache.
     */
    public function delete(Warehouse $warehouse): void
    {
        DB::transaction(function () use ($warehouse) {
            $warehouse->delete();
            Cache::tags(['warehouses'])->flush();
        });
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        $query->with(['bays.shelves']);

        foreach (self::FILTERABLE_FIELDS as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, 'ILIKE', $filters[$field]);
            }
        }

        return $query;
    }
}
