<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::beginTransaction();
        try {
            $superuser = Role::create([
                'name'          => 'superuser',
                'guard_name'    => 'web',
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            $superuser->syncPermissions(Permission::all());
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
        }
    }
}
