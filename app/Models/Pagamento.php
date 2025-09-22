<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pagamento extends Model
{
    protected $table = 'pagamentos';

    protected $fillable = [
        'user_id',
        'metodo',
        'valor',
        'status', // agora é string
        'tipo',   // agora é string
        'id_mp',  // novo campo
    ];

    protected $casts = [
        'valor' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class, 'pagamento_id');
    }
}
