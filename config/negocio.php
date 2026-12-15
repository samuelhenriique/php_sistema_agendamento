<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dados públicos do negócio
    |--------------------------------------------------------------------------
    */

    'name' => env('APP_NAME', 'FR Lavação & Estética'),
    // Nome curto (nome do arquivo do orçamento, por exemplo).
    'short_name' => 'FR Estética',

    // Acesso do dono ao painel (aplicado por admin:sincronizar e na primeira instalação).
    'admin_email' => env('ADMIN_EMAIL', 'admin@frestetica.local'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'tagline' => 'Cuidado em cada detalhe do seu carro',
    'whatsapp' => env('BUSINESS_WHATSAPP', '5548998335184'),
    // Mensagem que já vem escrita quando o cliente toca no WhatsApp pelo site.
    'whatsapp_greeting' => 'Olá! Vim pelo site e gostaria de mais informações.',
    'instagram' => env('BUSINESS_INSTAGRAM', 'fr__estetica'),
    // Endereço da loja (aparece em "Onde estamos", no rodapé e no orçamento). Dá para mudar no painel.
    'address' => env('BUSINESS_ADDRESS') ?: 'R. Antônio Rossi, 99 - Vila Zuleima',
    'city' => env('BUSINESS_CITY') ?: 'Criciúma - SC',
    'postal_code' => env('BUSINESS_POSTAL_CODE') ?: '88817-140',

    /*
    |--------------------------------------------------------------------------
    | Pagamento
    |--------------------------------------------------------------------------
    |
    | Formas aceitas. O pagamento é feito na hora, na entrega do carro; o
    | cliente só informa no agendamento como prefere pagar.
    |
    */

    'payment_methods' => [
        'pix' => ['label' => 'Pix', 'icon' => 'pix', 'hint' => 'Na hora, pela chave ou QR Code'],
        'card' => ['label' => 'Cartão', 'icon' => 'card', 'hint' => 'Crédito ou débito na maquininha'],
        'cash' => ['label' => 'Dinheiro', 'icon' => 'cash', 'hint' => 'Em cédulas, na entrega do carro'],
    ],

    // Porte do carro: muda o preço dos serviços com tabela por porte.
    'vehicle_sizes' => [
        'small' => ['label' => 'Carro pequeno', 'short' => 'Pequeno', 'hint' => 'Hatch e sedã compacto'],
        'medium' => ['label' => 'Carro médio', 'short' => 'Médio', 'hint' => 'Sedã médio e SUV compacto'],
        'large' => ['label' => 'Camionete', 'short' => 'Camionete', 'hint' => 'Picape e SUV grande'],
        // Moto: só vê os serviços da categoria "motos" (e carro não vê os de moto).
        'moto' => ['label' => 'Moto', 'short' => 'Moto', 'hint' => 'Qualquer moto'],
    ],

    // Resumo curto usado em títulos e selos.
    'payment_summary' => 'Pix, cartão ou dinheiro',

    'payment_note' => 'Pagamento na hora, na entrega do carro.',

    // Pix "copia e cola" + QR Code na confirmação. Sem chave, o bloco não aparece.
    'pix' => [
        'key' => env('BUSINESS_PIX_KEY'),
        'name' => env('BUSINESS_PIX_NAME', 'FR ESTETICA'),
        'city' => env('BUSINESS_PIX_CITY', env('BUSINESS_CITY')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Avaliações e leva e traz
    |--------------------------------------------------------------------------
    */

    // Link do perfil no Google (Maps) e, se tiver, o link direto "escrever avaliação".
    'google_place_id' => env('BUSINESS_GOOGLE_PLACE_ID'),
    'google_url' => env('BUSINESS_GOOGLE_URL') ?: 'https://maps.app.goo.gl/j7KDZ6GHHHiuAsPb8',
    // Vazio: com o Place ID, abre direto a janela de avaliação; sem ele, o perfil.
    'google_review_url' => env('BUSINESS_GOOGLE_REVIEW_URL'),

    // E-mail que recebe os avisos de agendamento e o resumo diário (vazio = não envia).
    'notify_email' => env('BUSINESS_NOTIFY_EMAIL') ?: env('ADMIN_EMAIL'),
    'daily_agenda_at' => env('BUSINESS_DAILY_AGENDA_AT', '19:00'),

    // Lembrete aos clientes com horário no dia seguinte (por e-mail, para quem informou).
    'reminders_at' => env('BUSINESS_REMINDERS_AT', '10:00'),

    // Painel > Números: cliente "sumido" depois de quantos dias sem vir.
    'lapsed_after_days' => 60,

    // Minutos extras reservados na agenda quando o cliente pede leva e traz.
    'pickup_buffer' => 30,

    /*
    |--------------------------------------------------------------------------
    | Agenda
    |--------------------------------------------------------------------------
    |
    | hours: horário de funcionamento por dia da semana (0 = domingo, 6 = sábado).
    | null significa fechado. Um serviço só pode começar se terminar até o
    | horário de fechamento.
    | last_start: último horário em que o site aceita começar um serviço (o carro
    | chega até essa hora). null = sem limite além do fechamento.
    |
    | capacity: quantos carros podem ser atendidos ao mesmo tempo.
    | slot_interval: de quantos em quantos minutos os horários são oferecidos.
    | min_notice: antecedência mínima (minutos) para agendar.
    | max_days_ahead: até quantos dias à frente o cliente pode agendar.
    | cancel_notice: até quantos minutos antes o cliente pode cancelar sozinho.
    |
    */

    'hours' => [
        0 => null,
        1 => ['08:30', '17:00'],
        2 => ['08:30', '17:00'],
        3 => ['08:30', '17:00'],
        4 => ['08:30', '17:00'],
        5 => ['08:30', '17:00'],
        6 => ['08:30', '17:00'],
    ],

    'last_start' => '15:30',

    'capacity' => (int) env('BUSINESS_CAPACITY', 1),

    // Feriados municipais (mês-dia => nome), fechados automaticamente como os nacionais.
    // Criciúma (SC): aniversário da cidade e Santa Bárbara, padroeira dos mineiros.
    'local_holidays' => [
        '01-06' => 'Aniversário de Criciúma',
        '12-04' => 'Dia de Santa Bárbara',
    ],
    'slot_interval' => 30,
    'min_notice' => 60,
    'max_days_ahead' => 45,

    // Orçamento: quantos dias vale, por padrão (dá para mudar em cada um).
    'quote_valid_days' => 7,
    'cancel_notice' => 120,

];
