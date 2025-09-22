<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reserva extends Model
{
    protected $table = 'reservas';

    protected $fillable = [
        'user_id',
        'quadra_id',
        'tipo_reserva',
        'mensalidade_id',
        'pagamento_id',
        'pagamento_faltante',
        'data',
        'slot',
        'status',
        'cliente_nome',
    ];

    // O uso de 'casts' é uma ótima prática para garantir a tipagem correta dos dados.
    protected $casts = [
        'data' => 'date',
        'pagamento_faltante' => 'decimal:2',
    ];

    // Relacionamento: Uma reserva pertence a um usuário
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relacionamento: Uma reserva pertence a uma quadra
    public function quadra()
    {
        return $this->belongsTo(Quadra::class);
    }

    // Relacionamento: Uma reserva pode pertencer a uma mensalidade (mensalidade_id é uma FK opcional)
    public function mensalidade()
    {
        return $this->belongsTo(Mensalidade::class);
    }

    // Relacionamento: Uma reserva pode pertencer a um pagamento (pagamento_id é uma FK opcional)
    public function pagamento()
    {
        return $this->belongsTo(Pagamento::class);
    }
}
