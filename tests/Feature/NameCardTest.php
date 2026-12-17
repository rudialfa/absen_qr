<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\NameCard\Models\CardDesign;
use App\Modules\NameCard\Models\CardTemplate;
use App\Modules\NameCard\Models\EmployeeCard;
use App\Modules\NameCard\Services\QrCardService;
use App\Modules\NameCard\Services\TemplateAccess;
use Database\Seeders\CardTemplateSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TestCompany extends Model { protected $table = 'nc_companies'; protected $guarded = []; public $timestamps = false; }
class TestEmployee extends Model { protected $table = 'nc_employees'; protected $guarded = []; public $timestamps = false; }

/** Memakai tabel tiruan sendiri, jadi tidak bergantung pada tabel program utama. */
class NameCardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('nc_companies');
        Schema::dropIfExists('nc_employees');
        Schema::create('nc_companies', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('nc_employees', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('company_id'); $t->string('name'); });
        config([
            'namecard.company' => ['model' => TestCompany::class, 'fields' => ['name' => 'name', 'logo' => null]],
            'namecard.employee' => ['model' => TestEmployee::class, 'company_key' => 'company_id', 'fields' => ['name' => 'name', 'photo' => null]],
        ]);
        foreach ([1, 2] as $c) {
            TestCompany::create(['id' => $c, 'name' => "PT $c"]);
            TestEmployee::create(['id' => $c * 10, 'company_id' => $c, 'name' => "Karyawan $c"]);
        }
        $this->seed(CardTemplateSeeder::class);
    }

    private function hr(int $company, string $role = 'hr'): User
    {
        $user = new User(['name' => 'HR', 'email' => 'hr@example.test']);
        $user->forceFill(['id' => 900 + $company, config('namecard.user_company_key') => $company, config('namecard.user_role_key') => $role]);

        return $user;
    }

    private function design(int $company): CardDesign
    {
        return CardDesign::create(['company_id' => $company, 'name' => 'A', 'design' => CardTemplate::first()->design]);
    }

    public function test_paket_menentukan_template_yang_terbuka(): void
    {
        $access = app(TemplateAccess::class);
        $this->assertSame([2, 5, 20], [CardTemplate::where('tier', 'free')->count(), CardTemplate::where('tier', 'premium')->count(), CardTemplate::count()]);
        $usable = fn () => CardTemplate::all()->filter(fn ($t) => $access->canUse(1, $t))->count();

        $this->assertSame(2, $usable());
        $access->setPackage(1, 'premium', null, 'PAY-1');
        $access->setPackage(1, 'premium', null, 'PAY-1');
        $this->assertSame(7, $usable());
        $access->setPackage(1, 'full');
        $this->assertSame(20, $usable());
        $this->assertSame('free', $access->packageOf(2));

        $access->setPackage(1, 'full', now()->subMinute());
        $this->assertSame(2, $usable(), 'paket kedaluwarsa');
        $this->assertDatabaseCount('card_packages', 1);

        $full = CardTemplate::where('tier', 'full')->first();
        $this->actingAs($this->hr(1));
        $this->get('/name-card')->assertOk()->assertSee('Terkunci');
        $this->post('/name-card/designs', ['template_id' => $full->id])->assertForbidden();
        $this->post('/name-card/designs', ['blank' => 'portrait'])->assertForbidden();
        $this->post('/name-card/designs', [])->assertSessionHasErrors('template_id');
        $access->setPackage(1, 'full');
        $this->post('/name-card/designs', ['template_id' => $full->id])->assertRedirect();
        $this->post('/name-card/designs', ['blank' => 'landscape'])->assertRedirect();
        $this->get('/name-card')->assertOk()->assertDontSee('Terkunci');
        $full->update(['is_active' => false]);
        $this->post('/name-card/designs', ['template_id' => $full->id])->assertNotFound();
    }

    public function test_paket_gratis_hanya_bisa_ganti_warna(): void
    {
        $d = $this->design(1);
        $this->actingAs($this->hr(1));
        $new = $d->design;
        $new['theme']['primary'] = '#123456';
        $new['sides']['back']['els'] = [];

        $this->putJson("/name-card/designs/$d->id", ['name' => 'x', 'design' => $new])->assertOk();
        $saved = $d->fresh()->design;
        $this->assertSame('#123456', $saved['theme']['primary']);
        $this->assertNotEmpty($saved['sides']['back']['els']);
        $this->postJson('/name-card/uploads', ['image' => UploadedFile::fake()->image('a.png')])->assertForbidden();

        app(TemplateAccess::class)->setPackage(1, 'premium');
        $this->putJson("/name-card/designs/$d->id", ['name' => 'x', 'design' => $new])->assertOk();
        $this->assertEmpty($d->fresh()->design['sides']['back']['els']);
    }

    public function test_superadmin_bisa_semua_dan_hr_hanya_perusahaannya(): void
    {
        $a = $this->design(1);
        $b = $this->design(2);
        $full = CardTemplate::where('tier', 'full')->first();

        // HR tidak bisa memilih perusahaan, walaupun session diisi paksa.
        $this->actingAs($this->hr(1))->withSession(['namecard.company_id' => 2]);
        $this->get('/name-card/company')->assertForbidden();
        $this->post('/name-card/company', ['company_id' => 2])->assertForbidden();
        $this->get("/name-card/designs/$b->id/edit")->assertNotFound();
        $this->get("/name-card/designs/$a->id/edit")->assertOk();
        $this->flushSession();

        $super = $this->hr(1, 'superadmin');
        $super->forceFill([config('namecard.user_company_key') => null]);
        $this->actingAs($super);
        $this->get('/name-card')->assertRedirect('/name-card/company');
        $this->postJson('/name-card/employees/20/replace-qr')->assertStatus(409);
        $this->get('/name-card/company')->assertOk()->assertSee('PT 2');
        $this->post('/name-card/company', ['company_id' => 99])->assertSessionHasErrors('company_id');

        $this->post('/name-card/company', ['company_id' => 2])->assertRedirect('/name-card');
        $this->get('/name-card')->assertOk()->assertSee('PT 2')->assertDontSee('Terkunci');
        $this->post('/name-card/designs', ['template_id' => $full->id])->assertRedirect();
        $this->assertSame(2, CardDesign::latest('id')->first()->company_id);
        $new = $b->design;
        $new['sides']['back']['els'] = [];
        $this->putJson("/name-card/designs/$b->id", ['name' => 'x', 'design' => $new])->assertOk();
        $this->assertEmpty($b->fresh()->design['sides']['back']['els']);
        $this->get("/name-card/designs/$b->id/print")->assertOk()->assertSee('Karyawan 2');
        $this->postJson('/name-card/employees/20/replace-qr')->assertOk();
        $this->postJson('/name-card/employees/10/replace-qr')->assertNotFound();
    }

    public function test_superadmin_crud_template(): void
    {
        $url = '/admin/name-card-templates';
        $this->actingAs($this->hr(1))->get($url)->assertForbidden();
        $this->post($url, ['name' => 'x', 'tier' => 'free', 'source' => 'portrait'])->assertForbidden();
        $this->delete("$url/1")->assertForbidden();

        $this->actingAs($this->hr(1, 'superadmin'));
        $this->get($url)->assertOk()->assertSee('Kelola template')->assertDontSee('menjanjikan');
        $this->post($url, ['name' => 'Baru Sekali', 'tier' => 'full', 'source' => 'landscape'])->assertRedirect();
        $t = CardTemplate::latest('id')->first();
        $this->assertFalse($t->is_active);
        $this->get("$url/$t->id/edit")->assertOk()->assertSee('Tambah komponen');

        $design = CardTemplate::first()->design;
        $this->putJson("$url/$t->id/design", ['name' => 'Nama B', 'design' => $design])->assertOk();
        $this->assertEquals($design, $t->fresh()->design);
        $design['sides']['front']['els'] = [];
        $this->putJson("$url/$t->id/design", ['name' => 'Nama B', 'design' => $design])->assertUnprocessable();

        $this->put("$url/$t->id", ['name' => 'Nama C', 'tier' => 'premium', 'sort' => 3, 'is_active' => 1])->assertRedirect();
        $this->assertSame(['Nama C', 'premium', true], [$t->fresh()->name, $t->fresh()->tier, $t->fresh()->is_active]);
        $this->put("$url/$t->id", ['name' => 'C', 'tier' => 'ngawur', 'sort' => 3])->assertSessionHasErrors('tier');

        // Salinan template lain, lalu hapus: desain pelanggan tidak ikut hilang.
        $this->post($url, ['name' => 'Salinan', 'tier' => 'free', 'source' => (string) $t->id])->assertRedirect();
        $this->assertEquals($t->fresh()->design, CardTemplate::latest('id')->first()->design);
        $design = CardDesign::create(['company_id' => 1, 'card_template_id' => $t->id, 'name' => 'A', 'design' => $t->design]);
        $this->delete("$url/$t->id")->assertRedirect();
        $this->assertNull($design->fresh()->card_template_id);

        // Seeder ulang tidak menimpa perubahan superadmin.
        CardTemplate::where('slug', 'klasik')->update(['name' => 'Diubah']);
        $this->seed(CardTemplateSeeder::class);
        $this->assertSame('Diubah', CardTemplate::where('slug', 'klasik')->value('name'));

        CardTemplate::where('tier', 'premium')->first()->update(['is_active' => false]);
        $this->get($url)->assertSee('Paket Premium menjanjikan 5 template');
    }

    public function test_akses_dibatasi_role_dan_perusahaan(): void
    {
        $id = $this->design(1)->id;
        $this->getJson('/name-card')->assertUnauthorized();
        $this->actingAs($this->hr(1, 'karyawan'))->get('/name-card')->assertForbidden();

        $this->actingAs($this->hr(2));
        $this->get("/name-card/designs/$id/edit")->assertNotFound();
        $this->get("/name-card/designs/$id/print")->assertNotFound();
        $this->putJson("/name-card/designs/$id", ['name' => 'x', 'design' => CardTemplate::first()->design])->assertNotFound();
        $this->delete("/name-card/designs/$id")->assertNotFound();
        $this->postJson('/name-card/employees/10/replace-qr')->assertNotFound();
    }

    public function test_aturan_qr_dijaga_server(): void
    {
        app(TemplateAccess::class)->setPackage(1, 'premium');
        $id = $this->design(1)->id;
        $this->actingAs($this->hr(1));
        $ok = CardTemplate::first()->design;
        $q = array_search('qr', array_column($ok['sides']['front']['els'], 't'), true);
        $save = fn (array $d) => $this->putJson("/name-card/designs/$id", ['name' => 'Baru', 'design' => $d]);

        $save($ok)->assertOk();

        $bad = $ok; $bad['sides']['front']['els'][$q]['w'] = $bad['sides']['front']['els'][$q]['h'] = 15;
        $save($bad)->assertUnprocessable();
        $bad = $ok; $bad['sides']['front']['els'][$q]['x'] = 40;
        $save($bad)->assertUnprocessable();
        $bad = $ok; unset($bad['sides']['front']['els'][$q]);
        $save($bad)->assertUnprocessable();
        $bad = $ok; $bad['sides']['front']['els'][] = ['t' => 'rect', 'x' => 20, 'y' => 60, 'w' => 5, 'h' => 5, 'fill' => '#ff0000'];
        $save($bad)->assertUnprocessable();
        $bad = $ok; $bad['sides']['back']['els'][] = ['t' => 'image', 'x' => 1, 'y' => 1, 'w' => 5, 'h' => 5, 'src' => 'https://evil.test/a.png'];
        $save($bad)->assertUnprocessable();
    }

    public function test_lengkungan(): void
    {
        app(TemplateAccess::class)->setPackage(1, 'premium');
        $id = $this->design(1)->id;
        $this->actingAs($this->hr(1));
        $base = CardTemplate::first()->design;
        $curve = ['t' => 'curve', 'x' => 0, 'y' => 60, 'w' => 54, 'h' => 25.6, 'pts' => [[0, 0.4], [0.335, 0.1], [1, 0.8]], 'mode' => 'down', 'thick' => 1, 'fill' => '$accent', 'opacity' => 1];
        $save = function (array $c, bool $behind = true) use ($id, $base) {
            $behind ? array_unshift($base['sides']['front']['els'], $c) : $base['sides']['front']['els'][] = $c;

            return $this->putJson("/name-card/designs/$id", ['name' => 'x', 'design' => $base]);
        };

        $save($curve)->assertOk();
        $this->assertEquals($curve['pts'], CardDesign::find($id)->design['sides']['front']['els'][0]['pts']);
        $save($curve, false)->assertUnprocessable(); // menutupi QR
        foreach ([null, [[0, 0]], [[0, 0], [0.5, 2], [1, 0]], [[0, 0], [0.6, 0], [0.4, 0], [1, 0]], [[0.2, 0], [1, 0]], [[0, 'a'], [1, 0]]] as $pts) {
            $save(['pts' => $pts] + $curve)->assertUnprocessable();
        }
    }

    public function test_halaman_editor_cetak_dan_unggah(): void
    {
        app(TemplateAccess::class)->setPackage(1, 'premium');
        Storage::fake('public');
        $d = $this->design(1);
        $this->actingAs($this->hr(1));
        $this->get("/name-card/designs/$d->id/edit")->assertOk()->assertSee('Tambah komponen');
        $this->get("/name-card/designs/$d->id/print")->assertOk()->assertSee('Karyawan 1')->assertDontSee('Karyawan 2');
        $this->assertDatabaseCount('employee_cards', 1);

        $url = $this->postJson('/name-card/uploads', ['image' => UploadedFile::fake()->image('a.png')])->assertCreated()->json('data.url');
        $design = $d->design;
        $design['sides']['back']['els'][] = ['t' => 'image', 'x' => 1, 'y' => 1, 'w' => 5, 'h' => 5, 'src' => $url];
        $this->putJson("/name-card/designs/$d->id", ['name' => 'B', 'design' => $design])->assertOk();
        $this->postJson('/name-card/uploads', ['image' => UploadedFile::fake()->create('a.svg', 1, 'image/svg+xml')])->assertUnprocessable();
    }

    public function test_siklus_kode_qr(): void
    {
        $qr = app(QrCardService::class);
        $old = $qr->forEmployee(1, 10);
        $this->assertSame($old->id, $qr->forEmployee(1, 10)->id);
        $this->assertSame(10, $qr->resolve(" $old->token\n", 1)->employee_id);
        $this->assertNull($qr->resolve($old->token, 2), 'alat perusahaan lain');
        $this->assertNull($qr->resolve('EMP001', 1));

        $new = $this->actingAs($this->hr(1))->postJson('/name-card/employees/10/replace-qr')->assertOk()->json('data.token');
        $this->assertNull($qr->resolve($old->token, 1));
        $this->assertNotNull($qr->resolve($new, 1));

        $qr->replace(1, 10);
        $qr->revoke(1, 10);
        $this->assertSame(3, EmployeeCard::count());
        $this->assertSame(0, EmployeeCard::where('active', 1)->count());
    }
}
