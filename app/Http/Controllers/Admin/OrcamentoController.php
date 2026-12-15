<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Orcamento;
use App\Models\Servico;
use App\Rules\TelefoneBrasileiro;
use App\Support\Dinheiro;
use App\Support\OrcamentoPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Orçamentos para mandar ao cliente em PDF (pelo WhatsApp). */
class OrcamentoController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('busca'));

        $quotes = Orcamento::query()
            ->when($search !== '', function ($q) use ($search) {
                $digits = preg_replace('/\D+/', '', $search);
                $q->where(fn ($w) => $w->where('customer_name', 'like', "%{$search}%")
                    ->when($digits !== '', fn ($w) => $w->orWhere('phone', 'like', "%{$digits}%")->orWhere('id', (int) ltrim($digits, '0'))));
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.orcamentos.lista', ['quotes' => $quotes, 'search' => $search]);
    }

    public function create(Request $request): View
    {
        $copy = $request->filled('copiar') ? Orcamento::find($request->integer('copiar')) : null;

        return view('admin.orcamentos.novo', [
            'config' => [
                'services' => Servico::active()->ordered()->get()->map(fn (Servico $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'moto' => $s->isMoto(),
                    'price' => $s->price_cents,
                    'prices' => $s->hasSizePricing() ? $s->priceTable() : null,
                ])->values(),
                'sizes' => config('negocio.vehicle_sizes'),
                'lookup' => route('admin.customers.lookup'),
                'old' => [
                    'customer_name' => old('customer_name', $copy?->customer_name),
                    'phone' => old('phone', $copy?->formattedPhone()),
                    'vehicle_model' => old('vehicle_model', $copy?->vehicle_model),
                    'vehicle_size' => old('vehicle_size', $copy?->vehicle_size),
                    'items' => old('items', $copy ? collect($copy->items)->map(fn ($i) => [
                        'description' => $i['description'],
                        'price' => number_format($i['price_cents'] / 100, 2, ',', ''),
                    ])->all() : []),
                    'discount' => old('discount', $copy && $copy->discount_cents ? number_format($copy->discount_cents / 100, 2, ',', '') : ''),
                    'notes' => old('notes', $copy?->notes),
                    'valid_days' => old('valid_days', config('negocio.quote_valid_days', 7)),
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $money = 'regex:/^\d{1,7}([.,]\d{1,2})?$/';

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:25', new TelefoneBrasileiro],
            'vehicle_model' => ['nullable', 'string', 'max:80'],
            'vehicle_size' => ['nullable', Rule::in(array_keys(config('negocio.vehicle_sizes')))],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.description' => ['required', 'string', 'max:120'],
            'items.*.price' => ['required', $money],
            'discount' => ['nullable', $money],
            'valid_days' => ['required', 'integer', 'between:1,90'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'items.required' => 'Adicione pelo menos um item.',
            'items.*.description.required' => 'Escreva o que é cada item.',
            'items.*.price.required' => 'Coloque o valor de cada item.',
            'items.*.price.regex' => 'Valor inválido. Use 120 ou 120,00.',
            'discount.regex' => 'Desconto inválido. Use 20 ou 20,00.',
        ], [
            'customer_name' => 'nome do cliente', 'phone' => 'WhatsApp', 'vehicle_model' => 'veículo',
            'valid_days' => 'validade', 'notes' => 'observações',
        ]);

        $items = collect($data['items'])->map(fn (array $i) => [
            'description' => trim($i['description']),
            'price_cents' => Dinheiro::toCents($i['price']),
        ])->values()->all();

        $subtotal = (int) collect($items)->sum('price_cents');
        $discount = min($subtotal, filled($data['discount'] ?? null) ? Dinheiro::toCents($data['discount']) : 0);

        $quote = Orcamento::create([
            'customer_name' => trim($data['customer_name']),
            'phone' => filled($data['phone'] ?? null) ? TelefoneBrasileiro::digits($data['phone']) : null,
            'vehicle_model' => $data['vehicle_model'] ?? null,
            'vehicle_size' => $data['vehicle_size'] ?? null,
            'items' => $items,
            'discount_cents' => $discount,
            'total_cents' => $subtotal - $discount,
            'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
            'valid_until' => today()->addDays((int) $data['valid_days']),
            'created_by' => $request->user()?->id,
        ]);

        return redirect()->route('admin.quotes.show', $quote)->with('status', "Orçamento nº {$quote->numberLabel()} criado.");
    }

    public function show(Orcamento $quote): View
    {
        return view('admin.orcamentos.ver', ['quote' => $quote]);
    }

    public function pdf(Request $request, Orcamento $quote): Response
    {
        return OrcamentoPdf::response($quote, download: $request->boolean('baixar'));
    }

    public function destroy(Orcamento $quote): RedirectResponse
    {
        $quote->delete();

        return redirect()->route('admin.quotes.index')->with('status', "Orçamento nº {$quote->numberLabel()} apagado.");
    }
}
