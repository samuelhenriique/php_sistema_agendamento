<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'users';

    /** @use HasFactory<UsuarioFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['owner' => 'Dono', 'staff' => 'Funcionário'];

    /** Dono vê tudo; funcionário fica na agenda, agendamentos e clientes. */
    public function isOwner(): bool
    {
        return ($this->role ?? 'owner') === 'owner';
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role ?? 'owner'] ?? 'Dono';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
