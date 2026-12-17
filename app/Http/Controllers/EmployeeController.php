<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EmployeeController
{
    public function index(Request $request)
    {
        $company = $this->company($request);
        $search = Str::limit(trim((string) $request->string('cari')), 100, '');
        $status = $request->string('status')->toString();

        return view('employees.index', [
            'search' => $search,
            'status' => $status,
            'employees' => $company->employees()->with('shift')
                ->when($search !== '', function ($q) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $q->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('employee_code', $like));
                })
                ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false), fn ($q) => $status === 'semua' ? $q : $q->where('is_active', true))
                ->orderBy('name')->paginate(25)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form($request, new Employee);
    }

    public function store(Request $request)
    {
        $employee = new Employee(['company_id' => $this->company($request)->id]);
        $this->save($request, $employee);

        return redirect()->route('employees.index')->with('ok', "{$employee->name} ditambahkan.");
    }

    public function edit(Request $request, int $employee)
    {
        return $this->form($request, $this->find($request, $employee));
    }

    public function update(Request $request, int $employee)
    {
        $employee = $this->find($request, $employee);
        $this->save($request, $employee);

        return redirect()->route('employees.index')->with('ok', "{$employee->name} disimpan.");
    }

    /** Nonaktif = QR dicabut dan akun aplikasi ditutup. Riwayat absen tetap ada. */
    public function toggle(Request $request, int $employee)
    {
        $employee = $this->find($request, $employee);

        DB::transaction(function () use ($employee) {
            $employee->update(['is_active' => ! $employee->is_active]);
            $employee->user?->forceFill(['is_active' => $employee->is_active])->save();
            $employee->user?->tokens()->delete();
        });

        return back()->with('ok', $employee->is_active
            ? "{$employee->name} aktif lagi. Kartunya perlu dicetak ulang karena QR lama sudah dicabut."
            : "{$employee->name} dinonaktifkan dan QR-nya dicabut.");
    }

    private function save(Request $request, Employee $employee): void
    {
        $company = $this->company($request);
        $user = $employee->user;

        $data = $request->validate([
            'employee_code' => ['required', 'string', 'max:50', Rule::unique('employees')->where('company_id', $company->id)->ignore($employee->id)],
            'name' => ['required', 'string', 'max:150'],
            'position' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'shift_id' => ['nullable', 'integer', Rule::exists('shifts', 'id')->where('company_id', $company->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            // Akun aplikasi Flutter, opsional.
            'email' => [$user ? 'required' : 'nullable', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user ? 'nullable' : 'required_with:email', 'string', 'min:8', 'max:72'],
        ]);

        $old = $employee->photo;
        $new = $request->file('photo')?->store("photos/{$company->id}", 'public');

        DB::transaction(function () use ($data, $employee, $company, $user, $new) {
            if ($data['email'] ?? null) {
                $user ??= new User;
                $user->fill(['name' => $data['name'], 'email' => $data['email']]);
                if ($data['password'] ?? null) {
                    $user->fill(['password' => $data['password']]);
                }
                $user->forceFill(['company_id' => $company->id, 'role' => Role::EMPLOYEE, 'is_active' => $employee->is_active])->save();
                if ($data['password'] ?? null) {
                    $user->tokens()->delete(); // password diganti HR: aplikasi di HP harus login ulang
                }
                $employee->user_id = $user->id;
            }

            $employee->fill(collect($data)->except(['photo', 'email', 'password'])->all());
            if ($new) {
                $employee->photo = $new;
            }
            $employee->save();
        });

        if ($new && $old && str_starts_with($old, 'photos/')) {
            Storage::disk('public')->delete($old);
        }
    }

    private function form(Request $request, Employee $employee)
    {
        return view('employees.form', ['employee' => $employee, 'shifts' => $this->company($request)->shifts()->orderBy('name')->get()]);
    }

    private function find(Request $request, int $id): Employee
    {
        return $this->company($request)->employees()->findOrFail($id);
    }

    private function company(Request $request): Company
    {
        return $request->attributes->get('company');
    }
}
