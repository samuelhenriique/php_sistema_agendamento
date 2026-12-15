<?php

namespace App\Http\Controllers;

use App\Models\Orcamento;
use App\Support\OrcamentoPdf;
use Illuminate\Http\Response;

/** PDF do orçamento pelo link que vai no WhatsApp (rota assinada). */
class OrcamentoPublicoController extends Controller
{
    public function __invoke(Orcamento $quote): Response
    {
        return OrcamentoPdf::response($quote);
    }
}
