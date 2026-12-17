<?php

namespace Database\Seeders;

use App\Modules\NameCard\Models\CardTemplate;
use App\Modules\NameCard\Support\DesignValidator;
use Illuminate\Database\Seeder;

/**
 * Template awal: 2 gratis, 5 premium, 13 khusus paket Semua Template.
 * Template yang sudah ada tidak ditimpa, jadi perubahan superadmin aman.
 */
class CardTemplateSeeder extends Seeder
{
    private const TEMPLATES = [
        'free' => ['klasik', 'lanskap'],
        'premium' => ['lengkung', 'malam', 'gelombang', 'diagonal', 'sudut'],
        'full' => ['ombak', 'puncak', 'minimal', 'bingkai', 'blok', 'senja', 'pita', 'lapis', 'tepi', 'eksekutif', 'studio', 'kampus', 'arus'],
    ];

    public function run(DesignValidator $validator): void
    {
        $sort = 0;
        foreach (self::TEMPLATES as $tier => $slugs) {
            foreach ($slugs as $slug) {
                $file = app_path("Modules/NameCard/templates/{$slug}.json");
                $design = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

                CardTemplate::firstOrCreate(['slug' => $slug], [
                    'name' => ucfirst($slug),
                    'tier' => $tier,
                    'design' => $validator->clean($design),
                    'is_active' => true,
                    'sort' => $sort++,
                ]);
            }
        }
    }
}
