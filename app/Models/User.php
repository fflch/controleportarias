<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;
    use \Spatie\Permission\Traits\HasRoles;
    use \Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    // Impede apagar quem cadastrou, editou ou recebeu registros (o banco também impede, por
    // restrictOnDelete em items). Fica em booting(), e não em booted(), para rodar
    // antes dos hooks 'deleting' do spatie/permission (HasRoles/HasPermissions), que
    // tiram papéis e permissões do usuário antes do DELETE: se a verificação viesse
    // depois, o usuário perderia as permissões mesmo sem ser apagado.
    // A ValidationException volta para a página anterior com a mensagem de erro.
    protected static function booting(): void
    {
        static::deleting(function (User $user) {
            $total = Item::where('user_id', $user->id)
                ->orWhere('updated_by', $user->id)
                ->orWhere('recebido_por', $user->id)
                ->count();

            if ($total > 0) {
                throw ValidationException::withMessages([
                    'user' => "{$user->name} cadastrou, editou ou recebeu {$total} registro(s) e não pode ser removido.",
                ]);
            }
        });
    }

    // prédio em que o funcionário está atuando (escolhido no topo da tela)
    public function predio()
    {
        return $this->belongsTo(Predio::class);
    }

    // registros (itens) cadastrados pelo usuário
    public function itens()
    {
        return $this->hasMany(Item::class, 'user_id');
    }

    // registros (itens) em que o usuário foi o último a editar
    public function itensEditados()
    {
        return $this->hasMany(Item::class, 'updated_by');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
