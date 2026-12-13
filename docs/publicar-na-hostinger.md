# Publicar na Hostinger

Guia para colocar o site no ar na hospedagem compartilhada da Hostinger (plano **Premium** ou superior), sem usar terminal.

## Como funciona

```
você faz push na main
   → GitHub Actions: roda os testes, compila CSS/JS e instala as dependências
   → publica tudo pronto no branch "hostinger"
   → a Hostinger puxa esse branch para a pasta public_html (implantação automática)
   → em até 1 minuto, o agendador do site conclui sozinho: banco, migrations, senha do admin e caches
```

A Hostinger não roda `npm` nem precisa rodar `composer`: o branch `hostinger` já chega com tudo compilado.

## Antes de começar

- O cliente contrata o plano e o domínio na conta dele e libera o seu acesso (veja o guia de gerenciamento de clientes).
- O primeiro push na `main` precisa ter terminado no GitHub (aba **Actions**, "Publicar na Hostinger" com ✓), para o branch `hostinger` existir.

## 1. PHP

hPanel → **Sites** → Gerenciar → **Avançado → Configuração do PHP**:

- Versão: **8.3** (ou mais nova).
- Extensões ligadas: `gd`, `gmp`, `intl`, `fileinfo`, `mbstring`, `openssl`, `curl`, `pdo_sqlite`, `sqlite3`. A maioria já vem ligada.

## 2. HTTPS

hPanel → **Segurança → SSL** → instale o certificado gratuito do domínio. As notificações no celular só funcionam com HTTPS.

## 3. Esvaziar a pasta do site

hPanel → **Arquivos → Gerenciador de Arquivos** → `public_html` → apague o que houver lá (normalmente um `default.php`). A implantação pelo Git exige a pasta vazia.

## 4. Ligar o Git

hPanel → **Avançado → Git**:

| Campo | Valor |
|---|---|
| Repositório | `https://github.com/samuelhenriique/php_sistema_agendamento.git` |
| Branch | `hostinger` |
| Diretório | deixe vazio (usa `public_html`) |

Clique em **Criar** e depois em **Implantar**.

Para atualizar sozinho a cada push: na mesma tela, em **Implantação automática**, copie a URL do webhook. No GitHub, abra o repositório → **Settings → Webhooks → Add webhook**, cole a URL em *Payload URL* e salve (evento: *Just the push event*).

## 5. Criar o `.env`

No Gerenciador de Arquivos, dentro de `public_html`, crie um arquivo chamado `.env` e cole o conteúdo de [`.env.hostinger.example`](../.env.hostinger.example), trocando:

- `APP_URL`: o endereço do site, com `https://`.
- `ADMIN_EMAIL` e `ADMIN_PASSWORD`: o login do dono no painel.
- `MAIL_*`: uma caixa de e-mail criada em hPanel → **E-mails** (para os avisos e lembretes).

Deixe `APP_KEY` vazio: ela é criada sozinha.

## 6. Agendador (cron)

hPanel → **Avançado → Cron Jobs** → **Personalizado**, a cada minuto (`* * * * *`):

```
/usr/bin/php /home/SEU_USUARIO/domains/SEU_DOMINIO/public_html/artisan schedule:run
```

O caminho certo aparece no topo do Gerenciador de Arquivos. O agendador:

- conclui cada publicação (`sistema:atualizar`): cria a chave e o banco na primeira vez, roda as migrations, aplica a senha do admin e refaz os caches;
- envia os lembretes do dia anterior (10h) e o resumo da agenda (19h).

## 7. Conferir

Espere 1 ou 2 minutos e abra o site. O painel fica em `/admin`, com o e-mail e a senha do `.env`.

Depois, no painel:

1. **Configurações**: WhatsApp, endereço, Pix e horários.
2. **Serviços**: preços e durações.
3. No celular do dono: instalar o painel na tela inicial e tocar em **Ativar avisos**.

## Atualizações

Basta fazer push na `main`. Em cerca de 3 minutos o GitHub publica o branch `hostinger`, a Hostinger puxa, e em até 1 minuto o agendador conclui.

Mudou o `.env`? O agendador percebe e refaz os caches no minuto seguinte.

## Backup

O banco é um arquivo só: `public_html/database/database.sqlite`. O próprio site cuida das cópias, desde que o cron (passo 6) esteja ligado:

- **Toda madrugada, às 03:00**, guarda uma cópia compactada (ficam as últimas 14);
- **Antes de cada atualização do site**, guarda outra (ficam as últimas 5);
- As cópias ficam em `public_html/storage/app/backups`, fora do alcance da internet.

No painel, em **Configurações → Backup do banco**, o dono vê as cópias e baixa qualquer uma, ou gera uma na hora com **Baixar backup agora**. Uma vez por semana, baixe uma e guarde fora da hospedagem (computador ou Google Drive): se a conta da Hostinger tiver problema, as cópias de lá vão junto.

As fotos ficam em `public_html/storage/app/public`. A Hostinger também guarda backups da conta (hPanel → **Arquivos → Backups**).

### Voltar um backup

1. Descompacte o arquivo baixado (`.sqlite.gz`): no Windows, com o 7-Zip; no Mac, dois cliques.
2. No hPanel → **Gerenciador de Arquivos**, entre em `public_html/database` e renomeie o `database.sqlite` atual para `database-antigo.sqlite` (fica guardado, por garantia).
3. Envie o arquivo descompactado para essa pasta e renomeie para `database.sqlite`.
4. Abra o site e confira os agendamentos. Deu certo? Pode apagar o `database-antigo.sqlite`.

## Problemas comuns

| Sintoma | O que fazer |
|---|---|
| Erro 500 logo depois de publicar | Espere 1 minuto (o agendador ainda não concluiu). Se continuar, veja `storage/logs/`. |
| Nada muda depois do push | Veja se o GitHub Actions terminou com ✓ e se o webhook está cadastrado. No hPanel → Git, clique em **Implantar**. |
| Site sem estilo | Confira `APP_URL` no `.env` (com `https://`). |
| Fotos da galeria não aparecem | Confira se existe `public_html/public/storage`. Se não existir, rode **Implantar** de novo ou peça ao suporte para habilitar links simbólicos. |
| Não chegam e-mails | Confira `MAIL_*` no `.env` e a caixa em hPanel → E-mails. |
