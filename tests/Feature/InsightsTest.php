<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Service;
use App\Models\User;
use App\Services\Insights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class InsightsTest extends TestCase
{
    use RefreshDatabase;

    private Service $wash;

    private Service $polish;

    protected function setUp(): void
    {
        parent::setUp();
        // Quinta-feira, 10/12/2026, 12:00.
        $this->travelTo(Carbon::parse('2026-12-10 12:00'));
        $this->wash = Service::factory()->duration(60)->create(['name' => 'Lavação simples', 'price_cents' => 6000]);
        $this->polish = Service::factory()->duration(240)->create(['name' => 'Polimento', 'price_cents' => 37000]);
    }

    private function appointment(Customer $customer, string $when, AppointmentStatus $status, array $services): Appointment
    {
        $start = Carbon::parse($when);
        $vehicle = $customer->vehicles()->firstOrCreate(['model' => 'Gol']);
        $total = collect($services)->sum('price_cents');

        $a = Appointment::create([
            'code' => Str::upper(Str::random(8)),
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'status' => $status,
            'total_cents' => $total,
            'payment_method' => 'pix',
            'duration_minutes' => 60,
        ]);

        foreach ($services as $s) {
            $a->services()->attach($s->id, ['price_cents' => $s->price_cents, 'duration_minutes' => $s->duration_minutes]);
        }

        return $a;
    }

    public function test_revenue_done_and_expected(): void
    {
        $c = Customer::factory()->create();
        $this->appointment($c, '2026-12-02 10:00', AppointmentStatus::Completed, [$this->wash]);               // feito no mês
        $this->appointment($c, '2026-12-03 10:00', AppointmentStatus::Canceled, [$this->polish]);              // não conta
        $this->appointment($c, '2026-11-05 10:00', AppointmentStatus::Completed, [$this->wash, $this->wash->replicate()->fill(['slug' => 'x'])]); // mês passado (dia 5 ≤ 10)
        $this->appointment($c, '2026-12-12 10:00', AppointmentStatus::Pending, [$this->polish]);               // previsto (7 dias e mês)
        $this->appointment($c, '2026-12-28 10:00', AppointmentStatus::Confirmed, [$this->wash]);               // previsto só no mês

        $r = app(Insights::class)->revenue();

        $this->assertSame(6000, $r['month_done']);
        $this->assertSame(43000, $r['month_expected']);
        $this->assertSame(37000, $r['next_7_expected']);
        $this->assertSame(1, $r['next_7_count']);
    }

    public function test_top_services_ranking_ignores_canceled_and_future(): void
    {
        $c = Customer::factory()->create();
        $this->appointment($c, '2026-12-01 10:00', AppointmentStatus::Completed, [$this->wash]);
        $this->appointment($c, '2026-12-02 10:00', AppointmentStatus::Completed, [$this->wash, $this->polish]);
        $this->appointment($c, '2026-12-03 10:00', AppointmentStatus::Canceled, [$this->polish]);
        $this->appointment($c, '2026-12-20 10:00', AppointmentStatus::Pending, [$this->polish]);

        $top = app(Insights::class)->topServices(30);

        $this->assertSame(['Lavação simples', 'Polimento'], $top->pluck('name')->all());
        $this->assertSame([2, 1], $top->pluck('qty')->all());
        $this->assertSame(12000, $top->first()->cents);
    }

    public function test_lapsed_customers(): void
    {
        $lapsed = Customer::factory()->create(['name' => 'Sumido Silva']);
        $this->appointment($lapsed, '2026-09-01 10:00', AppointmentStatus::Completed, [$this->wash]);

        $recent = Customer::factory()->create(['name' => 'Recente']);
        $this->appointment($recent, '2026-09-01 10:00', AppointmentStatus::Completed, [$this->wash]);
        $this->appointment($recent, '2026-11-20 10:00', AppointmentStatus::Completed, [$this->wash]);

        $booked = Customer::factory()->create(['name' => 'Já marcou']);
        $this->appointment($booked, '2026-08-01 10:00', AppointmentStatus::Completed, [$this->wash]);
        $this->appointment($booked, '2026-12-15 10:00', AppointmentStatus::Pending, [$this->wash]);

        $never = Customer::factory()->create(['name' => 'Só cancelou']);
        $this->appointment($never, '2026-08-01 10:00', AppointmentStatus::Canceled, [$this->wash]);

        $list = app(Insights::class)->lapsedCustomers(60);

        $this->assertSame(['Sumido Silva'], $list->pluck('name')->all());
        $this->assertSame(1, $list->first()->visits);
        $this->assertSame('2026-09-01', $list->first()->last_visit->toDateString());
    }

    public function test_page_renders_and_winback_opens_whatsapp(): void
    {
        $c = Customer::factory()->create(['name' => 'Sumido Silva', 'phone' => '48999991111']);
        $this->appointment($c, '2026-09-01 10:00', AppointmentStatus::Completed, [$this->wash]);
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.insights'))
            ->assertOk()
            ->assertSee('Clientes sumidos')
            ->assertSee('Sumido Silva')
            ->assertSee('Chamar de volta');
        $this->get(route('admin.insights', ['periodo' => 365]))->assertOk()->assertSee('Lavação simples');

        $response = $this->post(route('admin.customers.winback', $c));

        $response->assertRedirectContains('https://wa.me/5548999991111?text=');
        $this->assertStringContainsString(rawurlencode('do seu Gol'), $response->headers->get('Location'));
        $this->assertNotNull($c->fresh()->winback_at);
        $this->get(route('admin.insights'))->assertSee('Chamado hoje')->assertSee('Chamar de novo');
    }

    public function test_insights_require_login(): void
    {
        $this->get(route('admin.insights'))->assertRedirect(route('login'));
        $this->post(route('admin.customers.winback', Customer::factory()->create()))->assertRedirect(route('login'));
    }
}
