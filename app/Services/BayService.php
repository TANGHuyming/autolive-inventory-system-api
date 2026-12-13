<?php

namespace App\Services;

use App\Models\Bay;
use App\Models\Shelf;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class BayService
{
    public function list(int $pageSize = 10): LengthAwarePaginator
    {
        return Bay::query()->latest()->paginate($pageSize);
    }

    public function create(array $data): Bay
    {
        return DB::transaction(function () use ($data) {
            $bay = Bay::create([
                'warehouse_id' => $data['warehouse_id'],
                'name' => $data['name'],
            ]);

            foreach ($data['shelves'] as $shelf) {
                Shelf::create([
                    'bay_id' => $bay->id,
                    'name' => $shelf['name'],
                ]);
            }

            return $bay;
        });
    }

    public function show(Bay $bay): Bay
    {
        return $bay->load(['shelves']);
    }

    public function update(Bay $bay, array $data): Bay
    {
        $updatedBay = DB::transaction(function () use ($bay, $data) {
            $bay->update([
                'name' => $data['name'],
            ]);

            $remainingShelfIds = $bay->shelves->pluck('id');

            foreach ($data['shelves'] as $shelfData) {
                $shelf = Shelf::find($shelfData['id']);
                if ($shelf) {
                    $shelf->update([
                        'name' => $shelfData['name'],
                    ]);
                }

                $remainingShelfIds = $remainingShelfIds->reject(
                    fn ($id) => $id === $shelfData['id']
                );
            }

            foreach ($remainingShelfIds as $shelfId) {
                $shelf = Shelf::find($shelfId);
                if ($shelf && $shelf->inventories()->exists()) {
                    throw new \Exception('Cannot delete shelf with existing inventories.');
                }
                $shelf?->delete();
            }

            return $bay;
        });

        return $updatedBay->load(['shelves']);
    }

    public function delete(Bay $bay): void
    {
        DB::transaction(function () use ($bay) {
            foreach ($bay->shelves as $shelf) {
                if ($shelf->inventories()->exists()) {
                    throw new \Exception('Cannot delete shelf with existing inventories.');
                }
            }

            $bay->shelves()->delete();
            $bay->delete();
        });
    }
}
