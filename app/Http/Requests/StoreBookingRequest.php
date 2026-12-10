<?php

namespace App\Http\Requests;

use App\Models\Customer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone_digits' => Customer::normalizePhone((string) $this->input('phone')),
            'plate' => $this->filled('plate') ? strtoupper(trim($this->input('plate'))) : null,
            'pickup' => $this->boolean('pickup'),
        ]);
    }

    public function rules(): array
    {
        return [
            'vehicle_size' => ['required', Rule::in(array_keys(config('business.vehicle_sizes')))],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['integer', 'distinct', 'exists:services,id'],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'max:20'],
            'phone_digits' => ['digits_between:10,11'],
            'email' => ['nullable', 'email', 'max:150'],
            'vehicle_model' => ['required', 'string', 'max:80'],
            'plate' => ['nullable', 'regex:/^[A-Z]{3}-?\d[A-Z0-9]\d{2}$/'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(config('business.max_days_ahead'))->toDateString()],
            'time' => ['required', 'date_format:H:i'],
            'payment_method' => ['required', Rule::in(array_keys(config('business.payment_methods')))],
            'pickup' => ['boolean'],
            'delivery_zone_id' => ['nullable', 'required_if:pickup,true', 'integer', 'exists:delivery_zones,id'],
            'address' => ['nullable', 'required_if:pickup,true', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_size.required' => 'Escolha o porte do carro.',
            'vehicle_size.in' => 'Escolha o porte do carro.',
            'services.required' => 'Escolha pelo menos um serviço.',
            'phone_digits.digits_between' => 'Informe o telefone com DDD, ex.: (48) 99999-9999.',
            'plate.regex' => 'Placa inválida. Use o formato ABC-1234 ou ABC1D23.',
            'date.after_or_equal' => 'Escolha uma data a partir de hoje.',
            'date.before_or_equal' => 'Agendamos até '.config('business.max_days_ahead').' dias à frente.',
            'payment_method.required' => 'Escolha a forma de pagamento.',
            'delivery_zone_id.required_if' => 'Escolha o bairro para o leva e traz.',
            'address.required_if' => 'Informe o endereço para buscarmos o carro.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nome',
            'phone' => 'telefone',
            'vehicle_model' => 'modelo do veículo',
            'plate' => 'placa',
            'date' => 'data',
            'time' => 'horário',
            'address' => 'endereço',
            'notes' => 'observações',
        ];
    }

    /** @return array<string, mixed> */
    public function bookingData(): array
    {
        return $this->safe()->except('phone_digits');
    }
}
