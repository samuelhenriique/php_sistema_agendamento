<?php

namespace App\Console\Commands;

use App\Models\Servico;
use App\Models\Usuario;
use App\Support\CopiaBanco;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Conclui a publicação em hospedagem compartilhada (Hostinger), sem precisar de terminal.
 *
 * O GitHub publica os arquivos com um .deploy-version novo; o agendador roda este comando a cada
 * minuto e, quando a versão (ou o .env) muda: cria a chave e o banco na primeira vez, roda as
 * migrations, aplica a senha do admin e refaz os caches.
 */
class ConcluirPublicacao extends Command
{
    protected $signature = 'sistema:atualizar {--forcar : Roda mesmo sem versão nova}';

    protected $description = 'Conclui a publicação: banco, migrations, senha do admin e caches';

    public function handle(): int
    {
        $versionFile = base_path('.deploy-version');
        $appliedFile = storage_path('app/versao-aplicada');
        $envFile = base_path('.env');

        $version = File::exists($versionFile) ? trim(File::get($versionFile)) : null;
        $applied = File::exists($appliedFile) ? trim(File::get($appliedFile)) : null;
        $envChanged = File::exists($envFile) && File::exists($appliedFile) && File::lastModified($envFile) > File::lastModified($appliedFile);

        if (! $this->option('forcar') && (! $version || ($version === $applied && ! $envChanged))) {
            return self::SUCCESS; // nada novo
        }

        $this->info('Atualizando para a versão '.($version ?: 'local').'...');

        try {
            // Primeira instalação: chave do app gravada no .env.
            if (! config('app.key') && File::exists($envFile)) {
                $this->call('key:generate', ['--force' => true]);

                // O processo já carregou o .env com a chave vazia: atualiza a chave em memória,
                // senão o config:cache abaixo guardaria a chave vazia.
                if (preg_match('/^APP_KEY=(\S+)/m', File::get($envFile), $m)) {
                    putenv("APP_KEY={$m[1]}");
                    $_ENV['APP_KEY'] = $_SERVER['APP_KEY'] = $m[1];
                    config(['app.key' => $m[1]]);
                }
            }

            // Banco SQLite: o arquivo precisa existir antes das migrations.
            if (config('database.default') === 'sqlite') {
                $db = config('database.connections.sqlite.database');
                if ($db && $db !== ':memory:' && ! File::exists($db)) {
                    File::ensureDirectoryExists(dirname($db));
                    File::put($db, '');
                }
            }

            // Antes de mexer no banco, guarda uma cópia (só quando o banco já tem dados).
            // Se a cópia falhar, avisa no log e segue: parar aqui deixaria o código novo com o banco antigo.
            if (Schema::hasTable('services') && Servico::query()->exists()) {
                try {
                    $copia = CopiaBanco::criar('atualizacao');
                    $this->line('Cópia do banco antes da atualização: '.basename($copia));
                } catch (Throwable $e) {
                    Log::warning('Não foi possível copiar o banco antes da atualização', ['error' => $e->getMessage()]);
                }
            }

            $this->call('optimize:clear');
            $this->call('migrate', ['--force' => true]);

            // Banco novo: serviços de exemplo e o admin.
            if (! Servico::query()->exists() && ! Usuario::query()->exists()) {
                $this->call('db:seed', ['--force' => true]);
            }

            $this->call('admin:sincronizar');

            // Fotos enviadas pelo painel: public/storage aponta para storage/app/public.
            // Na Hostinger o PHP não pode criar atalhos (symlink e exec bloqueados): aí só avisa,
            // e o atalho é criado uma vez pelo terminal (veja o guia). A publicação segue mesmo assim.
            if (! File::exists(public_path('storage'))) {
                try {
                    $this->call('storage:link');
                } catch (Throwable $e) {
                    Log::warning('Não foi possível criar o atalho public/storage', ['error' => $e->getMessage()]);
                    $this->warn('Atalho das fotos não criado. No terminal: ln -s ../storage/app/public public/storage');
                }
            }

            if (app()->isProduction()) {
                $this->call('config:cache');
                $this->call('route:cache');
                $this->call('view:cache');
            }
        } catch (Throwable $e) {
            Log::error('Falha ao concluir a atualização', ['version' => $version, 'error' => $e->getMessage()]);
            $this->error($e->getMessage());

            return self::FAILURE; // tenta de novo no próximo minuto
        }

        File::ensureDirectoryExists(dirname($appliedFile));
        File::put($appliedFile, (string) ($version ?: 'local'));
        $this->info('Pronto.');

        return self::SUCCESS;
    }
}
