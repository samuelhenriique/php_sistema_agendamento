<x-layouts.site title="Política de privacidade">
    @php
        $nome = config('negocio.name');
        $whats = 'https://wa.me/'.config('negocio.whatsapp').'?text='.rawurlencode('Olá! Vim pelo site e tenho uma dúvida sobre os meus dados.');
        $telefone = preg_replace('/^55(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', config('negocio.whatsapp'));
        $atualizada = '13 de dezembro de 2026';
    @endphp

    <section class="relative isolate overflow-hidden bg-ink-950 pt-28 pb-14 text-white sm:pt-36 sm:pb-20">
        <div class="pointer-events-none absolute -top-40 left-1/2 -z-10 size-[44rem] -translate-x-1/2 rounded-full bg-brand-500/15 blur-3xl"></div>
        <div class="mx-auto max-w-3xl px-5">
            <p class="eyebrow">LGPD</p>
            <h1 class="mt-3 font-display text-3xl font-semibold sm:text-4xl">Política de privacidade</h1>
            <p class="mt-3 text-pretty text-zinc-400">Como a {{ $nome }} usa e protege os dados que você informa ao agendar. Atualizada em {{ $atualizada }}.</p>
        </div>
    </section>

    <article class="privacidade mx-auto max-w-3xl px-5 py-12 sm:py-16">
        <div class="rounded-2xl bg-brand-50 p-5 text-sm text-brand-950 ring-1 ring-brand-100">
            <p class="font-semibold">Resumo</p>
            <p class="mt-1">Pedimos só o necessário para atender o seu carro. Não vendemos nem repassamos seus dados para propaganda, não usamos cookies de rastreamento e você pode pedir para ver, corrigir ou apagar seus dados quando quiser, pelo WhatsApp.</p>
        </div>

        <h2>1. Quem cuida dos seus dados</h2>
        <p>A {{ $nome }}@if (config('negocio.city')), de {{ config('negocio.city') }},@endif é a responsável pelos dados coletados neste site. Para qualquer assunto sobre seus dados, fale com a gente pelo WhatsApp <a href="{{ $whats }}" target="_blank" rel="noopener">{{ $telefone }}</a>.</p>

        <h2>2. Quais dados coletamos</h2>
        <p>Quando você agenda pelo site, pedimos:</p>
        <ul>
            <li><strong>Nome e WhatsApp</strong>, para confirmar o horário e falar com você;</li>
            <li><strong>E-mail</strong> (opcional), para enviar a confirmação e o lembrete;</li>
            <li><strong>Modelo e placa do carro</strong> (a placa é opcional), para identificar o veículo;</li>
            <li><strong>Endereço</strong>, só se você escolher o leva e traz;</li>
            <li><strong>Serviços, data, horário, forma de pagamento e observações</strong> que você escrever.</li>
        </ul>
        <p>Não pedimos CPF, documentos nem dados de cartão. O pagamento é feito na hora, na entrega do carro.</p>

        <h2>3. Para que usamos</h2>
        <ul>
            <li>Reservar o horário e organizar o atendimento;</li>
            <li>Confirmar, lembrar, remarcar ou avisar que o carro está pronto, pelo WhatsApp ou por e-mail;</li>
            <li>Buscar e entregar o carro, quando você pede o leva e traz;</li>
            <li>Manter o histórico dos seus atendimentos, para atender melhor da próxima vez;</li>
            <li>De vez em quando, convidar você a voltar ou pedir uma avaliação no Google. Se não quiser receber, é só responder pedindo para parar.</li>
        </ul>
        <p>Usamos esses dados porque são necessários para prestar o serviço que você pediu e, nos convites e avaliações, pelo nosso interesse legítimo em manter contato com clientes, sempre podendo recusar.</p>

        <h2>4. Com quem compartilhamos</h2>
        <p>Não vendemos nem emprestamos seus dados. Eles ficam guardados na empresa de hospedagem do site e passam pelo serviço de e-mail usado para enviar as mensagens, só para o site funcionar. Também podemos informá-los quando a lei ou uma autoridade exigir.</p>
        <p>Os botões de WhatsApp, Instagram, Google, Google Maps e Waze levam para esses serviços, que têm as suas próprias políticas de privacidade. O mapa da seção "Onde estamos" é exibido pelo Google Maps.</p>

        <h2>5. Cookies e dados no aparelho</h2>
        <p>Usamos só cookies necessários para o site funcionar:</p>
        <ul>
            <li><strong>Sessão e segurança</strong>: mantêm o formulário funcionando e protegem contra envios falsos;</li>
            <li><strong>Seu próximo horário</strong>: depois de agendar, este aparelho lembra o seu horário para você ver ou cancelar sem procurar o link. Ele some quando o horário passa ou é cancelado.</li>
        </ul>
        <p>Não usamos cookies de propaganda nem ferramentas que acompanham você por outros sites.</p>

        <h2>6. Fotos do atendimento</h2>
        <p>Podemos fotografar o carro antes e depois do serviço, para registro. Só publicamos na galeria do site fotos em que não dá para identificar você. Se preferir que as fotos do seu carro não sejam publicadas, é só avisar.</p>

        <h2>7. Por quanto tempo guardamos</h2>
        <p>Guardamos seus dados enquanto você for nosso cliente, para manter o histórico dos atendimentos, ou pelo tempo que a lei exigir. Se pedir a exclusão, apagamos o que não precisamos manter por obrigação legal.</p>

        <h2>8. Como protegemos</h2>
        <p>O site usa conexão segura (HTTPS), e só a nossa equipe acessa os agendamentos, por um painel protegido por senha. Cada pessoa da equipe vê apenas o necessário para o seu trabalho.</p>

        <h2>9. Seus direitos</h2>
        <p>Pela Lei Geral de Proteção de Dados (Lei 13.709/2018), você pode a qualquer momento:</p>
        <ul>
            <li>Saber se temos dados seus e receber uma cópia;</li>
            <li>Corrigir dados errados ou desatualizados;</li>
            <li>Pedir que apaguemos seus dados ou deixemos de usá-los para convites;</li>
            <li>Saber com quem os compartilhamos.</li>
        </ul>
        <p>É só pedir pelo <a href="{{ $whats }}" target="_blank" rel="noopener">WhatsApp</a>. Respondemos o quanto antes, em até 15 dias. Se não ficar satisfeito, você também pode procurar a Autoridade Nacional de Proteção de Dados (ANPD).</p>

        <h2>10. Mudanças nesta política</h2>
        <p>Se mudarmos a forma como usamos seus dados, atualizamos esta página e a data no topo.</p>

        <div class="mt-12 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('home') }}#agendar" class="btn-primary">Agendar horário</a>
            <a href="{{ $whats }}" target="_blank" rel="noopener" class="btn-ghost"><x-marca name="whatsapp" class="size-4 text-[#25D366]"/> Falar no WhatsApp</a>
        </div>
    </article>
</x-layouts.site>
