<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\InscricaoPush;
use App\Support\ConfiguracoesNegocio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Configurações do negócio pelo painel: contato, Pix, horários e regras da agenda. */
class ConfiguracaoController extends Controller
{
    public const DAYS = [1 => 'Segunda', 2 => 'Terça', 3 => 'Quarta', 4 => 'Quinta', 5 => 'Sexta', 6 => 'Sábado', 0 => 'Domingo'];

    public function edit(Request $request): View
    {
        return view('admin.configuracoes.editar', [
            'values' => ConfiguracoesNegocio::current(),
            'days' => self::DAYS,
            'devices' => InscricaoPush::with('user')->latest()->get(),
            'backups' => \App\Support\CopiaBanco::disponivel() ? \App\Support\CopiaBanco::listar() : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'whatsapp' => ['required', 'string', 'max:20'],
            'instagram' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:80'],
            'google_url' => ['nullable', 'url', 'max:300'],
            'notify_email' => ['nullable', 'email', 'max:150'],
            'pix_key' => ['nullable', 'string', 'max:77'],
            'pix_name' => ['nullable', 'string', 'max:25'],
            'pix_city' => ['nullable', 'string', 'max:15'],
            'hours' => ['array'],
            'hours.*.open' => ['nullable', 'boolean'],
            'hours.*.from' => ['nullable', 'date_format:H:i'],
            'hours.*.to' => ['nullable', 'date_format:H:i'],
            'last_start' => ['nullable', 'date_format:H:i'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20'],
            'slot_interval' => ['required', 'integer', 'in:15,20,30,45,60'],
            'min_notice' => ['required', 'integer', 'min:0', 'max:2880'],
            'max_days_ahead' => ['required', 'integer', 'min:1', 'max:365'],
            'cancel_notice' => ['required', 'integer', 'min:0', 'max:2880'],
        ], [], [
            'whatsapp' => 'WhatsApp', 'google_url' => 'link do Google', 'notify_email' => 'e-mail de avisos',
            'pix_key' => 'chave Pix', 'pix_name' => 'nome no Pix', 'pix_city' => 'cidade no Pix', 'last_start' => 'último horário para receber carro',
            'capacity' => 'carros ao mesmo tempo', 'slot_interval' => 'intervalo', 'min_notice' => 'antecedência mínima',
            'max_days_ahead' => 'dias à frente', 'cancel_notice' => 'prazo para cancelar',
        ]);

        // WhatsApp sempre com DDI 55 e só números.
        $phone = Cliente::normalizePhone($data['whatsapp']);
        if (strlen($phone) < 10) {
            return back()->withInput()->withErrors(['whatsapp' => 'Informe o WhatsApp com DDD.']);
        }
        $data['whatsapp'] = str_starts_with($phone, '55') && strlen($phone) > 11 ? $phone : '55'.$phone;
        $data['instagram'] = ltrim(trim((string) ($data['instagram'] ?? '')), '@') ?: null;

        $hours = [];
        foreach (array_keys(self::DAYS) as $day) {
            $row = $data['hours'][$day] ?? [];
            if (! empty($row['open'])) {
                if (empty($row['from']) || empty($row['to']) || $row['from'] >= $row['to']) {
                    return back()->withInput()->withErrors(["hours.$day.to" => 'O fechamento precisa ser depois da abertura.']);
                }
                $hours[$day] = [$row['from'], $row['to']];
            } else {
                $hours[$day] = null;
            }
        }
        ksort($hours);
        $data['hours'] = $hours;

        foreach (['capacity', 'slot_interval', 'min_notice', 'max_days_ahead', 'cancel_notice'] as $int) {
            $data[$int] = (int) $data[$int];
        }

        ConfiguracoesNegocio::save($data);

        return back()->with('status', 'Configurações salvas. O site já está usando os novos dados.');
    }
}
