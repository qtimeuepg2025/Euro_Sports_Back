<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Quadra extends Model
{
    // Esta linha é opcional, pois 'quadras' segue a convenção do Laravel para o Model 'Quadra'.
    protected $table = 'quadras';

    // **CORREÇÃO NECESSÁRIA AQUI:**
    // Sua migração usa $table->id();, então a chave primária da tabela é 'id'.
    // Esta linha causa uma incompatibilidade.
    // Você deve removê-la, pois 'id' é o valor padrão do Laravel para a chave primária.
    // protected $primaryKey = 'quadra_id'; // <--- REMOVA ESTA LINHA OU MUDELA PARA 'id'

    protected $fillable = [
        'nome',
        'tipo',
        'hora_abertura',
        'hora_fechamento',
        'preco_normal',
        'preco_noturno',
        'preco_normal_mensal',
        'preco_noturno_mensal',
    ];

    protected $casts = [
        'preco_normal' => 'decimal:2',
        'preco_noturno' => 'decimal:2',
        'preco_normal_mensal' => 'decimal:2',
        'preco_noturno_mensal' => 'decimal:2',
    ];

    public function mensalidades()
    {
        return $this->hasMany(Mensalidade::class, 'quadra_id');
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class, 'quadra_id');
    }

    public function agendaBloqueios()
    {
        return $this->hasMany(AgendaBloqueio::class, 'quadra_id');
    }

    public function filaEspera()
    {
        return $this->hasMany(FilaEspera::class, 'quadra_id');
    }
}
