<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $fillable = ['company_id', 'name', 'start_time', 'end_time', 'late_tolerance_minutes', 'work_days'];

    protected $casts = ['work_days' => 'array', 'late_tolerance_minutes' => 'integer'];

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /** Jam mulai dan selesai untuk satu tanggal kerja. Shift malam selesai di hari berikutnya. */
    public function periodOn(CarbonImmutable $date): array
    {
        $start = $date->setTimeFromTimeString($this->start_time);
        $end = $date->setTimeFromTimeString($this->end_time);

        return [$start, $end <= $start ? $end->addDay() : $end];
    }

    public function worksOn(CarbonImmutable $date): bool
    {
        return in_array($date->isoWeekday(), array_map('intval', $this->work_days ?? []), true);
    }
}
