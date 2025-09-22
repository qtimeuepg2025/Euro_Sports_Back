<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Quadra;
use App\Models\Mensalidade;
use Carbon\Carbon;

class MensalidadeSeeder extends Seeder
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
            Mensalidade::create([
                'user_id' => $user1->id, // CORRIGIDO: mudado de 'usuario_id' para 'user_id'
                'quadra_id' => $quadraFutsal->id, // Use a chave primária 'id' da quadra
                'data_inicio' => Carbon::now()->subMonths(1)->startOfMonth(), // Mês passado
                'slot' => '20:00', // Exemplo de slot fixo para mensalidade
                'status' => 'ativo',
                'valor_total' => $quadraFutsal->preco_normal_mensal,
            ]);

            Mensalidade::create([
                'user_id' => $user1->id, // CORRIGIDO: mudado de 'usuario_id' para 'user_id'
                'quadra_id' => $quadraFutsal->id, // Use a chave primária 'id' da quadra
                'data_inicio' => Carbon::now()->startOfMonth(), // Mês atual
                'slot' => '20:00',
                'status' => 'ativo',
                'valor_total' => $quadraFutsal->preco_normal_mensal,
            ]);

        } else {
            $this->command->info('Usuários ou Quadras não encontrados para criar mensalidades.');
        }
    }
}
