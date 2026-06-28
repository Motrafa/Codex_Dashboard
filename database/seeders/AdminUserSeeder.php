<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Permission;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // إضافة Maram
        $user1 = User::create([
            'name' => 'Maram',
            'email' => 'maram@admin.com',
            'password' => Hash::make('123456'),
            'phone' => '0555111111',
            'status' => 'active'
        ]);
        
        Permission::create([
            'user_id' => $user1->user_id,
            'user_type' => 'admin'
        ]);
        
        // إضافة Aliaa
        $user2 = User::create([
            'name' => 'Aliaa',
            'email' => 'aliaa@admin.com',
            'password' => Hash::make('123456'),
            'phone' => '0555222222',
            'status' => 'active'
        ]);
        
        Permission::create([
            'user_id' => $user2->user_id,
            'user_type' => 'admin'
        ]);
        
        $this->command->info('تم إضافة الأدمن بنجاح!');
        $this->command->info('maram@admin.com / 123456');
        $this->command->info('aliaa@admin.com / 123456');
    }
}