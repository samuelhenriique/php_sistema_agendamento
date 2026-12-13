<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Services\Availability;
use App\Services\BookingService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'period' => ['nullable', Rule::in(['upcoming', 'past', 'all'])],
        ]);

        $period = $filters['period'] ?? (isset($filters['date']) ? 'all' : 'upcoming');

        $appointments = Appointment::query()
            ->with(['customer', 'vehicle', 'services'])
            ->when($filters['date'] ?? null, fn ($q, $date) => $q->onDate($date))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $digits = preg_replace('/\D+/', '', $term);
                $plate = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $term));
                $q->where(fn ($q) => $q
                    ->where('code', strtoupper($term))
                    ->when(Appointment::idFromNumber($term), fn ($q, $id) => $q->orWhere('id', $id))
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%")
                        ->when($digits !== '', fn ($c) => $c->orWhere('phone', 'like', "%{$digits}%")))
                    ->orWhereHas('vehicle', fn ($v) => $v->where('plate', 'like', "%{$plate}%")->orWhere('model', 'like', "%{$term}%")));
            })
            ->when($period === 'upcoming', fn ($q) => $q->where('starts_at', '>=', today())->orderBy('starts_at'))
            ->when($period === 'past', fn ($q) => $q->where('starts_at', '<', today())->orderByDesc('starts_at'))
            ->when($period === 'all', fn ($q) => $q->orderByDesc('starts_at'))
            ->paginate(20)
            ->withQueryString();

        return view('admin.appointments.index', [
            'appointments' => $appointments,
            'filters' => $filters + ['period' => $period],
            'statuses' => AppointmentStatus::cases(),
        ]);
    }

    public function show(Appointment $appointment): View
    {
        $appointment->load(['customer.appointments', 'vehicle', 'services', 'photos']);

        return view('admin.appointments.show', [
            'appointment' => $appointment,
            'statuses' => AppointmentStatus::cases(),
        ]);
    }

    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)]]);
        $status = AppointmentStatus::from($data['status']);

        $appointment->update([
            'status' => $status,
            'canceled_at' => $status === AppointmentStatus::Canceled ? now() : null,
        ]);

        return back()
            ->with('status', "Status alterado para \"{$status->label()}\".")
            // Acabou de concluir: oferece avisar o cliente que o carro está pronto.
            ->with('ready_prompt', $status === AppointmentStatus::Completed && ! $appointment->ready_notified_at ? $appointment->id : null);
    }

    /** Marca o aviso de "carro pronto" e abre o WhatsApp do cliente com a mensagem. */
    public function ready(Appointment $appointment): RedirectResponse
    {
        $appointment->loadMissing(['customer', 'vehicle']);
        $appointment->update(['ready_notified_at' => now()]);

        return redirect()->away($appointment->customer->whatsappUrl($appointment->readyMessage()));
    }

    /** Marca o lembrete como enviado e abre o WhatsApp do cliente com a mensagem pronta. */
    public function remind(Appointment $appointment): RedirectResponse
    {
        $appointment->loadMissing(['customer', 'services']);
        $appointment->update(['reminded_at' => now()]);

        return redirect()->away($appointment->customer->whatsappUrl($appointment->reminderMessage()));
    }

    public function create(Request $request): View
    {
        $services = Service::active()->ordered()->get();

        return view('admin.appointments.create', [
            'config' => [
                'services' => $services->map(fn (Service $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'duration' => $s->duration_minutes,
                    'price' => $s->price_cents,
                    'prices' => $s->hasSizePricing() ? $s->priceTable() : null,
                ])->values(),
                'sizes' => config('business.vehicle_sizes'),
                'slotsUrl' => route('admin.appointments.slots'),
                'lookupUrl' => route('admin.customers.lookup'),
                'date' => $request->input('date', today()->toDateString()),
                'old' => $request->old(),
            ],
        ]);
    }

    public function store(Request $request, BookingService $booking): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['nullable', 'email', 'max:150'],
            'vehicle_model' => ['required', 'string', 'max:80'],
            'plate' => ['nullable', 'string', 'max:8'],
            'vehicle_size' => ['required', Rule::in(array_keys(config('business.vehicle_sizes')))],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['integer', 'distinct', 'exists:services,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'payment_method' => ['required', Rule::in(array_keys(config('business.payment_methods')))],
            'total' => ['nullable', 'regex:/^\d{1,7}([.,]\d{1,2})?$/'],
            'force' => ['boolean'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'services.required' => 'Escolha pelo menos um serviço.',
            'time.required' => 'Escolha um horário.',
            'total.regex' => 'Valor inválido. Use 120 ou 120,00.',
        ], ['vehicle_model' => 'modelo do carro', 'vehicle_size' => 'porte', 'total' => 'valor final']);

        if (strlen(Customer::normalizePhone($data['phone'])) < 10) {
            return back()->withInput()->withErrors(['phone' => 'Informe o telefone com DDD.']);
        }

        $appointment = $booking->book(
            collect($data)->except(['total', 'force'])->all() + ['pickup' => false],
            [
                'admin' => true,
                'force' => $request->boolean('force'),
                'total_cents' => filled($data['total'] ?? null) ? Money::toCents($data['total']) : null,
            ],
        );

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'Agendamento criado e já confirmado.');
    }

    public function reschedule(Request $request, Appointment $appointment, BookingService $booking): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i'],
            'force' => ['boolean'],
        ], ['time.required' => 'Escolha o novo horário.'], ['date' => 'data', 'time' => 'horário']);

        abort_unless($appointment->status->blocksSchedule(), 422, 'Esse agendamento não está ativo.');

        $from = $appointment->starts_at->translatedFormat('d/m \à\s H:i');
        $booking->reschedule($appointment, Carbon::parse($data['date'].' '.$data['time']), $request->boolean('force'));

        return back()->with('status', "Remarcado de {$from} para ".$appointment->starts_at->translatedFormat('d/m \à\s H:i').'. Avise o cliente pelo WhatsApp.');
    }

    public function updateTotal(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(
            ['total' => ['required', 'regex:/^\d{1,7}([.,]\d{1,2})?$/']],
            ['total.regex' => 'Valor inválido. Use 120 ou 120,00.'],
            ['total' => 'valor final'],
        );

        $old = $appointment->totalLabel();
        $appointment->update(['total_cents' => Money::toCents($data['total'])]);

        return back()->with('status', "Valor final alterado de {$old} para {$appointment->totalLabel()}.");
    }

    /** Horários para o painel: sem antecedência mínima nem limite de dias, ignorando o próprio agendamento. */
    public function slots(Request $request, Availability $availability): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'duration' => ['required', 'integer', 'min:5', 'max:1440'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        return response()->json([
            'closed' => $availability->openingWindow($date) === null,
            'reason' => $availability->closedReason($date),
            'slots' => $availability->slots($date, (int) $data['duration'], $data['ignore'] ?? null, admin: true),
        ]);
    }
}
