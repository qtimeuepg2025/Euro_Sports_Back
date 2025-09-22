<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Quadra; // Importe o Model Quadra

class QuadraSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Quadra de Futebol Society
        Quadra::create([
            'nome' => 'Campo Society A',
            'tipo' => 'futebol', // CORRIGIDO: mudado de 'futsal' para 'futebol' para corresponder à enum
            'status' => 'ativo',
            'hora_abertura' => '08:00',
            'hora_fechamento' => '23:00',
            'preco_normal' => 80.00,
            'preco_noturno' => 120.00,
            'preco_normal_mensal' => 600.00,
            'preco_noturno_mensal' => 900.00,
        ]);

        // Quadra de Vôlei
        Quadra::create([
            'nome' => 'Quadra Vôlei 1',
            'tipo' => 'volei',
            'status' => 'ativo',
            'hora_abertura' => '09:00',
            'hora_fechamento' => '22:00',
            'preco_normal' => 60.00,
            'preco_noturno' => 90.00,
            'preco_normal_mensal' => 500.00,
            'preco_noturno_mensal' => 750.00,
        ]);

        // Quadra de Tênis
        Quadra::create([
            'nome' => 'Quadra Tênis B',
            'tipo' => 'tenis',
            'status' => 'ativo',
            'hora_abertura' => '07:00',
            'hora_fechamento' => '20:00',
            'preco_normal' => 70.00,
            'preco_noturno' => 100.00,
            'preco_normal_mensal' => 550.00,
            'preco_noturno_mensal' => 800.00,
        ]);
    }
}
