<?php

namespace App\Enums;

enum ScanResult: string
{
    case CheckIn = 'check_in';
    case CheckOut = 'check_out';
    case Duplicate = 'duplicate';
    case UnknownCard = 'unknown_card';
    case InactiveEmployee = 'inactive_employee';
    case NoShift = 'no_shift';
    case OutsideSchedule = 'outside_schedule';
    case InvalidTime = 'invalid_time';

    /** true = LED hijau, false = LED merah. */
    public function accepted(): bool
    {
        return in_array($this, [self::CheckIn, self::CheckOut], true);
    }

    public function message(): string
    {
        return match ($this) {
            self::CheckIn => 'Absen masuk berhasil.',
            self::CheckOut => 'Absen pulang berhasil.',
            self::Duplicate => 'Sudah absen.',
            self::UnknownCard => 'Kartu tidak dikenal atau sudah diganti.',
            self::InactiveEmployee => 'Karyawan tidak aktif.',
            self::NoShift => 'Shift karyawan belum diatur.',
            self::OutsideSchedule => 'Di luar jam absen.',
            self::InvalidTime => 'Waktu scan tidak valid.',
        };
    }
}
