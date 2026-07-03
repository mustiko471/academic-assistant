<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed default document categories for KB uploads.
     */
    public function run(): void
    {
        $categories = [
            'Kurikulum (PDF)',
            'Biaya Kuliah',
            'FAQ PMB',
            'Jadwal Akademik',
            'SOP Kampus',
            'Beasiswa',
            'Peraturan Akademik',
            'Panduan Administrasi',
        ];

        foreach ($categories as $name) {
            Category::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'descp' => "Kategori dokumen {$name}",
                    'is_active' => true,
                ],
            );
        }
    }
}
