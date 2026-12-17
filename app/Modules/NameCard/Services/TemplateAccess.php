<?php

namespace App\Modules\NameCard\Services;

use App\Modules\NameCard\Models\CardDesign;
use App\Modules\NameCard\Models\CardPackage;
use App\Modules\NameCard\Models\CardTemplate;
use App\Modules\NameCard\Models\CardTemplateUnlock;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * free    : template Gratis, hanya bisa ganti warna
 * premium : + template Premium, bebas desain
 * full    : semua template, bebas desain
 */
class TemplateAccess
{
    /** Paket aktif perusahaan: free, premium, atau full. */
    public function packageOf(int $companyId): string
    {
        $row = CardPackage::where('company_id', $companyId)->first();

        return $row && (! $row->expires_at || $row->expires_at->isFuture()) ? $row->package : 'free';
    }

    /**
     * Panggil dari program payment Anda setelah pembayaran LUNAS.
     * $expiresAt null = selamanya. Aman dipanggil berulang untuk pembayaran yang sama.
     */
    public function setPackage(int $companyId, string $package, ?DateTimeInterface $expiresAt = null, ?string $reference = null): void
    {
        if (! in_array($package, ['premium', 'full'], true)) {
            throw new InvalidArgumentException('Paket harus premium atau full.');
        }

        CardPackage::updateOrCreate(
            ['company_id' => $companyId],
            ['package' => $package, 'expires_at' => $expiresAt, 'reference' => $reference],
        );
    }

    /** Kembali ke Gratis. Desain yang sudah dibuat tetap ada dan tetap bisa dicetak. */
    public function removePackage(int $companyId): void
    {
        CardPackage::where('company_id', $companyId)->delete();
    }

    public function canUse(int $companyId, CardTemplate $template): bool
    {
        return $template->is_active && (
            $this->covers($this->packageOf($companyId), $template->tier)
            || in_array($template->id, $this->unlockedIds($companyId), true)
        );
    }

    /** Bebas mengubah desain, bukan hanya warna. */
    public function canCustomize(int $companyId, ?CardDesign $design = null): bool
    {
        return $this->packageOf($companyId) !== 'free'
            || ($design?->card_template_id && in_array((int) $design->card_template_id, $this->unlockedIds($companyId), true));
    }

    public function covers(string $package, string $tier): bool
    {
        return array_search($tier, CardTemplate::TIERS, true) <= array_search($package, CardTemplate::TIERS, true);
    }

    /** @return array<int, int> */
    public function unlockedIds(int $companyId): array
    {
        return CardTemplateUnlock::where('company_id', $companyId)
            ->pluck('card_template_id')->map(fn ($id) => (int) $id)->all();
    }

    /** Opsional: buka satu template saja untuk satu perusahaan, di luar paket. */
    public function unlock(int $companyId, int $templateId, ?string $reference = null): void
    {
        CardTemplateUnlock::firstOrCreate(
            ['company_id' => $companyId, 'card_template_id' => $templateId],
            ['reference' => $reference],
        );
    }
}
