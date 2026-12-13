<x-layouts.admin title="Configurações">
    @php
        $v = fn (string $field) => old($field, $values[$field] ?? '');
        $phone = preg_replace('/^55/', '', (string) $values['whatsapp']);
        $phoneLabel = strlen($phone) === 11 ? '('.substr($phone, 0, 2).') '.substr($phone, 2, 5).'-'.substr($phone, 7) : $phone;
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-6">
        @csrf @method('PUT')

        @if ($errors->any())
            <div class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700 ring-1 ring-rose-200">Confira os campos marcados abaixo.</div>
        @endif

        {{-- Contato --}}
        <section class="card p-5 sm:p-8">
            <h2 class="font-display text-lg font-semibold text-zinc-900">Contato e endereço</h2>
            <p class="mt-1 text-sm text-zinc-500">Aparecem no site, nas mensagens e nos botões de WhatsApp.</p>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="whatsapp" class="field-label">WhatsApp da loja</label>
                    <input id="whatsapp" name="whatsapp" value="{{ old('whatsapp', $phoneLabel) }}" required inputmode="tel" class="field" placeholder="(48) 99999-9999">
                    @error('whatsapp')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="instagram" class="field-label">Instagram</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-zinc-400">@</span>
                        <input id="instagram" name="instagram" value="{{ $v('instagram') }}" class="field pl-8" placeholder="fr__estetica">
                    </div>
                    @error('instagram')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="address" class="field-label">Endereço</label>
                    <input id="address" name="address" value="{{ $v('address') }}" class="field" placeholder="Rua, número, bairro">
                    @error('address')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="city" class="field-label">Cidade</label>
                    <input id="city" name="city" value="{{ $v('city') }}" class="field" placeholder="Florianópolis - SC">
                    @error('city')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="notify_email" class="field-label">E-mail que recebe os avisos</label>
                    <input id="notify_email" name="notify_email" type="email" value="{{ $v('notify_email') }}" class="field" placeholder="voce@email.com">
                    @error('notify_email')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="google_url" class="field-label">Link do perfil no Google</label>
                    <input id="google_url" name="google_url" type="url" value="{{ $v('google_url') }}" class="field" placeholder="https://maps.app.goo.gl/…">
                    @error('google_url')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- Pix --}}
        <section class="card p-5 sm:p-8">
            <div class="flex items-center gap-3">
                <x-logo-pagamento method="pix" size="sm"/>
                <h2 class="font-display text-lg font-semibold text-zinc-900">Pix</h2>
            </div>
            <p class="mt-1 text-sm text-zinc-500">Com a chave preenchida, o cliente recebe o Pix copia e cola com o valor certo na página do agendamento.</p>
            <div class="mt-6 grid gap-5 sm:grid-cols-3">
                <div class="sm:col-span-3">
                    <label for="pix_key" class="field-label">Chave Pix</label>
                    <input id="pix_key" name="pix_key" value="{{ $v('pix_key') }}" class="field" placeholder="CNPJ, telefone, e-mail ou chave aleatória">
                    @error('pix_key')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="pix_name" class="field-label">Nome do recebedor</label>
                    <input id="pix_name" name="pix_name" value="{{ $v('pix_name') }}" maxlength="25" class="field" placeholder="FR ESTETICA">
                    @error('pix_name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="pix_city" class="field-label">Cidade</label>
                    <input id="pix_city" name="pix_city" value="{{ $v('pix_city') }}" maxlength="15" class="field" placeholder="FLORIANOPOLIS">
                    @error('pix_city')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        {{-- Horários --}}
        <section class="card p-5 sm:p-8">
            <h2 class="font-display text-lg font-semibold text-zinc-900">Horário de funcionamento</h2>
            <p class="mt-1 text-sm text-zinc-500">O site só oferece horários dentro destes. Feriados e folgas avulsas ficam em <a href="{{ route('admin.blocks.index') }}" class="font-medium text-brand-700 hover:underline">Bloqueios</a>.</p>
            <div class="mt-6 divide-y divide-zinc-100">
                @foreach ($days as $day => $label)
                    @php
                        $h = $values['hours'][$day] ?? null;
                        $open = (bool) old("hours.$day.open", $h !== null);
                    @endphp
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 py-3" x-data="{ open: @js($open) }">
                        <label class="flex w-32 items-center gap-3 text-sm font-medium text-zinc-800">
                            <input type="checkbox" name="hours[{{ $day }}][open]" value="1" x-model="open" class="size-4 accent-brand-500">
                            {{ $label }}
                        </label>
                        <div class="flex items-center gap-2" x-show="open">
                            <input type="time" name="hours[{{ $day }}][from]" value="{{ old("hours.$day.from", $h[0] ?? '08:00') }}" class="field w-28 py-2" aria-label="{{ $label }}: abre às">
                            <span class="text-sm text-zinc-400">às</span>
                            <input type="time" name="hours[{{ $day }}][to]" value="{{ old("hours.$day.to", $h[1] ?? '18:00') }}" class="field w-28 py-2" aria-label="{{ $label }}: fecha às">
                        </div>
                        <span x-show="!open" class="text-sm text-zinc-400">Fechado</span>
                        @error("hours.$day.to")<p class="field-error w-full">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <div class="mt-4 border-t border-zinc-100 pt-5">
                <label for="last_start" class="field-label">Recebe carro até</label>
                <input id="last_start" name="last_start" type="time" value="{{ old('last_start', $values['last_start']) }}" class="field w-32 py-2">
                <p class="mt-1 text-xs text-zinc-500">Último horário que o site oferece para começar um serviço. Deixe vazio para oferecer até o serviço caber antes de fechar. Pelo painel você ainda pode encaixar depois.</p>
                @error('last_start')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </section>

        {{-- Regras da agenda --}}
        <section class="card p-5 sm:p-8">
            <h2 class="font-display text-lg font-semibold text-zinc-900">Regras da agenda</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="capacity" class="field-label">Carros ao mesmo tempo</label>
                    <input id="capacity" name="capacity" type="number" min="1" max="20" value="{{ $v('capacity') }}" class="field">
                    <p class="mt-1 text-xs text-zinc-500">Quantos carros a equipe atende em paralelo.</p>
                    @error('capacity')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="slot_interval" class="field-label">Horários a cada</label>
                    <select id="slot_interval" name="slot_interval" class="field">
                        @foreach ([15, 20, 30, 45, 60] as $m)
                            <option value="{{ $m }}" @selected((int) $v('slot_interval') === $m)>{{ $m }} minutos</option>
                        @endforeach
                    </select>
                    @error('slot_interval')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="min_notice" class="field-label">Antecedência mínima (minutos)</label>
                    <input id="min_notice" name="min_notice" type="number" min="0" max="2880" value="{{ $v('min_notice') }}" class="field">
                    <p class="mt-1 text-xs text-zinc-500">Ex.: 60 = só agenda com 1 hora de antecedência.</p>
                    @error('min_notice')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="max_days_ahead" class="field-label">Agenda aberta para quantos dias</label>
                    <input id="max_days_ahead" name="max_days_ahead" type="number" min="1" max="365" value="{{ $v('max_days_ahead') }}" class="field">
                    @error('max_days_ahead')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cancel_notice" class="field-label">Cliente cancela sozinho até (minutos antes)</label>
                    <input id="cancel_notice" name="cancel_notice" type="number" min="0" max="2880" value="{{ $v('cancel_notice') }}" class="field">
                    @error('cancel_notice')<p class="field-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </section>

        <div class="sticky bottom-[calc(var(--safe-bottom)+4.75rem)] z-10 flex justify-end lg:bottom-4">
            <button class="btn-dark h-12 px-6 shadow-lg shadow-zinc-900/20"><x-icone name="check" class="size-4"/> Salvar configurações</button>
        </div>
    </form>

    {{-- Backup --}}
    <section class="card mt-8 max-w-3xl p-5 sm:p-8" id="backup">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="font-display text-lg font-semibold text-zinc-900">Backup do banco</h2>
                <p class="mt-1 text-sm text-zinc-500">Clientes, agendamentos, serviços e números. O site guarda uma cópia toda madrugada (as últimas 14) e outra antes de cada atualização. De vez em quando, baixe uma e guarde fora da hospedagem, no computador ou no Google Drive.</p>
            </div>
            @if ($backups !== null)
                <form method="POST" action="{{ route('admin.backup.store') }}" class="shrink-0">
                    @csrf
                    <button class="btn-dark w-full sm:w-auto"><x-icone name="download" class="size-4"/> Baixar backup agora</button>
                </form>
            @endif
        </div>
        @error('backup')<p class="field-error">{{ $message }}</p>@enderror

        @if ($backups === null)
            <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">O backup automático funciona com o banco SQLite. Com MySQL, use o backup da própria hospedagem.</p>
        @else
            <ul class="mt-5 divide-y divide-zinc-100 text-sm">
                @forelse ($backups->take(8) as $b)
                    <li class="flex items-center gap-3 py-3">
                        <x-icone name="{{ $b['tipo'] === 'atualizacao' ? 'arrow-up' : 'calendar' }}" class="size-4 shrink-0 text-zinc-400"/>
                        <span class="min-w-0 flex-1">
                            <span class="block text-zinc-800">{{ $b['data']->translatedFormat('d/m/Y \à\s H:i') }}</span>
                            <span class="block text-xs text-zinc-500">{{ $b['tipo'] === 'atualizacao' ? 'Antes de uma atualização do site' : 'Cópia diária' }} · {{ \App\Support\CopiaBanco::tamanhoLegivel($b['tamanho']) }}</span>
                        </span>
                        <a href="{{ route('admin.backup.show', $b['nome']) }}" class="btn-ghost btn-sm shrink-0"><x-icone name="download" class="size-4"/> Baixar</a>
                    </li>
                @empty
                    <li class="py-3 text-zinc-500">Nenhuma cópia automática ainda. A primeira é feita na próxima madrugada, ou baixe uma agora.</li>
                @endforelse
            </ul>
        @endif
    </section>

    {{-- Notificações --}}
    <section class="card mt-8 max-w-3xl p-5 sm:p-8">
        <h2 class="font-display text-lg font-semibold text-zinc-900">Avisos no celular</h2>
        <p class="mt-1 text-sm text-zinc-500">Aparelhos que recebem notificação de novo agendamento, confirmação e cancelamento.</p>
        <x-admin.cartao-app always class="mt-5 shadow-none ring-1 ring-zinc-200"/>
        <ul class="mt-4 divide-y divide-zinc-100 text-sm">
            @forelse ($devices as $d)
                <li class="flex items-center gap-3 py-3">
                    <x-icone name="bell" class="size-4 text-brand-600"/>
                    <span class="min-w-0 flex-1 truncate text-zinc-700">{{ \Illuminate\Support\Str::of($d->device)->match('/(iPhone|iPad|Android|Windows|Mac OS X|Linux)/')->whenEmpty(fn () => 'Navegador') }} · {{ $d->user?->name }}</span>
                    <span class="shrink-0 text-xs text-zinc-400">desde {{ $d->created_at->format('d/m') }}</span>
                </li>
            @empty
                <li class="py-3 text-zinc-500">Nenhum aparelho ativado ainda.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.admin>
