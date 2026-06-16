<?php

namespace App\Repositories\Contracts;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface StudentRepositoryContract extends BaseRepositoryContract
{
    public function findByIndexNumber(string $indexNumber, int $schoolId): ?Student;
    public function getByAdmissionStatus(string $status, int $perPage = 15): LengthAwarePaginator;
    public function getByClass(int $classId): Collection;
    public function getByHouse(int $houseId): Collection;
    public function getPendingAdmissions(int $perPage = 15): LengthAwarePaginator;
    public function importFromArray(array $rows, int $schoolId): array;
    public function advanceAdmissionStatus(Student $student, string $newStatus): bool;

    /**
     * Return a filtered Eloquent Builder (no pagination/sorting) for aggregation queries.
     * Used by the controller to compute stat-card counts that respect the current filters.
     */
    public function countQuery(array $filters = []): Builder;
}
