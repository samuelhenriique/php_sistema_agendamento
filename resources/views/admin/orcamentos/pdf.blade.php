<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Orçamento nº {{ $quote->numberLabel() }} - {{ config('negocio.name') }}</title>
<style>
    @page { margin: 42px 46px 78px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; line-height: 1.45; color: #27272a; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; }
    .muted { color: #71717a; }
    .label { font-size: 7pt; font-weight: bold; letter-spacing: 1.2px; text-transform: uppercase; color: #71717a; }

    /* Cabeçalho */
    .header td { vertical-align: middle; }
    .logo { width: 62px; height: 62px; border-radius: 10px; }
    .company { font-size: 14pt; font-weight: bold; color: #0a0d11; }
    .company-info { font-size: 8.5pt; color: #52525b; margin-top: 2px; }
    .doc-title { font-size: 20pt; font-weight: bold; letter-spacing: 3px; color: #0a0d11; text-align: right; }
    .doc-meta { width: 190px; margin: 6px 0 0 auto; border: 1px solid #d4d4d8; }
    .doc-meta td { padding: 4px 8px; font-size: 8.5pt; border-bottom: 1px solid #e4e4e7; }
    .doc-meta td.k { color: #71717a; width: 72px; }
    .doc-meta td.v { text-align: right; font-weight: bold; color: #0a0d11; }
    .doc-meta tr:last-child td { border-bottom: 0; }
    .rule { height: 3px; background: #0a0d11; margin: 18px 0 0; }
    .rule-accent { height: 3px; width: 90px; background: #2f74f0; }

    /* Cliente */
    .section-title { margin: 22px 0 8px; font-size: 8pt; font-weight: bold; letter-spacing: 1.5px; text-transform: uppercase; color: #0a0d11; }
    .client { border: 1px solid #d4d4d8; }
    .client td { padding: 8px 12px; width: 25%; border-right: 1px solid #e4e4e7; }
    .client td:last-child { border-right: 0; }
    .client .v { font-size: 10pt; font-weight: bold; color: #0a0d11; margin-top: 2px; }

    /* Itens */
    .items th { background: #0a0d11; color: #fff; font-size: 7.5pt; letter-spacing: 1px; text-transform: uppercase; text-align: left; padding: 7px 10px; }
    .items td { padding: 8px 10px; border-bottom: 1px solid #e4e4e7; }
    .items tr.alt td { background: #f7f7f8; }
    .items .n { width: 36px; text-align: center; color: #71717a; }
    .items .price { width: 110px; text-align: right; white-space: nowrap; }

    /* Totais */
    .totals { width: 250px; margin: 0 0 0 auto; }
    .totals td { padding: 6px 10px; border-bottom: 1px solid #e4e4e7; }
    .totals td.v { text-align: right; white-space: nowrap; }
    .totals .discount td.v { color: #047857; }
    .totals .grand td { background: #0a0d11; color: #fff; font-size: 12pt; font-weight: bold; border-bottom: 0; padding: 9px 10px; }

    /* Condições e observações */
    .terms td { padding: 0; }
    .box { border: 1px solid #d4d4d8; padding: 10px 12px; }
    .box p { margin: 0 0 4px; }
    .box p:last-child { margin-bottom: 0; }
    .notes { border-left: 3px solid #2f74f0; background: #f4f8ff; padding: 10px 12px; }

    /* Assinaturas */
    .signatures { margin-top: 46px; }
    .signatures td { width: 50%; padding: 0 18px; text-align: center; font-size: 8.5pt; color: #52525b; }
    .signatures .line { border-top: 1px solid #a1a1aa; padding-top: 5px; }

    /* Rodapé */
    .footer { position: fixed; bottom: -52px; left: 0; right: 0; border-top: 1px solid #d4d4d8; padding-top: 8px; font-size: 7.5pt; color: #71717a; }
    .footer td.r { text-align: right; }
    .pagenum:before { content: counter(page); }
</style>
</head>
<body>
    @php
        $money = fn (int $c) => \App\Support\Dinheiro::format($c);
        $wa = (string) config('negocio.whatsapp');
        $waLabel = strlen($wa) === 13 ? sprintf('(%s) %s-%s', substr($wa, 2, 2), substr($wa, 4, 5), substr($wa, 9)) : $wa;
        $site = preg_replace('#^https?://#', '', rtrim(config('app.url'), '/'));
        $address = trim(collect([config('negocio.address'), config('negocio.city')])->filter()->join(' - '));
        $payments = collect(config('negocio.payment_methods'))->pluck('label')->map(fn ($l) => mb_strtolower($l));
        $paymentText = $payments->count() > 1 ? $payments->slice(0, -1)->join(', ').' ou '.$payments->last() : $payments->first();
    @endphp

    {{-- Rodapé (todas as páginas) --}}
    <div class="footer">
        <table><tr>
            <td>{{ config('negocio.name') }} · WhatsApp {{ $waLabel }} · {{ $site }}{{ config('negocio.instagram') ? ' · @'.config('negocio.instagram') : '' }}</td>
            <td class="r">Orçamento nº {{ $quote->numberLabel() }} · Página <span class="pagenum"></span></td>
        </tr></table>
    </div>

    {{-- Cabeçalho --}}
    <table class="header"><tr>
        @if ($logo)
            <td style="width: 76px"><img src="{{ $logo }}" class="logo" alt=""></td>
        @endif
        <td>
            <div class="company">{{ config('negocio.name') }}</div>
            <div class="company-info">Lavação e estética automotiva</div>
            <div class="company-info">WhatsApp {{ $waLabel }} · {{ $site }}</div>
            @if ($address)<div class="company-info">{{ $address }}</div>@endif
        </td>
        <td style="width: 210px">
            <div class="doc-title">ORÇAMENTO</div>
            <table class="doc-meta">
                <tr><td class="k">Número</td><td class="v">{{ $quote->numberLabel() }}</td></tr>
                <tr><td class="k">Emissão</td><td class="v">{{ $quote->created_at->format('d/m/Y') }}</td></tr>
                <tr><td class="k">Validade</td><td class="v">{{ $quote->valid_until->format('d/m/Y') }}</td></tr>
            </table>
        </td>
    </tr></table>
    <div class="rule"></div>
    <div class="rule-accent"></div>

    {{-- Cliente --}}
    <div class="section-title">Dados do cliente</div>
    <table class="client"><tr>
        <td><div class="label">Cliente</div><div class="v">{{ $quote->customer_name }}</div></td>
        <td><div class="label">WhatsApp</div><div class="v">{{ $quote->formattedPhone() ?: '—' }}</div></td>
        <td><div class="label">Veículo</div><div class="v">{{ $quote->vehicle_model ?: '—' }}</div></td>
        <td><div class="label">Porte</div><div class="v">{{ $quote->sizeLabel() ?: '—' }}</div></td>
    </tr></table>

    {{-- Itens --}}
    <div class="section-title">Serviços</div>
    <table class="items">
        <thead><tr><th class="n">Item</th><th>Descrição</th><th class="price">Valor</th></tr></thead>
        <tbody>
            @foreach ($quote->items as $i => $item)
                <tr @class(['alt' => $i % 2 === 1])>
                    <td class="n">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</td>
                    <td>{{ $item['description'] }}</td>
                    <td class="price">{{ $money($item['price_cents']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top: 10px">
        <tr><td>Subtotal</td><td class="v">{{ $money($quote->subtotalCents()) }}</td></tr>
        @if ($quote->discount_cents)
            <tr class="discount"><td>Desconto</td><td class="v">- {{ $money($quote->discount_cents) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td class="v">{{ $quote->totalLabel() }}</td></tr>
    </table>

    {{-- Condições --}}
    <div class="section-title">Condições</div>
    <div class="box">
        <p><strong>Validade:</strong> este orçamento vale até {{ $quote->valid_until->format('d/m/Y') }}. Depois dessa data, os valores podem mudar.</p>
        <p><strong>Pagamento:</strong> {{ str_replace('pix', 'Pix', $paymentText) }}, na entrega do veículo.</p>
        <p><strong>Agendamento:</strong> conforme a agenda, pelo WhatsApp {{ $waLabel }} ou pelo site {{ $site }}.</p>
    </div>

    @if ($quote->notes)
        <div class="section-title">Observações</div>
        <div class="notes">{!! nl2br(e($quote->notes)) !!}</div>
    @endif

    {{-- Assinaturas --}}
    <table class="signatures"><tr>
        <td><div class="line">{{ config('negocio.name') }}</div></td>
        <td><div class="line">De acordo: {{ $quote->customer_name }}</div></td>
    </tr></table>
</body>
</html>
