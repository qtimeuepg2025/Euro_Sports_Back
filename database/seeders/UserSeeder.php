<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Usuário Administrador
        User::create([
            'nome' => 'Admin Teste',
            'email' => 'admin@teste.com',
            'password' => Hash::make('password'),
            'permissao' => 'admin',
            'metodo_login' => 'email',
            'google_id' => null,
        ]);

        // Usuário Comum 1
        User::create([
            'nome' => 'Usuario Comum Um',
            'email' => 'user1@teste.com',
            'password' => Hash::make('password'),
            'permissao' => 'user', // CORRIGIDO: mudado de 'usuario' para 'user'
            'metodo_login' => 'email',
            'google_id' => null,
        ]);

        // Usuário Comum 2
        User::create([
            'nome' => 'Usuario Comum Dois',
            'email' => 'user2@teste.com',
            'password' => Hash::make('password'),
            'permissao' => 'user', // CORRIGIDO: mudado de 'usuario' para 'user'
            'metodo_login' => 'email',
            'google_id' => null,
        ]);
    }
}
