<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ListaEspera extends Model
{
    use HasFactory;

    /**
     * O nome da tabela associada ao model.
     *
     * @var string
     */
    protected $table = 'lista_esperas';

    /**
     * Os atributos que podem ser atribuídos em massa.
     *
     * @var array
     */
    protected $fillable = [
        'user_id',
        'quadra_id',
        'data',
        'slot',
        'status',
    ];

    /**
     * As cast para os atributos.
     *
     * @var array
     */
    protected $casts = [
        'data' => 'date',
    ];

    // Definição dos relacionamentos
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quadra()
    {
        return $this->belongsTo(Quadra::class);
    }
}
