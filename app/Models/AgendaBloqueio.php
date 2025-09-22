<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgendaBloqueio extends Model
{
    // A chave primária é 'id', que é o padrão do Laravel
    // Remova a linha 'protected $primaryKey = 'bloqueio_id';' ou mude para 'id'
    // protected $primaryKey = 'id'; // Opcional, pois 'id' é o padrão

    protected $fillable = [
        'quadra_id',
        'data',
        'slot',
    ];

    protected $casts = [
        'data' => 'date',
    ];

    public function quadra()
    {
        return $this->belongsTo(Quadra::class, 'quadra_id');
    }
}
