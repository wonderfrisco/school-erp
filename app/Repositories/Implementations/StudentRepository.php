<?php

namespace App\Repositories\Implementations;

use App\Enums\AdmissionStatus;
use App\Models\Gender;
use App\Models\Guardian;
use App\Models\Student;
use App\Repositories\Contracts\StudentRepositoryContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class StudentRepository extends BaseRepository implements StudentRepositoryContract
{
    public function __construct(Student $model)
    {
        parent::__construct($model);
    }

    public function paginate(int $perPage = 15, array $filters = [], array $with = []): LengthAwarePaginator
    {
        $query = $this->model->newQuery();

        if (! empty($with)) {
            $query->with($with);
        }

        $this->applyFilters($query, $filters);

        $sortMap = [
            'full_name' => 'full_name',
            'index_number' => 'index_number',
            'created_at' => 'created_at',
            'admission_status' => 'admission_status',
            'aggregate' => 'aggregate',
            'gender' => 'gender_id',
            'status' => 'status',
        ];

        $requestedSort = $filters['sort'] ?? 'created_at';
        $sort = $sortMap[$requestedSort] ?? 'created_at';
        $dir = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $dir)->paginate($perPage);
    }

    public function findByIndexNumber(string $indexNumber, int $schoolId): ?Student
    {
        return $this->model
            ->withoutSchoolScope()
            ->where('school_id', $schoolId)
            ->where('index_number', $indexNumber)
            ->first();
    }

    public function getByAdmissionStatus(string $status, int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->with(['class', 'house', 'guardians'])
            ->where('admission_status', $status)
            ->latest()
            ->paginate($perPage);
    }

    public function getByClass(int $classId): Collection
    {
        return $this->model
            ->with(['house', 'user'])
            ->where('class_id', $classId)
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();
    }

    public function getByHouse(int $houseId): Collection
    {
        return $this->model
            ->with(['class', 'stream'])
            ->where('house_id', $houseId)
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get();
    }

    public function getPendingAdmissions(int $perPage = 15): LengthAwarePaginator
    {
        return $this->model
            ->with(['class', 'documents'])
            ->whereIn('admission_status', AdmissionStatus::nonAdmitted())
            ->latest()
            ->paginate($perPage);
    }

    public function importFromArray(array $rows, int $schoolId): array
    {
        $imported = 0;
        $skipped = [];

        foreach ($rows as $index => $row) {
            if (empty($row['index_number']) || empty($row['full_name'])) {
                $skipped[] = ['row' => $index + 2, 'reason' => 'Missing required fields'];

                continue;
            }

            $exists = $this->model
                ->withoutSchoolScope()
                ->where('school_id', $schoolId)
                ->where('index_number', $row['index_number'])
                ->exists();

            if ($exists) {
                $skipped[] = ['row' => $index + 2, 'reason' => "Duplicate index_number: {$row['index_number']}"];

                continue;
            }

            $this->model->withoutGlobalScope('school')->create(array_merge($row, [
                'school_id' => $schoolId,
                'admission_status' => Student::STATUS_IMPORTED,
            ]));

            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    public function advanceAdmissionStatus(Student $student, string $newStatus): bool
    {
        // Never downgrade from admitted
        if ($student->admission_status === AdmissionStatus::Admitted->value
            && $newStatus !== AdmissionStatus::Admitted->value) {
            return false;
        }

        return $student->update(['admission_status' => $newStatus]);
    }

    public function countQuery(array $filters = []): Builder
    {
        $query = $this->model->newQuery();
        $this->applyFilters($query, $filters);

        return $query;
    }

    protected function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['status'])) {
            if ($filters['status'] === 'not_admitted') {
                // Still in the pre-admission pipeline — excludes Admitted and
                // terminal statuses (graduated/withdrawn/transferred).
                $query->whereIn('admission_status', AdmissionStatus::nonAdmitted());
            } else {
                $query->where('admission_status', $filters['status']);
            }
        }
        if (! empty($filters['class_id'])) {
            $query->where('class_id', $filters['class_id']);
        }
        if (! empty($filters['house_id'])) {
            $query->where('house_id', $filters['house_id']);
        }
        if (! empty($filters['gender'])) {
            $genderId = Gender::idFrom($filters['gender']);
            $query->where('gender_id', $genderId);
        }
        if (! empty($filters['boarding_status'])) {
            $query->where('status', $filters['boarding_status']);
        }
        if (isset($filters['is_full']) && $filters['is_full'] !== '') {
            // "Pending" boarders were assigned a house while every eligible house was full/closed.
            $query->where('is_full', (bool) $filters['is_full']);
        }
        if (! empty($filters['program'])) {
            $query->whereHas('program', fn ($q) => $q->where('name', $filters['program']));
        }
        if (! empty($filters['exam_year'])) {
            $query->where('exam_year', $filters['exam_year']);
        }
        if (isset($filters['agg_min']) && $filters['agg_min'] !== '') {
            $query->where('aggregate', '>=', (int) $filters['agg_min']);
        }
        if (isset($filters['agg_max']) && $filters['agg_max'] !== '') {
            $query->where('aggregate', '<=', (int) $filters['agg_max']);
        }
        if (! empty($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('full_name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('index_number', 'like', '%'.$filters['search'].'%')
                    ->orWhere('basic_school', 'like', '%'.$filters['search'].'%');
            });
        }
        if (isset($filters['is_protocol']) && $filters['is_protocol'] !== '') {
            $query->where('is_protocol', (bool) $filters['is_protocol']);
        }
        if (! empty($filters['ids']) && is_array($filters['ids'])) {
            $query->whereIn('id', array_map('intval', $filters['ids']));
        }
        if (! empty($filters['academic_year_id'])) {
            $query->where('academic_year_id', (int) $filters['academic_year_id']);
        }
        if (! empty($filters['admitted_from'])) {
            $query->whereDate('admitted_at', '>=', $filters['admitted_from']);
        }
        if (! empty($filters['admitted_to'])) {
            $query->whereDate('admitted_at', '<=', $filters['admitted_to']);
        }
        // No first (primary) guardian on record, or a first guardian SMS can't reach.
        if (($filters['guardian'] ?? '') === 'none') {
            $query->whereDoesntHave('guardians', fn ($g) => $g->where('priority', 'primary'));
        } elseif (($filters['guardian'] ?? '') === 'no_sms') {
            $query->whereIn('id', Guardian::unreachableStudentIds() ?: [0]);
        }
    }
}
