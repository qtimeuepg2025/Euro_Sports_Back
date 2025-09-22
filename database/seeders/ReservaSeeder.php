<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;    // Importe o Model User
use App\Models\Quadra;  // Importe o Model Quadra
use App\Models\Reserva; // Importe o Model Reserva
use Carbon\Carbon;      // Para trabalhar com datas e horas

class ReservaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Obter alguns IDs de usuários e quadras existentes
        $user1 = User::where('email', 'user1@teste.com')->first();
        $user2 = User::where('email', 'user2@teste.com')->first();
        $quadraFutsal = Quadra::where('nome', 'Campo Society A')->first();
        $quadraTenis = Quadra::where('nome', 'Quadra Tênis B')->first();

        if ($user1 && $user2 && $quadraFutsal && $quadraTenis) {
            // Reserva futura para user1 na quadra de futsal
            Reserva::create([
                'user_id' => $user1->id,
                'quadra_id' => $quadraFutsal->id,
                'tipo_reserva' => 'unica',
                'mensalidade_id' => null,
                'pagamento_id' => null,
                'pagamento_faltante' => 80.00,
                'data' => Carbon::today()->addDays(2)->format('Y-m-d'),
                'slot' => '19:00',
                'status' => 'pendente',
            ]);

            // Outra reserva futura para user2 na quadra de tênis
            Reserva::create([
                'user_id' => $user2->id,
                'quadra_id' => $quadraTenis->id,
                'tipo_reserva' => 'unica',
                'mensalidade_id' => null,
                'pagamento_id' => null,
                'pagamento_faltante' => 70.00,
                'data' => Carbon::today()->addDays(3)->format('Y-m-d'),
                'slot' => '10:00',
                'status' => 'pendente',
            ]);

            // Exemplo de reserva já confirmada (passada)
            Reserva::create([
                'user_id' => $user1->id,
                'quadra_id' => $quadraFutsal->id,
                'tipo_reserva' => 'unica',
                'mensalidade_id' => null,
                'pagamento_id' => null,
                'pagamento_faltante' => 0.00,
                'data' => Carbon::today()->subDays(5)->format('Y-m-d'),
                'slot' => '18:00',
                'status' => 'confirmada', // CORRIGIDO: mudado de 'concluida' para 'confirmada'
            ]);

        } else {
            $this->command->info('Usuários ou Quadras não encontrados para criar reservas. Certifique-se de que UserSeeder e QuadraSeeder foram executados primeiro.');
        }
    }
}
