<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        // Chamar os seeders na ordem correta de dependência
        $this->call([
            UserSeeder::class,        // Usuários devem vir primeiro
            QuadraSeeder::class,      // Quadras também
            MensalidadeSeeder::class, // Depende de Usuários e Quadras
            ReservaSeeder::class,     // Depende de Usuários e Quadras
            PagamentoSeeder::class,   // Depende de Usuários e pode depender de Reservas/Mensalidades
            FilaEsperaSeeder::class,  // Depende de Usuários e Quadras
            AgendaBloqueioSeeder::class // Depende de Quadras
        ]);
    }
}
