<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Usuários do painel: o dono cria logins para a equipe e escolhe o que cada um vê. */
class UsuarioController extends Controller
{
    public function index(): View
    {
        return view('admin.usuarios.lista', ['users' => Usuario::orderByRaw("role = 'owner' desc")->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('create', [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(array_keys(Usuario::ROLES))],
            'password' => ['required', Password::min(8)],
        ], [], ['name' => 'nome', 'role' => 'acesso', 'password' => 'senha']);

        Usuario::create($data);

        return back()->with('status', "Usuário {$data['name']} criado. Passe o e-mail e a senha para ele entrar.");
    }

    public function update(Request $request, Usuario $user): RedirectResponse
    {
        $data = $request->validateWithBag('user'.$user->id, [
            'role' => ['required', Rule::in(array_keys(Usuario::ROLES))],
            'password' => ['nullable', Password::min(8)],
        ], [], ['role' => 'acesso', 'password' => 'nova senha']);

        if ($user->is($request->user()) && $data['role'] !== 'owner') {
            return back()->withErrors(['role' => 'Você não pode tirar o próprio acesso de dono.'], 'user'.$user->id);
        }

        $user->role = $data['role'];
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('status', "Usuário {$user->name} atualizado.");
    }

    public function destroy(Request $request, Usuario $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Você não pode apagar o próprio usuário.');
        abort_if($user->isOwner() && Usuario::where('role', 'owner')->count() <= 1, 422, 'Precisa sobrar pelo menos um dono.');

        $user->delete();

        return back()->with('status', "Usuário {$user->name} removido.");
    }
}
