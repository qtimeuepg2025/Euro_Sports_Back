<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mensalidade extends Model
{
    // O nome da tabela 'mensalidades' é a convenção padrão do Laravel
    // para o Model 'Mensalidade', então esta linha é opcional.
    protected $table = 'mensalidades';

    // A chave primária é 'id' por padrão. A linha 'protected $primaryKey' foi removida
    // para evitar conflitos com a coluna 'id' criada pela migração.

    protected $fillable = [
        'user_id',
        'quadra_id',
        'data_inicio',
        'slot',
        'status',
        'valor_total',
    ];

    // O uso de 'casts' é uma ótima prática para garantir a tipagem correta dos dados.
    protected $casts = [
        'data_inicio' => 'date',
        'valor_total' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quadra()
    {
        return $this->belongsTo(Quadra::class);
    }
}
