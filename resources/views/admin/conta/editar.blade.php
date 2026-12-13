<x-layouts.admin title="Minha conta">
    <form method="POST" action="{{ route('admin.account.update') }}" class="card max-w-xl space-y-5 p-5 sm:p-8">
        @csrf @method('PUT')
        <div class="flex items-center gap-4">
            <span class="grid size-12 place-items-center rounded-full bg-brand-600 font-display text-lg font-semibold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div>
                <p class="font-semibold text-zinc-900">{{ $user->name }}</p>
                <p class="text-sm text-zinc-500">{{ $user->roleLabel() }}</p>
            </div>
        </div>

        <div>
            <label for="name" class="field-label">Nome</label>
            <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="field">
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="email" class="field-label">E-mail de acesso</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required class="field">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="rounded-2xl bg-zinc-50 p-4 ring-1 ring-zinc-100">
            <p class="flex items-center gap-2 text-sm font-semibold text-zinc-900"><x-icone name="lock" class="size-4"/> Trocar senha <span class="font-normal text-zinc-500">(opcional)</span></p>
            <div class="mt-3 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="field-label">Nova senha</label>
                    <input id="password" name="password" type="password" autocomplete="new-password" class="field" placeholder="Mínimo 8 caracteres">
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="field-label">Repita a nova senha</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="field">
                </div>
            </div>
        </div>

        <div>
            <label for="current_password" class="field-label">Senha atual</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="field">
            <p class="mt-1 text-xs text-zinc-500">Para confirmar que é você.</p>
            @error('current_password')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <button class="btn-dark w-full sm:w-auto"><x-icone name="check" class="size-4"/> Salvar</button>
    </form>
</x-layouts.admin>
