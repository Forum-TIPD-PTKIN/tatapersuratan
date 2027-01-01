<?php

namespace Database\Seeders;

use App\Models\Grup;
use App\Models\User;
use App\Models\GrupUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run()
    {
        if (app()->environment() !== 'demo') {
            throw new \RuntimeException('DemoSeeder requires APP_ENV=demo');
        }

        $admin = Grup::firstOrCreate(['grup' => 'Admin']);
        $pengguna = Grup::firstOrCreate(['grup' => 'Pengguna']);

        foreach ([
            ['name' => 'Admin Demo', 'email' => 'admin@surat.ftipd.org', 'group' => $admin],
            ['name' => 'Pengguna Demo', 'email' => 'pengguna@surat.ftipd.org', 'group' => $pengguna],
        ] as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => Hash::make('DemoSurat2027!')]
            );
            GrupUser::firstOrCreate(['user_id' => $user->id, 'grup_id' => $account['group']->id]);
        }
    }
}
