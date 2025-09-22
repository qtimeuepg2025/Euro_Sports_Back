<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable; //
use Laravel\Sanctum\HasApiTokens; // ✅ Adicione isso
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Hash;


class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable; // ✅ Inclua HasApiTokens

    protected $table = 'users';

    protected $fillable = [
        'nome',
        'email',
        'password',
        'reset_token',
        'permissao',
        'metodo_login',
        'google_id',
    ];

    protected $hidden = [
        'password',
    ];

    public static function createFromRequest(array $data): self
    {
        return self::create([
            'nome' => $data['nome'],
            'email' => $data['email'],
            'password' => isset($data['senha']) ? Hash::make($data['senha']) : null,
            'permissao' => $data['permissao'] ?? 'user',
            'metodo_login' => isset($data['google_id']) ? 'google' : 'email',
            'google_id' => $data['google_id'] ?? null,
        ]);
    }

    public function userTokens()
    {
        return $this->hasMany(UserToken::class, 'user_id');
    }

    public function mensalidades()
    {
        return $this->hasMany(Mensalidade::class, 'user_id');
    }

    public function reservas()
    {
        return $this->hasMany(Reserva::class, 'user_id');
    }

    public function pagamentos()
    {
        return $this->hasMany(Pagamento::class, 'user_id');
    }

    public function filaEspera()
    {
        return $this->hasMany(FilaEspera::class, 'user_id');
    }
}
