<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Modules\NameCard\Services\TemplateAccess;
use App\Support\CurrentCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CompanyController
{
    public const TIMEZONES = ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'];

    // ---- superadmin ----

    public function index(TemplateAccess $access)
    {
        $companies = Company::withCount(['employees' => fn ($q) => $q->where('is_active', true), 'devices'])->orderBy('name')->paginate(25);

        return view('companies.index', [
            'companies' => $companies,
            'packages' => $companies->mapWithKeys(fn ($c) => [$c->id => $access->packageOf($c->id)]),
        ]);
    }

    public function create()
    {
        return view('companies.form', ['subject' => new Company, 'package' => 'free', 'action' => route('companies.store')]);
    }

    public function store(Request $request, TemplateAccess $access)
    {
        $company = new Company;
        $this->save($request, $company);
        $this->savePackage($request, $company, $access);

        return redirect()->route('companies.index')->with('ok', "{$company->name} ditambahkan.");
    }

    public function edit(Company $company, TemplateAccess $access)
    {
        return view('companies.form', ['subject' => $company, 'package' => $access->packageOf($company->id), 'action' => route('companies.update', $company)]);
    }

    public function update(Request $request, Company $company, TemplateAccess $access)
    {
        $this->save($request, $company);
        $this->savePackage($request, $company, $access);

        return redirect()->route('companies.index')->with('ok', "{$company->name} disimpan.");
    }

    /** Nonaktif = HR, karyawan, dan alat perusahaan itu tidak bisa masuk. Data tetap ada. */
    public function toggle(Company $company)
    {
        $company->update(['is_active' => ! $company->is_active]);

        return back()->with('ok', $company->name.($company->is_active ? ' aktif lagi.' : ' dinonaktifkan.'));
    }

    public function select(Request $request, Company $company)
    {
        $request->session()->put(CurrentCompany::SESSION, $company->id);

        return redirect()->intended(route('dashboard'));
    }

    // ---- HR ----

    public function profile(Request $request)
    {
        return view('companies.form', ['subject' => $request->attributes->get('company'), 'package' => null, 'action' => route('profile.update')]);
    }

    public function updateProfile(Request $request)
    {
        $this->save($request, $request->attributes->get('company'));

        return back()->with('ok', 'Profil perusahaan disimpan.');
    }

    private function save(Request $request, Company $company): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', Rule::in(array_keys(self::TIMEZONES))],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
        unset($data['logo']);

        $old = $company->logo;
        $new = $request->file('logo')?->store('logos', 'public');
        $company->fill($data + ($new ? ['logo' => $new] : []))->save();

        if ($new && $old && str_starts_with($old, 'logos/')) {
            Storage::disk('public')->delete($old);
        }
    }

    /** Paket hanya disimpan bila diubah, supaya tanggal berakhir dan nomor pembayaran tidak hilang. */
    private function savePackage(Request $request, Company $company, TemplateAccess $access): void
    {
        $package = $request->validate(['package' => ['required', Rule::in(['free', 'premium', 'full'])]])['package'];

        if ($package !== $access->packageOf($company->id)) {
            $package === 'free' ? $access->removePackage($company->id) : $access->setPackage($company->id, $package, null, 'manual');
        }
    }
}
