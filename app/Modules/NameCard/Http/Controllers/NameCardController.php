<?php

namespace App\Modules\NameCard\Http\Controllers;

use App\Modules\NameCard\Contracts\CardData;
use App\Modules\NameCard\Models\CardDesign;
use App\Modules\NameCard\Models\CardTemplate;
use App\Modules\NameCard\Services\QrCardService;
use App\Modules\NameCard\Services\TemplateAccess;
use App\Modules\NameCard\Support\BlankDesign;
use App\Modules\NameCard\Support\CardStorage;
use App\Modules\NameCard\Support\DesignValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NameCardController
{
    public function __construct(
        private CardData $data,
        private TemplateAccess $access,
        private QrCardService $qr,
        private DesignValidator $validator,
    ) {}

    /** Superadmin memilih perusahaan yang akan dikelola. */
    public function companies(Request $request)
    {
        abort_unless($this->isSuperAdmin($request), 403);

        return view('namecard::companies', ['companies' => $this->data->companies()]);
    }

    public function selectCompany(Request $request)
    {
        abort_unless($this->isSuperAdmin($request), 403);
        $data = $request->validate(['company_id' => ['required', 'integer', Rule::in(array_keys($this->data->companies()))]]);
        $request->session()->put('namecard.company_id', (int) $data['company_id']);

        return redirect()->intended(route('namecard.index'));
    }

    public function index(Request $request)
    {
        $companyId = $this->companyId($request);

        return view('namecard::index', [
            'designs' => CardDesign::where('company_id', $companyId)->latest('updated_at')->get(),
            'templates' => CardTemplate::where('is_active', true)->orderBy('sort')->get(),
            'package' => $package = $this->isSuperAdmin($request) ? 'full' : $this->access->packageOf($companyId),
            'superAdmin' => $this->isSuperAdmin($request),
            'customize' => $package !== 'free',
            'unlocked' => $this->access->unlockedIds($companyId),
            'access' => $this->access,
            'sample' => $this->sample($companyId),
        ]);
    }

    /** Desain baru: salinan template, atau kartu kosong (khusus paket berbayar). */
    public function store(Request $request)
    {
        $companyId = $this->companyId($request);
        $data = $request->validate([
            'template_id' => ['required_without:blank', 'integer'],
            'blank' => ['nullable', 'in:portrait,landscape'],
        ]);

        if (! empty($data['blank'])) {
            abort_unless($this->canCustomize($request, $companyId), 403, 'Desain dari kosong tersedia di paket Premium.');
            $design = CardDesign::create([
                'company_id' => $companyId,
                'name' => 'Desain baru',
                'design' => BlankDesign::make($data['blank'] === 'landscape'),
            ]);

            return redirect()->route('namecard.edit', $design->id);
        }

        $template = CardTemplate::where('is_active', true)->findOrFail($data['template_id']);

        abort_unless($this->isSuperAdmin($request) || $this->access->canUse($companyId, $template), 403, 'Template ini tidak termasuk paket Anda.');

        $design = CardDesign::create([
            'company_id' => $companyId,
            'card_template_id' => $template->id,
            'name' => $template->name,
            'design' => $template->design,
        ]);

        return redirect()->route('namecard.edit', $design->id);
    }

    public function edit(Request $request, int $design)
    {
        $companyId = $this->companyId($request);

        return view('namecard::editor', [
            'title' => ($model = $this->design($companyId, $design))->name,
            'design' => $model->design,
            'sample' => $this->sample($companyId),
            'customize' => $this->canCustomize($request, $companyId, $model),
            'urls' => [
                'back' => route('namecard.index'),
                'save' => route('namecard.update', $model->id),
                'upload' => route('namecard.upload'),
                'print' => route('namecard.print', $model->id),
            ],
        ]);
    }

    public function update(Request $request, int $design)
    {
        $companyId = $this->companyId($request);
        $model = $this->design($companyId, $design);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'design' => ['required', 'array']]);

        // Paket Gratis: hanya warna tema yang diterima, susunan desain tetap dari server.
        $new = $this->canCustomize($request, $companyId, $model)
            ? $data['design']
            : ['theme' => $data['design']['theme'] ?? null] + $model->design;

        $model->update(['name' => $data['name'], 'design' => $this->validator->clean($new)]);

        return response()->json(['data' => ['id' => $model->id, 'updated_at' => $model->updated_at->toIso8601String()]]);
    }

    /** Desain yang tampil di aplikasi HP karyawan. Satu per perusahaan. */
    public function useInApp(Request $request, int $design)
    {
        $companyId = $this->companyId($request);
        $model = $this->design($companyId, $design);

        DB::transaction(function () use ($companyId, $model) {
            CardDesign::where('company_id', $companyId)->where('in_app', true)->toBase()->update(['in_app' => false]);
            CardDesign::whereKey($model->id)->toBase()->update(['in_app' => true]);
        });

        return redirect()->route('namecard.index');
    }

    public function destroy(Request $request, int $design)
    {
        $this->design($this->companyId($request), $design)->delete();

        return redirect()->route('namecard.index');
    }

    public function upload(Request $request)
    {
        $companyId = $this->companyId($request);
        abort_unless($this->canCustomize($request, $companyId) || $this->access->unlockedIds($companyId), 403, 'Unggah gambar tersedia di paket Premium.');
        $request->validate(['image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048']]);

        $path = $request->file('image')->store("name-card/{$companyId}", config('namecard.disk'));

        return response()->json(['data' => ['url' => CardStorage::url($path)]], 201);
    }

    public function print(Request $request, int $design)
    {
        $companyId = $this->companyId($request);
        $model = $this->design($companyId, $design);

        $employees = array_map(
            fn ($e) => $e + ['token' => $this->qr->forEmployee($companyId, $e['id'])->token],
            $this->data->employees($companyId),
        );

        return view('namecard::print', [
            'design' => $model,
            'company' => $this->data->company($companyId),
            'employees' => $employees,
        ]);
    }

    /** Kartu hilang: QR lama dimatikan, QR baru dibuat. */
    public function replaceQr(Request $request, int $employee)
    {
        $companyId = $this->companyId($request);
        abort_unless($this->data->ownsEmployee($companyId, $employee), 404);

        return response()->json(['data' => ['token' => $this->qr->replace($companyId, $employee)->token]]);
    }

    private function isSuperAdmin(Request $request): bool
    {
        return $request->user()->can('manage-card-templates');
    }

    private function canCustomize(Request $request, int $companyId, ?CardDesign $design = null): bool
    {
        return $this->isSuperAdmin($request) || $this->access->canCustomize($companyId, $design);
    }

    /** HR selalu memakai perusahaannya sendiri. Hanya superadmin yang bisa memilih. */
    private function companyId(Request $request): int
    {
        if ($this->isSuperAdmin($request)) {
            return $request->session()->get('namecard.company_id')
                ?? abort($request->expectsJson()
                    ? response()->json(['message' => 'Pilih perusahaan dulu.'], 409)
                    : redirect()->route('namecard.companies'));
        }

        return $this->data->companyIdFor($request->user()) ?? abort(403, 'Akun ini tidak terhubung ke perusahaan.');
    }

    private function design(int $companyId, int $id): CardDesign
    {
        return CardDesign::where('company_id', $companyId)->findOrFail($id);
    }

    /** Data contoh untuk pratinjau. Token contoh bukan QR yang sah. */
    private function sample(int $companyId): array
    {
        return [
            'company' => $this->data->company($companyId),
            'employee' => ($this->data->employees($companyId)[0] ?? [
                'name' => 'Nama Karyawan', 'code' => 'EMP001', 'position' => 'Jabatan', 'department' => 'Departemen',
            ]),
            'token' => 'C0NT0HC0NT0HC0NT',
        ];
    }
}
