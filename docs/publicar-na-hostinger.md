# Publicar na Hostinger

Guia para colocar o site no ar na hospedagem compartilhada da Hostinger (plano **Premium** ou superior), sem usar terminal.

## Como funciona

```
você faz push na main
   → GitHub Actions: roda os testes, compila CSS/JS e instala as dependências
   → publica tudo pronto no branch "hostinger"
   → o cron da Hostinger, a cada minuto, puxa esse branch para a pasta do site
   → e conclui sozinho: banco, migrations, senha do admin e caches
```

A Hostinger não roda `npm` nem `composer`: o branch `hostinger` já chega com tudo compilado. O repositório é público, então o servidor baixa direto do GitHub, sem chave nem app conectado.

## Antes de começar

- O cliente contrata o plano (**Premium** ou superior) e o domínio na conta dele e te convida em **Perfil → Compartilhamento de conta** como **Colaborador**. Você faz o resto pela sua conta.
- Ao criar o site, escolha **"Faça upload do seu PHP ou HTML"** → **"Começar do zero"** → servidor no **Brasil**.
- O branch `hostinger` precisa existir: no GitHub, aba **Actions**, "Publicar na Hostinger" com ✓.

> O **GIT** do hPanel não serve aqui: ele fica bloqueado para colaboradores e só conecta pelo app do GitHub. Por isso a instalação é pelo SSH.

## 1. PHP

hPanel → site → **Avançado → Configuração do PHP**:

- Versão: **8.3** (ou mais nova).
- Extensões ligadas: `gd`, `gmp`, `intl`, `fileinfo`, `mbstring`, `pdo_sqlite`. As outras que o site usa já vêm ligadas.

## 2. SSH

hPanel → **Avançado → Acesso SSH**: ative, clique em **Alterar** na senha e anote o comando de login (`ssh -p PORTA USUARIO@IP`). No PowerShell do seu computador, rode esse comando e digite a senha (ela não aparece na tela).

Antes de baixar o site, apague o `default.php` de `public_html` (Gerenciador de Arquivos): a pasta precisa estar vazia.

## 3. Baixar o site

No terminal, já conectado (troque `SEU_DOMINIO`):

```
cd ~/domains/SEU_DOMINIO/public_html && git clone -b hostinger --single-branch https://github.com/samuelhenriique/php_sistema_agendamento.git . && ls
```

O ponto no fim do `git clone` baixa direto na pasta, sem criar subpasta.

## 4. Criar o `.env`

```
cp .env.hostinger.example .env && chmod 600 .env && sed -i 's|^APP_URL=.*|APP_URL=https://SEU_DOMINIO|; s|^MAIL_MAILER=smtp|MAIL_MAILER=log|' .env
```

Login do painel (troque o e-mail; a senha é pedida sem aparecer na tela, digite e só depois aperte Enter):

```
sed -i 's|^ADMIN_EMAIL=.*|ADMIN_EMAIL=EMAIL_DO_DONO|' .env && read -s -p "Senha do painel: " S && echo && export S && php -r '$t=file_get_contents(".env"); $v="\"".addcslashes(getenv("S"),"\\\"\$")."\""; $t=preg_replace_callback("/^ADMIN_PASSWORD=.*$/m", fn()=>"ADMIN_PASSWORD=".$v, $t); file_put_contents(".env",$t); echo "Senha gravada\n";'; unset S; grep -c '^ADMIN_PASSWORD=""' .env
```

Tem que aparecer `0` no fim (`1` = senha vazia, rode de novo). `APP_KEY` fica vazio: é criada sozinha. Para o e-mail, veja o passo 7.

## 5. Primeira instalação

```
ln -s ../storage/app/public public/storage
php artisan sistema:atualizar --forcar
history -c
```

- O `ln -s` cria o atalho das fotos da galeria: a Hostinger não deixa o PHP criá-lo sozinho.
- O `sistema:atualizar` cria a chave e o banco, roda as migrations, cria o admin e monta os caches. Tem que terminar com **"Pronto."**.
- O `history -c` apaga do histórico os comandos digitados.

## 6. Agendador (cron)

hPanel → **Avançado → Cron Jobs** → **Personalizado**, com os 5 campos em **(\*)** (a lista mostra `* * * * *`). Troque `SEU_USUARIO` e `SEU_DOMINIO`:

```
cd /home/SEU_USUARIO/domains/SEU_DOMINIO/public_html && /usr/bin/git fetch -q origin hostinger && /usr/bin/git reset -q --hard FETCH_HEAD; /usr/bin/php /home/SEU_USUARIO/domains/SEU_DOMINIO/public_html/artisan schedule:run
```

A cada minuto ele:

- puxa a versão nova do branch `hostinger` (o `.env`, o banco, os backups e as fotos ficam fora do Git e não são tocados);
- conclui a publicação (`sistema:atualizar`) quando a versão ou o `.env` mudam;
- faz o backup das 03:00 e envia os lembretes do dia anterior (10h) e o resumo da agenda (19h).

## 7. HTTPS e e-mail

- **SSL:** quando o domínio terminar de registrar (algumas horas), hPanel → **Segurança → SSL** → instale o certificado gratuito. Sem HTTPS o login do painel não funciona (o cookie de login é só HTTPS) e os avisos no celular não ligam.
- **E-mail:** crie uma caixa em hPanel → **E-mails** (ex.: `contato@SEU_DOMINIO`) e, no `.env`, volte `MAIL_MAILER=smtp` e preencha `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS`. O cron aplica a mudança no minuto seguinte.

## 8. Conferir

Abra o site. O painel fica em `/admin`, com o e-mail e a senha do `.env`.

Depois, no painel:

1. **Configurações**: WhatsApp, endereço, Pix e horários.
2. **Serviços**: preços e durações.
3. No celular do dono: instalar o painel na tela inicial e tocar em **Ativar avisos**.

## Atualizações

Basta fazer push na `main`. Em cerca de 3 minutos o GitHub publica o branch `hostinger`, e no minuto seguinte o cron puxa e conclui.

Mudou o `.env`? O cron percebe e refaz os caches no minuto seguinte.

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
| Nada muda depois do push | Veja se o GitHub Actions terminou com ✓ e, em hPanel → Cron Jobs → **Ver resultado**, se o cron mostra erro. |
| Site sem estilo | Confira `APP_URL` no `.env` (com `https://`). |
| Fotos da galeria não aparecem | Confira se existe `public_html/public/storage`. Se não existir, rode pelo SSH: `ln -s ../storage/app/public public/storage`. |
| Não chegam e-mails | Confira `MAIL_*` no `.env` e a caixa em hPanel → E-mails. |
