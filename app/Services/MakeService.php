<?php

namespace App\Services;

use App\Models\Make;
use Illuminate\Database\Eloquent\Collection;

class MakeService
{
    public function list(): Collection
    {
        return Make::query()
            ->with(['carModels.years'])
            ->orderBy('name', 'ASC')
            ->get();
    }
}
