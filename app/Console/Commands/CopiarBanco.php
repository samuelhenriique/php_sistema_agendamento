<?php

namespace App\Console\Commands;

use App\Support\CopiaBanco;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('banco:backup {--tipo=diaria : diaria ou atualizacao}')]
#[Description('Faz uma cópia de segurança compactada do banco (guarda as últimas 14 diárias)')]
class CopiarBanco extends Command
{
    public function handle(): int
    {
        $tipo = in_array($this->option('tipo'), ['diaria', 'atualizacao'], true) ? $this->option('tipo') : 'diaria';

        try {
            $arquivo = CopiaBanco::criar($tipo);
        } catch (Throwable $e) {
            Log::error('Falha no backup do banco', ['error' => $e->getMessage()]);
            $this->error('Falha no backup: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup salvo: '.basename($arquivo).' ('.CopiaBanco::tamanhoLegivel(filesize($arquivo)).')');

        return self::SUCCESS;
    }
}
