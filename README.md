# FR Lavação & Estética

Site e sistema de agendamento online da [FR Lavação & Estética](https://www.instagram.com/fr__estetica/), lavação e estética automotiva. Feito em Laravel 13, com Tailwind CSS 4 e Alpine.js, pensado primeiro para o celular.

**No ar: [frestetica.com.br](https://frestetica.com.br)**

> A versão anterior (PHP puro) está na branch `v1-fr_lavacao`.

## Funcionalidades

### Site do cliente

- Serviços com preço por porte do carro (pequeno, médio e camionete) e tempo estimado, organizados como na tabela da loja. Quem escolhe moto vê só os serviços de moto.
- Agendamento em 3 passos: veículo (porte do carro ou moto) e serviços, data e horário, dados do cliente.
- Escolha da data pela semana atual ou por um calendário do mês. Dias passados, fechados, feriados e datas além do limite ficam bloqueados.
- Horários livres calculados a partir do horário de funcionamento, da duração dos serviços, dos agendamentos existentes, dos bloqueios e da antecedência mínima.
- Proteção contra dois agendamentos no mesmo horário (nova checagem dentro de uma transação, com trava).
- Pagamento na entrega: Pix, cartão (maquininha) ou dinheiro.
- Página de confirmação com código, mensagem pronta para o WhatsApp, Pix copia e cola com QR Code (já com o valor) e cancelamento com antecedência.
- Leva e traz por bairro, com taxa somada ao total e tempo extra reservado na agenda.
- Galeria de antes e depois com comparador de arrastar.
- Avaliações reais do Google (Places API) e depoimentos cadastrados no painel.
- Carrossel com os serviços mais procurados.

### Painel (`/admin`)

- Login com limite de tentativas.
- Visão geral: agenda do dia, próximos dias, pendentes, faturamento e previsão do mês.
- Agenda visual do dia e da semana: os carros em blocos coloridos pelo status, horários fechados, bloqueios e a linha de "agora".
- Agendamentos: filtros, busca por nome, telefone, placa ou nº do agendamento, e mudança de status (pendente, confirmado, em andamento, concluído, cancelado, não compareceu). Botões rápidos em cada linha: Confirmar → Chegou → Pronto, e WhatsApp do cliente.
- Carro pronto: ao concluir, o painel oferece avisar o cliente pelo WhatsApp com a mensagem pronta (total, forma de pagamento e até que horas buscar).
- Painel instalável no celular (app na tela inicial) com notificação de novo agendamento, confirmação e cancelamento (Web Push, sem serviço pago).
- Fotos de antes e depois em cada atendimento, tiradas pelo celular, com publicação na galeria do site em um toque.
- Anotações internas no cliente (ex.: "prefere sem pretinho no pneu"), que aparecem sempre que ele agenda.
- Despesas e lucro do mês, por categoria.
- Planilhas (CSV para Excel e Google Planilhas): agendamentos, clientes e despesas por período.
- Configurações pelo painel: WhatsApp, endereço, Pix, horário de funcionamento e regras da agenda, sem editar arquivos.
- Backup do banco: cópia automática toda madrugada (últimas 14) e antes de cada atualização, com botão para baixar no painel (só o dono).
- Usuários: o dono cria logins para a equipe. Funcionário vê agenda, agendamentos, clientes e bloqueios, sem números, preços nem configurações. Cada um troca a própria senha em "Minha conta".
- Novo agendamento pelo painel, para clientes do WhatsApp ou que chegam na hora: busca o cliente pelo telefone, mostra os horários livres e permite encaixe.
- Remarcação e ajuste do valor final (desconto ou extra).
- Bloqueios da agenda: folga de um dia ou de um período, pausas fixas (como almoço) e feriados nacionais fechados automaticamente, com opção de liberar.
- Serviços com preço único ou por porte. Porte em branco fica como "sob consulta".
- Clientes com histórico, veículos e total gasto.
- Galeria (fotos enviadas pelo celular, redimensionadas e sem dados de localização), depoimentos e bairros do leva e traz.
- Botão para pedir avaliação no Google pelo WhatsApp após o serviço concluído.
- E-mails para o dono a cada agendamento novo ou cancelado pelo site, e resumo da agenda do dia seguinte toda noite.

## Estrutura

```
app/
  Console/Commands/     agenda:resumo, lembretes:enviar, google:place, sistema:atualizar
  Enums/                status do agendamento
  Http/Controllers/     site (Inicio, Agendar, Disponibilidade) e Admin/
  Http/Requests/        validações
  Mail/                 aviso de agendamento, lembrete e agenda do dia
  Models/               Servico, Cliente, Veiculo, Agendamento, BloqueioAgenda,
                        ZonaEntrega, ItemGaleria, Avaliacao, Despesa, Usuario
  Rules/                TelefoneBrasileiro (DDD, celular com 9, números falsos)
  Services/
    Disponibilidade.php horários livres, feriados e bloqueios
    Agendador.php       criação, remarcação e cancelamento
    AvaliacoesGoogle.php avaliações do Google com cache
  Support/              Dinheiro, Pix (BR Code), Feriados, EnvioImagem, AvisoDono
config/negocio.php      dados da loja, pagamento, portes e regras da agenda
resources/views/        Blade (site, painel e e-mails)
resources/js/           agendamento, carrossel e formulários do painel
tests/                  testes de feature e unitários
```

Valores são guardados em centavos. O preço e a duração de cada serviço ficam gravados no agendamento, então mudar a tabela não altera o histórico.

## Como rodar

Requisitos: PHP 8.3+, Composer, Node 20+ e MySQL (ou SQLite).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configure o banco no `.env`. Exemplo com MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fr_estetica
DB_USERNAME=root
DB_PASSWORD=
```

Depois:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

O site fica em http://localhost:8000 e o painel em http://localhost:8000/admin.

O seeder cria os serviços da tabela de preços e o usuário do painel com `ADMIN_EMAIL` e `ADMIN_PASSWORD`. Se a senha estiver vazia, uma senha aleatória é gerada e mostrada uma única vez no terminal.

## Configuração

Os dados da loja ficam em `config/negocio.php` e no `.env`.

| Item | Variável ou chave |
| --- | --- |
| WhatsApp, Instagram, endereço | `BUSINESS_WHATSAPP`, `BUSINESS_INSTAGRAM`, `BUSINESS_ADDRESS`, `BUSINESS_CITY` |
| Carros atendidos ao mesmo tempo | `BUSINESS_CAPACITY` |
| Horário de funcionamento | `hours` |
| Portes do carro | `vehicle_sizes` |
| Formas de pagamento | `payment_methods`, `payment_note` |
| Pix copia e cola | `BUSINESS_PIX_KEY`, `BUSINESS_PIX_NAME`, `BUSINESS_PIX_CITY` |
| Perfil e avaliações do Google | `BUSINESS_GOOGLE_URL`, `BUSINESS_GOOGLE_PLACE_ID`, `GOOGLE_PLACES_API_KEY` |
| E-mail que recebe os avisos | `BUSINESS_NOTIFY_EMAIL` (padrão: `ADMIN_EMAIL`) |
| Horário do resumo diário | `BUSINESS_DAILY_AGENDA_AT` |
| Horário do lembrete aos clientes | `BUSINESS_REMINDERS_AT` (padrão: 10:00) |
| Regras da agenda | `slot_interval`, `min_notice`, `max_days_ahead`, `cancel_notice`, `pickup_buffer` |

Preços, serviços, bloqueios, galeria, depoimentos e bairros são editados pelo painel.

### E-mails

Em desenvolvimento, `MAIL_MAILER=log` só grava os e-mails em `storage/logs/laravel.log`. Em produção, configure um SMTP, por exemplo com uma senha de app do Gmail:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=sua-conta@gmail.com
MAIL_PASSWORD=senha-de-app
MAIL_FROM_ADDRESS=sua-conta@gmail.com
```

O resumo diário e o lembrete aos clientes usam o agendador do Laravel. No servidor, adicione ao cron:

```
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

Para enviar na hora: `php artisan agenda:resumo` (amanhã) ou `php artisan agenda:resumo --today`.

### Notificações no celular

No painel, em Visão geral ou em Configurações, toque em **Ativar avisos** (no iPhone, antes instale o painel: Compartilhar → Adicionar à Tela de Início). As chaves de envio são geradas sozinhas e ficam no banco. Precisa de HTTPS, então funciona no site publicado e em `localhost`. No Windows, o PHP só consegue criptografar as notificações se a variável `OPENSSL_CONF` apontar para o `openssl.cnf` da pasta do PHP (`extras/ssl/openssl.cnf`); na hospedagem (Linux) não precisa de nada.

### Lembrete do dia anterior

Todo dia, às 10h, os clientes com horário no dia seguinte que informaram e-mail recebem um lembrete com o link para **confirmar presença** ou cancelar (`php artisan lembretes:enviar` envia na hora). Quem não informou e-mail aparece no painel, em "Lembretes de amanhã", com o botão **Lembrar no WhatsApp**, que abre a conversa com a mensagem pronta. Quando o cliente confirma, o dono recebe um aviso e o agendamento aparece como "Confirmou presença".

### Avaliações do Google

1. No [Google Cloud Console](https://console.cloud.google.com/), crie um projeto, vincule o faturamento, ative a Places API (New) e crie uma chave restrita a essa API.
2. Coloque a chave em `GOOGLE_PLACES_API_KEY`.
3. Descubra o Place ID da loja com `php artisan google:place "FR Estética Automotiva"` e coloque em `BUSINESS_GOOGLE_PLACE_ID`.

O site consulta o Google no máximo a cada 12 horas e mostra até 5 avaliações. Se a API falhar, usa o último resultado salvo.

## Publicação (Hostinger)

O site roda na hospedagem compartilhada da Hostinger. O SSH só é usado na instalação; depois, tudo é automático:

1. A cada push na `main`, o GitHub Actions (`.github/workflows/hostinger.yml`) roda os testes, compila o CSS/JS, instala as dependências de produção e publica tudo pronto no branch `hostinger`.
2. O cron da Hostinger, a cada minuto, puxa esse branch para `public_html` (`git fetch` + `git reset --hard FETCH_HEAD`). O `.htaccess` da raiz manda tudo para a pasta `public/`.
3. Em seguida, o agendador do Laravel roda `sistema:atualizar`, que cria a chave e o banco SQLite na primeira vez, roda as migrations, aplica `ADMIN_EMAIL`/`ADMIN_PASSWORD` e refaz os caches.

O passo a passo completo, com o `.env` de produção (`.env.hostinger.example`), está em [docs/publicar-na-hostinger.md](docs/publicar-na-hostinger.md).
## Testes

```bash
php artisan test
```
