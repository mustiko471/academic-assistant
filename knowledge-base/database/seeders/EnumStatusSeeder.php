<?php

namespace Database\Seeders;

use App\Models\EnumStatus;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class EnumStatusSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = Carbon::now();

        $items = [
            [
                'name' => 'Yes',
                'code' => 'boolean',
                'value' => '1',
                'descp' => 'Pilihan boolean true',
            ],
            [
                'name' => 'No',
                'code' => 'boolean',
                'value' => '0',
                'descp' => 'Pilihan boolean false',
            ],
            [
                'name' => 'Draft',
                'code' => 'doc_status',
                'value' => 'draft',
                'descp' => 'Dokumen masih draft dan belum dipublikasikan',
            ],
            [
                'name' => 'Published',
                'code' => 'doc_status',
                'value' => 'published',
                'descp' => 'Dokumen aktif dan dapat digunakan sebagai knowledge base',
            ],
            [
                'name' => 'Archived',
                'code' => 'doc_status',
                'value' => 'archived',
                'descp' => 'Dokumen diarsipkan dan tidak diprioritaskan',
            ],
        ];

        foreach ($items as $item) {
            EnumStatus::query()->updateOrCreate(
                [
                    'code' => $item['code'],
                    'value' => $item['value'],
                ],
                [
                    'name' => $item['name'],
                    'descp' => $item['descp'],
                    'is_active' => true,
                    'updated_at' => $now,
                ],
            );
        }
    }
}
