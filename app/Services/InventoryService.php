<?php

namespace App\Services;

use App\Http\Resources\InventoryResource;
use App\Models\Inventory;
use App\Models\InventoryDocument;
use App\Models\Shelf;
use App\Models\Year;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InventoryService
{
    public function listUpToDate(int $limit = 10): LengthAwarePaginator
    {
        return Inventory::query()
            ->with(['shelves.bay.warehouse', 'years.carModel.make'])
            ->latest()
            ->paginate($limit);
    }

    public function list(array $filters, string $cacheKey): array
    {
        return Cache::tags(['inventories'])->remember($cacheKey, 60, function () use ($filters) {
            $applyFilters = fn (Builder $query): Builder => $this->applyFilters($query, $filters);

            $query = ! empty($filters['searchQuery'])
                ? Inventory::search($filters['searchQuery'])->query($applyFilters)
                : $applyFilters(Inventory::query());

            $paginated = $query
                ->latest()
                ->paginate($filters['limit']);

            return [
                'success' => true,
                'data' => InventoryResource::collection($paginated),
                'meta' => [
                    'pagination' => [
                        'total_pages' => $paginated->lastPage(),
                        'current_page' => $paginated->currentPage(),
                        'limit' => $paginated->perPage(),
                    ],
                ],
                'message' => 'Inventories retrieved successfully',
            ];
        });
    }

    public function create(array $validated): Collection
    {
        if (! array_key_exists('method', $validated)) {
            throw new \Exception('method field must be specified in request');
        }

        if (! in_array($validated['method'], ['POST'])) {
            throw new \Exception('Invalid method used. Set method to POST');
        }

        $createdInventories = DB::transaction(function () use ($validated) {
            return collect($validated['items'])->map(function ($item) {
                $newItem = Inventory::create([
                    'nameEn' => $item['nameEn'],
                    'nameKh' => $item['nameKh'] ?? null,
                    'code' => $item['code'],
                    'buying_price' => $item['buying_price'] ?? 0,
                    'selling_price' => $item['selling_price'] ?? 0,
                ]);

                foreach ($this->resolveYears($item['yearRange'], $item['model'], $item['make']) as $year) {
                    $newItem->years()->attach($year->id);
                }

                $shelf = $this->resolveShelf($item['shelf'], $item['bay'], $item['warehouse']);
                $newItem->shelves()->attach($shelf->id, [
                    'stock_quantity' => $item['stock_quantity'],
                ]);

                if (! empty($item['item_image'])) {
                    $itemImagePath = Storage::disk('public')->putFile('items', $item['item_image']);
                    InventoryDocument::create([
                        'inventory_id' => $newItem->id,
                        'file_original_name' => $item['item_image']->getClientOriginalName(),
                        'file_mime_type' => $item['item_image']->getMimeType(),
                        'file_size' => $item['item_image']->getSize(),
                        'file_path' => $itemImagePath,
                        'document_type' => 'image',
                        'status' => 'pending',
                    ]);
                }

                Cache::tags(['inventories'])->flush();

                return $newItem;
            });
        });

        $collection = Collection::make($createdInventories);
        $collection->load(['shelves.bay.warehouse', 'inventoryDocuments', 'years.carModel.make']);

        return $collection;
    }

    public function show(Inventory $inventory): Inventory
    {
        return $inventory->load(['shelves.bay.warehouse', 'transactions.employee', 'years.carModel.make', 'inventoryDocuments']);
    }

    public function update(Inventory $inventory, array $validated): Inventory
    {
        if (! array_key_exists('method', $validated)) {
            throw new \Exception('method field must be specified in request');
        }

        if (! in_array($validated['method'], ['PUT', 'PATCH'])) {
            throw new \Exception('Invalid method used. Set method to PUT OR PATCH');
        }

        $updatedItem = DB::transaction(function () use ($inventory, $validated) {
            if (! empty($validated['item_image'])) {
                $itemImagePath = Storage::disk('public')->putFile('items', $validated['item_image']);
                $itemImage = $inventory->inventoryDocuments()->where('document_type', 'image')->first();
                $payload = [
                    'inventory_id' => $inventory->id,
                    'file_original_name' => $validated['item_image']->getClientOriginalName(),
                    'file_mime_type' => $validated['item_image']->getMimeType(),
                    'file_size' => $validated['item_image']->getSize(),
                    'file_path' => $itemImagePath,
                    'document_type' => 'image',
                    'status' => 'pending',
                ];

                if (empty($itemImage)) {
                    InventoryDocument::create($payload);
                } else {
                    $itemImage->update($payload);
                }
            }

            $inventory->update($validated);

            $newYears = $this->resolveYears($validated['yearRange'], $validated['model'], $validated['make']);
            $inventory->years()->sync($newYears);

            $queriedShelf = $this->resolveShelf($validated['shelf'], $validated['bay'], $validated['warehouse']);
            $inventory->shelves()->sync($queriedShelf->id, [
                'stock_quantity' => $validated['stock_quantity'],
            ]);

            Cache::tags(['inventories'])->flush();

            return $inventory;
        });

        return $updatedItem->load(['shelves.bay.warehouse', 'inventoryDocuments', 'years.carModel.make']);
    }

    public function delete(Inventory $inventory): void
    {
        DB::transaction(function () use ($inventory) {
            $inventory->years()->sync([]);
            $inventory->shelves()->sync([]);
            $inventory->inventoryDocuments()->delete();

            $inventory->delete();
            Cache::tags(['inventories'])->flush();
        });
    }

    public function summary(): array
    {
        $cacheKey = buildCacheKeyFromQuery('inventories_summary', []);

        return Cache::tags(['inventories'])->remember($cacheKey, 60, function () {
            return [
                'total_count' => Inventory::query()->count(),
            ];
        });
    }

    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->with(['shelves.bay.warehouse', 'years.carModel.make'])
            ->when(! empty($filters['shelfId']), function ($query) use ($filters) {
                return $query->where('shelves.id', $filters['shelfId']);
            })
            ->when(! empty($filters['makeId']), function ($query) use ($filters) {
                return $query->whereHas('years.carModel.make', function ($makeQuery) use ($filters) {
                    return $makeQuery->where('makes.id', $filters['makeId']);
                });
            })
            ->when(! empty($filters['modelId']), function ($query) use ($filters) {
                return $query->whereHas('years.carModel', function ($modelQuery) use ($filters) {
                    return $modelQuery->where('car_models.id', $filters['modelId']);
                });
            })
            ->when(! empty($filters['yearRange']), function ($query) use ($filters) {
                return $query->whereHas('years', function ($yearQuery) use ($filters) {
                    $startYear = (int) ($filters['yearRange'][0] ?? 0);
                    $endYear = (int) ($filters['yearRange'][1] ?? 0);

                    return $yearQuery->whereBetween('year', [$startYear, $endYear]);
                });
            });
    }

    private function resolveYears(array $yearRange, string $model, string $make): \Illuminate\Support\Collection
    {
        return collect($yearRange)->map(function ($year) use ($model, $make) {
            return Year::query()
                ->with(['carModel.make'])
                ->when(! empty($year), function ($yearQuery) use ($year, $model, $make) {
                    return $yearQuery
                        ->where('year', $year)
                        ->whereHas('carModel', function ($modelQuery) use ($model) {
                            return $modelQuery->where('name', $model);
                        })
                        ->whereHas('carModel.make', function ($makeQuery) use ($make) {
                            return $makeQuery->where('name', $make);
                        });
                })
                ->first();
        })->filter();
    }

    private function resolveShelf(?string $shelf, string $bay, string $warehouse): ?Shelf
    {
        return Shelf::query()
            ->with(['bay.warehouse'])
            ->when(! empty($shelf), function ($shelfQuery) use ($shelf, $bay, $warehouse) {
                return $shelfQuery
                    ->where('name', $shelf)
                    ->whereHas('bay', function ($bayQuery) use ($bay) {
                        return $bayQuery->where('name', $bay);
                    })
                    ->whereHas('bay.warehouse', function ($warehouseQuery) use ($warehouse) {
                        return $warehouseQuery->where('name', $warehouse);
                    });
            })
            ->first();
    }
}
