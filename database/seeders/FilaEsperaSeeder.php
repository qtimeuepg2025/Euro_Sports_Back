<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Quadra;
use App\Models\FilaEspera;
use Carbon\Carbon;

class FilaEsperaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user1 = User::where('email', 'user1@teste.com')->first();
        $quadraFutsal = Quadra::where('nome', 'Campo Society A')->first();

        if ($user1 && $quadraFutsal) {
            FilaEspera::create([
                'user_id' => $user1->id, // CORRIGIDO: mudado de 'usuario_id' para 'user_id'
                'quadra_id' => $quadraFutsal->id, // CORRIGIDO: mudado de 'quadra_id' para 'id'
                'data' => Carbon::today()->addDay(),
                'slot' => '19:00',
                'status' => 'aguardando', // Valor do enum: 'aguardando', 'notificado', 'reservado', 'cancelado'
            ]);
        } else {
            $this->command->info('Usuários ou Quadras não encontrados para criar a fila de espera.');
        }
    }
}
