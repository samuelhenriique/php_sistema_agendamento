<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Minha conta: cada usuário troca o próprio nome, e-mail e senha. */
class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [
            'current_password.required' => 'Digite sua senha atual para salvar.',
            'current_password.current_password' => 'Senha atual incorreta.',
            'password.confirmed' => 'A confirmação não bate com a nova senha.',
        ], ['password' => 'nova senha', 'name' => 'nome']);

        $user->fill(['name' => $data['name'], 'email' => $data['email']]);
        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }
        $user->save();

        return back()->with('status', filled($data['password'] ?? null) ? 'Dados e senha atualizados.' : 'Dados atualizados.');
    }
}
