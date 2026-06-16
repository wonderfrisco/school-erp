<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BaseRepositoryContract
{
    public function all(array $filters = [], array $with = []): Collection;
    public function paginate(int $perPage = 15, array $filters = [], array $with = []): LengthAwarePaginator;
    public function find(int $id, array $with = []): ?Model;
    public function findOrFail(int $id, array $with = []): Model;
    public function create(array $data): Model;
    public function update(Model $model, array $data): bool;
    public function delete(Model $model): bool;
}
