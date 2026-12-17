<?php

namespace App\Http\Controllers;

use App\Models\Shift;
use Illuminate\Http\Request;

class ShiftController
{
    public function index(Request $request)
    {
        return view('shifts.index', [
            'shifts' => $request->attributes->get('company')->shifts()->withCount(['employees' => fn ($q) => $q->where('is_active', true)])->orderBy('start_time')->get(),
        ]);
    }

    public function create()
    {
        return view('shifts.form', ['shift' => new Shift(['start_time' => '08:00', 'end_time' => '17:00', 'late_tolerance_minutes' => 10, 'work_days' => [1, 2, 3, 4, 5]])]);
    }

    public function store(Request $request)
    {
        $shift = $request->attributes->get('company')->shifts()->create($this->data($request));

        return redirect()->route('shifts.index')->with('ok', "Shift {$shift->name} ditambahkan.");
    }

    public function edit(Request $request, int $shift)
    {
        return view('shifts.form', ['shift' => $this->find($request, $shift)]);
    }

    /** Hanya berlaku untuk absen berikutnya. Status absen yang sudah tercatat tidak berubah. */
    public function update(Request $request, int $shift)
    {
        $shift = $this->find($request, $shift);
        $shift->update($this->data($request));

        return redirect()->route('shifts.index')->with('ok', "Shift {$shift->name} disimpan.");
    }

    public function destroy(Request $request, int $shift)
    {
        $shift = $this->find($request, $shift);
        if ($shift->employees()->exists()) {
            return back()->withErrors(['shift' => "Shift {$shift->name} masih dipakai karyawan. Pindahkan karyawannya dulu."]);
        }
        $shift->delete();

        return back()->with('ok', "Shift {$shift->name} dihapus.");
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'work_days' => ['required', 'array'],
            'work_days.*' => ['integer', 'distinct', 'between:1,7'],
        ]);
        $data['work_days'] = collect($data['work_days'])->map(fn ($d) => (int) $d)->sort()->values()->all();

        return $data;
    }

    private function find(Request $request, int $id): Shift
    {
        return $request->attributes->get('company')->shifts()->findOrFail($id);
    }
}
