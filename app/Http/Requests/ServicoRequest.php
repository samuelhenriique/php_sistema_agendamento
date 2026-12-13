<?php

namespace App\Http\Requests;

use App\Models\Servico;
use App\Support\Dinheiro;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ServicoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $sized = $this->boolean('sized');
        $sizePrices = null;

        if ($sized) {
            // Campo em branco = "a definir" (sob consulta naquele porte).
            $sizePrices = collect(array_keys(config('negocio.vehicle_sizes')))
                ->mapWithKeys(fn (string $size) => [
                    $size => $this->filled("prices.$size") ? Dinheiro::toCents($this->input("prices.$size")) : null,
                ])
                ->all();
        }

        $this->merge([
            'sized' => $sized,
            'size_prices' => $sizePrices,
            'price_cents' => ! $sized && $this->filled('price') ? Dinheiro::toCents($this->input('price')) : null,
            'active' => $this->boolean('active'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', Rule::in(array_keys(Servico::CATEGORIES))],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['required', Rule::in(array_keys(config('icones.services')))],
            'sized' => ['boolean'],
            'price' => ['exclude_if:sized,true', 'required'],
            'price_cents' => ['exclude_if:sized,true', 'required', 'integer', 'min:0', 'max:10000000'],
            'prices.*' => ['nullable', 'regex:/^\d{1,6}([.,]\d{3})*([.,]\d{1,2})?$/'],
            'size_prices' => ['exclude_unless:sized,true', 'array'],
            'size_prices.*' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'duration_minutes' => ['required', 'integer', 'min:10', 'max:600'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'active' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->boolean('sized') && collect($this->input('size_prices'))->filter(fn ($p) => $p !== null)->isEmpty()) {
                    $validator->errors()->add('prices', 'Informe o preço de pelo menos um porte.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return ['prices.*.regex' => 'Preço inválido. Use 60 ou 60,00.'];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'category' => 'categoria',
            'description' => 'descrição',
            'icon' => 'ícone',
            'price' => 'preço',
            'price_cents' => 'preço',
            'duration_minutes' => 'duração',
            'sort_order' => 'ordem',
        ];
    }

    /** @return array<string, mixed> */
    public function serviceData(): array
    {
        $data = $this->safe()->except(['price', 'prices', 'sized']);
        $data['sort_order'] ??= 0;
        $data['size_prices'] = $this->boolean('sized') ? $this->input('size_prices') : null;

        return $data;
    }
}
