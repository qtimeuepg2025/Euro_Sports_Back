<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserToken extends Model
{
    // Esta linha é opcional, pois 'user_tokens' segue a convenção do Laravel para o Model 'UserToken'.
    protected $table = 'user_tokens';

    // **CORREÇÃO NECESSÁRIA AQUI:**
    // Sua migração usa $table->id();, então a chave primária da tabela é 'id'.
    // Esta linha causa uma incompatibilidade.
    // Você deve removê-la, pois 'id' é o valor padrão do Laravel para a chave primária.
    // protected $primaryKey = 'token_id'; // <--- REMOVA ESTA LINHA OU MUDELA PARA 'id'

    protected $fillable = [
        'user_id',
        'refresh',
        'expiracao',
        'criado_em',
    ];

    // O token não usa timestamps padrão do Laravel (created_at, updated_at), então isso está correto.
    public $timestamps = false;

    // Relacionamento: Um user_token pertence a um usuário
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
