<?php

namespace App\Modules\NameCard\Services;

use App\Modules\NameCard\Contracts\CardData;
use App\Modules\NameCard\Support\CardStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class EloquentCardData implements CardData
{
    public function companyIdFor(mixed $user): ?int
    {
        $id = $user?->getAttribute(config('namecard.user_company_key'));

        return $id ? (int) $id : null;
    }

    public function companies(): array
    {
        $model = config('namecard.company.model');
        $name = config('namecard.company.fields.name');

        return $model::query()->orderBy($name)->get()
            ->mapWithKeys(fn (Model $c) => [(int) $c->getKey() => (string) data_get($c, $name)])->all();
    }

    public function company(int $companyId): array
    {
        $model = config('namecard.company.model');

        return $this->map($model::query()->findOrFail($companyId), config('namecard.company.fields'));
    }

    public function employees(int $companyId): array
    {
        $fields = config('namecard.employee.fields');

        return $this->employeeQuery($companyId)
            ->orderBy($fields['name'])
            ->get()
            ->map(fn (Model $e) => ['id' => (int) $e->getKey()] + $this->map($e, $fields))
            ->all();
    }

    public function ownsEmployee(int $companyId, int $employeeId): bool
    {
        return $this->employeeQuery($companyId)->whereKey($employeeId)->exists();
    }

    private function employeeQuery(int $companyId): Builder
    {
        $model = config('namecard.employee.model');

        return $model::query()->where(config('namecard.employee.company_key'), $companyId)
            ->when(config('namecard.employee.active_key'), fn ($q, $key) => $q->where($key, true));
    }

    private function map(Model $row, array $fields): array
    {
        $out = [];
        foreach ($fields as $key => $column) {
            $value = $column ? data_get($row, $column) : null;
            $value = is_scalar($value) && $value !== '' ? (string) $value : null;
            $out[$key] = in_array($key, ['logo', 'photo'], true) ? $this->url($value) : $value;
        }

        return $out;
    }

    private function url(?string $path): ?string
    {
        if (! $path || preg_match('#^(https?://|/)#i', $path)) {
            return $path;
        }

        return CardStorage::url($path);
    }
}
