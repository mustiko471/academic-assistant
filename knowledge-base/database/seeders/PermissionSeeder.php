<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::beginTransaction();
        try {
            Permission::insert([
                [
                    'name'          => 'create mstRole',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'read mstRole',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'update mstRole',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'delete mstRole',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'create mstPermission',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'read mstPermission',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'update mstPermission',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'delete mstPermission',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'create mstUser',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'read mstUser',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'update mstUser',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'delete mstUser',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'create mstEnumStatus',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'read mstEnumStatus',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'update mstEnumStatus',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
                [
                    'name'          => 'delete mstEnumStatus',
                    'guard_name'    => 'web',
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ],
            ]);
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
        }
    }
}
