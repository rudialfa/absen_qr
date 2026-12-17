<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DateRange
{
    public const MAX_DAYS = 92;

    private function __construct(public readonly CarbonImmutable $from, public readonly CarbonImmutable $to) {}

    public static function month(string $month, string $timezone): self
    {
        $from = CarbonImmutable::parse($month.'-01', $timezone)->startOfDay();

        return new self($from, $from->endOfMonth()->startOfDay());
    }

    /** Rentang tanggal di zona waktu perusahaan. Bawaan: $days hari terakhir. */
    public static function fromRequest(Request $request, string $timezone, int $days): self
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);
        $to = isset($data['sampai']) ? CarbonImmutable::parse($data['sampai'], $timezone) : CarbonImmutable::today($timezone);
        $from = isset($data['dari']) ? CarbonImmutable::parse($data['dari'], $timezone) : $to->subDays($days - 1);

        if ($from > $to) {
            throw ValidationException::withMessages(['dari' => 'Tanggal awal melewati tanggal akhir.']);
        }
        if ($from->diffInDays($to) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['dari' => 'Rentang tanggal maksimal '.self::MAX_DAYS.' hari.']);
        }

        return new self($from->startOfDay(), $to->startOfDay());
    }
}
