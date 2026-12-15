<?php

namespace App\Support;

use App\Models\Orcamento;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** Gera o PDF do orçamento (dompdf: só PHP, roda na hospedagem compartilhada). */
class OrcamentoPdf
{
    public static function render(Orcamento $quote): string
    {
        $logo = public_path('images/logo.jpg');

        $html = view('admin.orcamentos.pdf', [
            'quote' => $quote,
            'logo' => is_file($logo) ? 'data:image/jpeg;base64,'.base64_encode((string) file_get_contents($logo)) : null,
        ])->render();

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', public_path());

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return (string) $pdf->output();
    }

    public static function response(Orcamento $quote, bool $download = false): Response
    {
        return response(self::render($quote), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition($download ? 'attachment' : 'inline', $quote->fileName(), $quote->asciiFileName()),
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ]);
    }
}
