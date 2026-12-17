<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Akun HR, dikelola superadmin. */
class HrController
{
    public function index()
    {
        return view('hr.index', ['users' => User::with('company')->where('role', Role::HR)->orderBy('name')->paginate(25)]);
    }

    public function create()
    {
        return $this->form(new User);
    }

    public function store(Request $request)
    {
        $user = $this->save($request, new User);

        return redirect()->route('hr.index')->with('ok', "Akun {$user->email} dibuat.");
    }

    public function edit(int $user)
    {
        return $this->form($this->find($user));
    }

    public function update(Request $request, int $user)
    {
        $user = $this->save($request, $this->find($user));

        return redirect()->route('hr.index')->with('ok', "Akun {$user->email} disimpan.");
    }

    public function toggle(int $user)
    {
        $user = $this->find($user);
        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return back()->with('ok', "Akun {$user->email} ".($user->is_active ? 'aktif lagi.' : 'dinonaktifkan.'));
    }

    private function save(Request $request, User $user): User
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ]);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if ($data['password'] ?? null) {
            $user->fill(['password' => $data['password']]);
            $user->setRememberToken(Str::random(60));
        }
        $user->forceFill(['company_id' => $data['company_id'], 'role' => Role::HR])->save();

        return $user;
    }

    private function form(User $user)
    {
        return view('hr.form', ['user' => $user, 'companies' => Company::orderBy('name')->get(['id', 'name'])]);
    }

    /** Dibatasi ke role HR, supaya akun superadmin dan karyawan tidak bisa diubah dari sini. */
    private function find(int $id): User
    {
        return User::where('role', Role::HR)->findOrFail($id);
    }
}
