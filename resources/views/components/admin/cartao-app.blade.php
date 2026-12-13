@props(['always' => false])
{{-- Instalar o painel como app e ligar as notificações de novo agendamento (some quando já está tudo certo). --}}
<section x-data="adminApp(@js(['key' => app(\App\Services\EnvioPush::class)->publicKey(), 'subscribe' => route('admin.push.subscribe'), 'unsubscribe' => route('admin.push.unsubscribe'), 'test' => route('admin.push.test'), 'always' => $always]))"
         x-show="ready && (always || ((!subscribed || canInstall) && !dismissed))" x-cloak
         {{ $attributes->merge(['class' => 'card overflow-hidden']) }}>
    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
        <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icone name="phone" class="size-6"/></span>
        <div class="min-w-0 flex-1">
            <p class="font-semibold text-zinc-900" x-text="subscribed ? (always ? 'Avisos ligados neste aparelho' : 'Instale o painel no celular') : 'Receba um aviso a cada novo agendamento'"></p>
            <p class="text-sm text-zinc-500" x-show="!ios || standalone">
                <span x-show="!subscribed">O celular apita quando um cliente agenda, confirma ou cancela, mesmo com o painel fechado.</span>
                <span x-show="subscribed">Ele fica na tela inicial como um aplicativo, abrindo direto na agenda.</span>
            </p>
            {{-- iPhone: aviso só funciona com o painel instalado e aberto pelo ícone (iOS 16.4 ou mais novo). --}}
            <div class="text-sm text-zinc-500" x-show="ios && !standalone">
                <p>No iPhone, os avisos só funcionam com o painel instalado e <strong class="text-zinc-700">aberto pelo ícone</strong>:</p>
                <ol class="mt-1.5 list-decimal space-y-0.5 pl-5">
                    <li>No <strong class="text-zinc-700">Safari</strong>, toque no botão <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="inline size-4 -translate-y-px text-brand-600" aria-hidden="true"><path d="M12 3v12"/><path d="m8 7 4-4 4 4"/><path d="M7 11H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-1"/></svg> <strong class="text-zinc-700">Compartilhar</strong> da barra do navegador (embaixo ou ao lado do endereço).</li>
                    <li>Role o menu e toque em <strong class="text-zinc-700">Adicionar à Tela de Início</strong>.</li>
                    <li>Feche o Safari e abra o <strong class="text-zinc-700">Painel FR</strong> pelo ícone na tela inicial. Lá aparece o botão <strong class="text-zinc-700">Ativar avisos</strong>.</li>
                </ol>
                <p class="mt-1.5 text-xs text-zinc-400">Já instalou? Então abra pelo ícone: por aqui, no Safari, o botão não aparece.</p>
            </div>
            <p class="mt-1 text-sm font-medium text-rose-600" x-show="error" x-text="error"></p>
            <p class="mt-1 text-sm text-zinc-500" x-show="always && !supported">Este navegador não aceita notificações. No celular, use o Chrome (Android) ou instale o painel na tela de início (iPhone).</p>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <button type="button" x-show="always && subscribed" @click="testPush()" class="btn-ghost btn-sm bg-white"><x-icone name="bell" class="size-4"/> Enviar teste</button>
            <button type="button" x-show="always && subscribed" @click="disable()" class="btn-ghost btn-sm text-rose-600">Desligar</button>
            <button type="button" x-show="!always" @click="dismiss()" class="btn-ghost btn-sm">Agora não</button>
            <button type="button" x-show="canInstall" @click="install()" class="btn-ghost btn-sm bg-white"><x-icone name="plus" class="size-4"/> Instalar app</button>
            <button type="button" x-show="!subscribed && supported && (!ios || standalone)" @click="enable()" :disabled="busy" class="btn-dark btn-sm">
                <x-icone name="check" class="size-4"/> <span x-text="busy ? 'Ativando…' : 'Ativar avisos'"></span>
            </button>
        </div>
    </div>
</section>
