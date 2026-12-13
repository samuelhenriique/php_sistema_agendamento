<x-layouts.admin title="Usuários">
    <div class="grid max-w-5xl grid-cols-1 gap-6 lg:grid-cols-[1fr_340px]">
        <section class="card min-w-0 self-start">
            <div class="border-b border-zinc-100 px-6 py-4">
                <h2 class="font-semibold text-zinc-900">Quem entra no painel</h2>
                <p class="text-sm text-zinc-500"><strong class="font-medium text-zinc-700">Dono</strong> vê tudo. <strong class="font-medium text-zinc-700">Funcionário</strong> vê agenda, agendamentos, clientes e bloqueios, sem números, preços nem configurações.</p>
            </div>
            @foreach ($users as $u)
                @php $bag = $errors->getBag('user'.$u->id); @endphp
                <div class="border-b border-zinc-100 px-6 py-4 last:border-0" x-data="{ edit: @js($bag->any()) }">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full {{ $u->isOwner() ? 'bg-brand-600 text-white' : 'bg-zinc-100 text-zinc-600' }} font-semibold">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-zinc-900">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs font-normal text-zinc-400">(você)</span>@endif</p>
                            <p class="truncate text-sm text-zinc-500">{{ $u->email }}</p>
                        </div>
                        <span class="badge {{ $u->isOwner() ? 'bg-brand-50 text-brand-700 ring-brand-600/20' : 'bg-zinc-100 text-zinc-600 ring-zinc-500/20' }}">{{ $u->roleLabel() }}</span>
                        <button type="button" @click="edit = !edit" class="btn-ghost btn-sm" aria-label="Editar {{ $u->name }}"><x-icone name="pencil" class="size-4"/></button>
                    </div>
                    <div x-show="edit" x-collapse x-cloak>
                        <form method="POST" action="{{ route('admin.users.update', $u) }}" class="mt-4 grid gap-3 sm:grid-cols-[160px_1fr_auto] sm:items-end">
                            @csrf @method('PATCH')
                            <div>
                                <label class="field-label">Acesso</label>
                                <select name="role" class="field py-2.5" @disabled($u->is(auth()->user()))>
                                    @foreach (\App\Models\Usuario::ROLES as $role => $label)
                                        <option value="{{ $role }}" @selected($u->role === $role)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if ($u->is(auth()->user()))<input type="hidden" name="role" value="owner">@endif
                            </div>
                            <div>
                                <label class="field-label">Nova senha <span class="font-normal text-zinc-400">(opcional)</span></label>
                                <input name="password" type="text" autocomplete="off" class="field py-2.5" placeholder="Deixe vazio para manter">
                            </div>
                            <button class="btn-dark py-2.5">Salvar</button>
                            @foreach ($bag->all() as $msg)<p class="field-error sm:col-span-3">{{ $msg }}</p>@endforeach
                        </form>
                        @unless ($u->is(auth()->user()))
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="mt-3" x-data @submit="if (!confirm('Remover o acesso de {{ $u->name }}?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button class="text-sm font-medium text-rose-600 hover:text-rose-700">Remover acesso</button>
                            </form>
                        @endunless
                    </div>
                </div>
            @endforeach
        </section>

        <form method="POST" action="{{ route('admin.users.store') }}" class="card space-y-4 self-start p-5 sm:p-6">
            @csrf
            <h2 class="font-semibold text-zinc-900">Novo usuário</h2>
            @php $c = $errors->getBag('create'); @endphp
            <div>
                <label for="u-name" class="field-label">Nome</label>
                <input id="u-name" name="name" value="{{ old('name') }}" required class="field">
                @if ($c->has('name'))<p class="field-error">{{ $c->first('name') }}</p>@endif
            </div>
            <div>
                <label for="u-email" class="field-label">E-mail</label>
                <input id="u-email" name="email" type="email" value="{{ old('email') }}" required class="field">
                @if ($c->has('email'))<p class="field-error">{{ $c->first('email') }}</p>@endif
            </div>
            <div>
                <label for="u-role" class="field-label">Acesso</label>
                <select id="u-role" name="role" class="field">
                    <option value="staff" @selected(old('role', 'staff') === 'staff')>Funcionário</option>
                    <option value="owner" @selected(old('role') === 'owner')>Dono</option>
                </select>
            </div>
            <div>
                <label for="u-password" class="field-label">Senha inicial</label>
                <input id="u-password" name="password" type="text" autocomplete="off" required class="field" placeholder="Mínimo 8 caracteres">
                <p class="mt-1 text-xs text-zinc-500">Ele pode trocar depois em Minha conta.</p>
                @if ($c->has('password'))<p class="field-error">{{ $c->first('password') }}</p>@endif
            </div>
            <button class="btn-dark w-full"><x-icone name="plus" class="size-4"/> Criar usuário</button>
        </form>
    </div>
</x-layouts.admin>
