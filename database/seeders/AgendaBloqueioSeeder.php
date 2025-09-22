<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Quadra;
use App\Models\AgendaBloqueio;
use Carbon\Carbon;

class AgendaBloqueioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Encontre uma quadra específica para bloquear
        $quadraTenis = Quadra::where('nome', 'Quadra Tênis B')->first();

        // Verifique se a quadra foi encontrada antes de continuar
        if ($quadraTenis) {
            AgendaBloqueio::create([
                'quadra_id' => $quadraTenis->id, // CORRIGIDO: Garante que o ID da quadra seja passado
                'data' => Carbon::now()->addDays(4), // Exemplo: daqui a 4 dias
                'slot' => '14:00',
            ]);
        } else {
            $this->command->info('Quadra não encontrada para criar bloqueio.');
        }
    }
}
