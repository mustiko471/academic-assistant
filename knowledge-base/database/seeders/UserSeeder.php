<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::beginTransaction();
        try {
            $superuser = User::create([
                'name'      => 'Superuser',
                'email'     => 'devapps333@gmail.com',
                'password'  => Hash::make('1234'),
                'created_by' => 1,
            ]);
            $superuser->assignRole('superuser');
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
        }
    }
}
