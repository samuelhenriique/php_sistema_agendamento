<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\CopiaBanco;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/** Baixar cópias do banco pelo painel (só o dono). */
class CopiaSegurancaController extends Controller
{
    /** Gera uma cópia agora e baixa (o arquivo não fica guardado no servidor). */
    public function store(): BinaryFileResponse|RedirectResponse
    {
        try {
            $arquivo = CopiaBanco::criar('painel');
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['backup' => 'Não foi possível gerar o backup agora. Tente de novo em alguns minutos.']);
        }

        return response()->download($arquivo, $this->nomeDownload(basename($arquivo)))->deleteFileAfterSend();
    }

    /** Baixa uma das cópias automáticas. */
    public function show(string $arquivo): BinaryFileResponse
    {
        $caminho = CopiaBanco::caminho($arquivo);
        abort_unless($caminho, 404);

        return response()->download($caminho, $this->nomeDownload($arquivo));
    }

    private function nomeDownload(string $arquivo): string
    {
        return 'backup-fr-estetica-'.preg_replace('/^banco-/', '', $arquivo);
    }
}
