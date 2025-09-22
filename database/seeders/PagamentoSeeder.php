<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Pagamento;
use App\Models\Reserva;
use Carbon\Carbon;

class PagamentoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $user1 = User::where('email', 'user1@teste.com')->first();
        $user2 = User::where('email', 'user2@teste.com')->first();

        if ($user1 && $user2) {
            // Pagamento de uma reserva avulsa (exemplo)
            $reserva1 = Reserva::where('user_id', $user1->id)
                ->where('data', Carbon::today()->addDays(2)->format('Y-m-d'))
                ->first();

            $pagamento1 = Pagamento::create([
                'user_id' => $user1->id,
                'metodo' => 'cartao', // CORRIGIDO: mudado de 'cartao_credito' para 'cartao'
                'valor' => 80.00,
                'status' => 'pago', // CORRIGIDO: mudado de 'concluido' para 'pago'
            ]);

            // Associar o pagamento à reserva, se a reserva existir
            if ($reserva1) {
                $reserva1->update([
                    'pagamento_id' => $pagamento1->id,
                    'pagamento_faltante' => 0.00,
                    'status' => 'confirmada',
                ]);
            }

            // Pagamento de uma mensalidade (exemplo)
            Pagamento::create([
                'user_id' => $user2->id,
                'metodo' => 'pix',
                'valor' => 550.00,
                'status' => 'pago', // CORRIGIDO: mudado de 'concluido' para 'pago'
            ]);

        } else {
            $this->command->info('Usuários não encontrados para criar pagamentos.');
        }
    }
}
