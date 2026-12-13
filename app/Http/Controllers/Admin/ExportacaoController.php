<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusAgendamento;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Despesa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Planilhas (CSV que o Excel e o Google Planilhas abrem direto): separador ";",
 * vírgula nos centavos e acentos preservados, como o Excel em português espera.
 */
class ExportacaoController extends Controller
{
    public function appointments(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = Agendamento::query()
            ->with(['customer', 'vehicle', 'services'])
            ->whereBetween('starts_at', [$from, $to])
            ->orderBy('starts_at')
            ->lazy()
            ->map(fn (Agendamento $a) => [
                $a->number,
                $a->starts_at->format('d/m/Y'),
                $a->starts_at->format('H:i'),
                $a->status->label(),
                $a->customer->name,
                $a->customer->formattedPhone(),
                $a->vehicle->model,
                $a->vehicle->plate,
                $a->vehicleSizeLabel(),
                $a->serviceNames(),
                $a->pickup ? 'Sim' : 'Não',
                $a->paymentLabel(),
                $this->money($a->total_cents),
                $a->source === 'admin' ? 'Painel' : 'Site',
                $a->notes,
            ]);

        return $this->csv(
            'agendamentos-'.$from->format('Y-m-d').'-a-'.$to->format('Y-m-d'),
            ['Nº', 'Data', 'Hora', 'Status', 'Cliente', 'Telefone', 'Carro', 'Placa', 'Porte', 'Serviços', 'Leva e traz', 'Pagamento', 'Valor (R$)', 'Origem', 'Observações'],
            $rows,
        );
    }

    public function customers(): StreamedResponse
    {
        $rows = Cliente::query()
            ->withCount('appointments')
            ->withSum(['appointments as spent_cents' => fn ($q) => $q->where('status', StatusAgendamento::Completed)], 'total_cents')
            ->withMax('appointments as last_visit', 'starts_at')
            ->with('vehicles')
            ->orderBy('name')
            ->lazy()
            ->map(fn (Cliente $c) => [
                $c->name,
                $c->formattedPhone(),
                $c->email,
                $c->vehicles->map(fn ($v) => trim($v->model.' '.$v->plate))->join(', '),
                $c->appointments_count,
                $this->money((int) $c->spent_cents),
                $c->last_visit ? Carbon::parse($c->last_visit)->format('d/m/Y') : '',
                $c->created_at?->format('d/m/Y'),
                $c->notes,
            ]);

        return $this->csv(
            'clientes-'.now()->format('Y-m-d'),
            ['Nome', 'Telefone', 'E-mail', 'Carros', 'Agendamentos', 'Total gasto (R$)', 'Última visita', 'Cliente desde', 'Anotações'],
            $rows,
        );
    }

    public function expenses(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);

        $rows = Despesa::query()
            ->whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])
            ->orderBy('spent_on')
            ->lazy()
            ->map(fn (Despesa $e) => [$e->spent_on->format('d/m/Y'), $e->description, $e->categoryLabel(), $this->money($e->amount_cents)]);

        return $this->csv(
            'despesas-'.$from->format('Y-m-d').'-a-'.$to->format('Y-m-d'),
            ['Data', 'Descrição', 'Categoria', 'Valor (R$)'],
            $rows,
        );
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $data = $request->validate([
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $from = isset($data['de']) ? Carbon::parse($data['de'])->startOfDay() : now()->startOfMonth();
        $to = isset($data['ate']) ? Carbon::parse($data['ate'])->endOfDay() : now()->endOfMonth();

        return $from->lte($to) ? [$from, $to] : [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
    }

    private function money(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '');
    }

    private function csv(string $name, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: o Excel reconhece os acentos.
            fputcsv($out, $header, ';', '"', '');
            foreach ($rows as $row) {
                // Evita que um texto começando com "=" vire fórmula na planilha.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row), ';', '"', '');
            }
            fclose($out);
        }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}