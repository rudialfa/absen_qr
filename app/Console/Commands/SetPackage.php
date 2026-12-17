<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Modules\NameCard\Services\TemplateAccess;
use Illuminate\Console\Command;

/** Mengaktifkan paket secara manual, selama payment belum disambungkan. */
class SetPackage extends Command
{
    protected $signature = 'package:set {company : ID perusahaan} {package : free, premium, atau full}';

    protected $description = 'Mengatur paket name card perusahaan';

    public function handle(TemplateAccess $access): int
    {
        $company = Company::find($this->argument('company'));
        $package = $this->argument('package');

        if (! $company || ! in_array($package, ['free', 'premium', 'full'], true)) {
            $this->error('Perusahaan tidak ditemukan atau nama paket salah.');

            return self::FAILURE;
        }

        $package === 'free'
            ? $access->removePackage($company->id)
            : $access->setPackage($company->id, $package, null, 'manual');
        $this->info("{$company->name}: paket {$package}.");

        return self::SUCCESS;
    }
}
