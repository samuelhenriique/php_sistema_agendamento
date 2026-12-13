<?php

namespace Tests\Feature;

use App\Enums\StatusAgendamento;
use App\Models\Agendamento;
use App\Models\FotoAgendamento;
use App\Models\Cliente;
use App\Models\Despesa;
use App\Models\ItemGaleria;
use App\Models\InscricaoPush;
use App\Models\Servico;
use App\Models\Configuracao;
use App\Models\Usuario;
use App\Services\EnvioPush;
use App\Support\ConfiguracoesNegocio;
use App\Support\AvisoDono;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

/** Melhorias do painel: agenda, botões rápidos, avisos, configurações, usuários, fotos, anotações, despesas e planilhas. */
class FerramentasPainelTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $owner;

    private Servico $wash;

    protected function setUp(): void
    {
        parent::setUp();
        // Sábado, 12/12/2026, 09:30 (aberto das 08 às 16).
        $this->travelTo(Carbon::parse('2026-12-12 09:30'));
        $this->owner = Usuario::factory()->create(['role' => 'owner']);
        $this->wash = Servico::factory()->duration(60)->create(['name' => 'Lavação simples', 'price_cents' => 6000]);
    }

    private function appointment(string $when = '2026-12-12 10:00', StatusAgendamento $status = StatusAgendamento::Confirmed, array $customer = []): Agendamento
    {
        $c = Cliente::factory()->create($customer + ['name' => 'Paula Souza', 'phone' => '48999990000']);
        $v = $c->vehicles()->create(['model' => 'Onix', 'plate' => 'ABC1D23']);
        $start = Carbon::parse($when);

        $a = Agendamento::create([
            'code' => Str::upper(Str::random(8)),
            'customer_id' => $c->id,
            'vehicle_id' => $v->id,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'status' => $status,
            'total_cents' => 8000,
            'payment_method' => 'pix',
            'duration_minutes' => 60,
        ]);
        $a->services()->attach($this->wash->id, ['price_cents' => 8000, 'duration_minutes' => 60]);

        return $a;
    }

    private function staff(): Usuario
    {
        return Usuario::factory()->create(['role' => 'staff']);
    }

    public function test_lista_de_clientes_mostra_que_a_linha_abre_a_ficha_e_esconde_valores_do_funcionario(): void
    {
        $a = $this->appointment('2026-12-01 10:00', StatusAgendamento::Completed);

        $this->actingAs($this->owner)->get(route('admin.customers.index'))
            ->assertOk()->assertSee('Ver ficha')->assertSee('Total gasto')
            ->assertSee("window.location='".route('admin.customers.show', $a->customer)."'", false);

        $this->actingAs($this->staff())->get(route('admin.customers.index'))
            ->assertOk()->assertSee('Ver ficha')->assertDontSee('Total gasto')->assertDontSee('R$ 80,00');
    }

    // 1. Agenda visual

    public function test_agenda_shows_day_and_week_with_blocks_in_the_right_place(): void
    {
        $a = $this->appointment('2026-12-12 10:00');
        $this->appointment('2026-12-12 10:30', StatusAgendamento::Canceled, ['phone' => '48999990001', 'name' => 'Cancelado Silva']);
        $this->actingAs($this->owner);

        $day = $this->get(route('admin.agenda'))->assertOk()
            ->assertSee('Hoje, 12 de dezembro')
            ->assertSee('Paula Souza')
            ->assertDontSee('Cancelado Silva')
            ->assertSee('R$ 80,00 previsto')
            ->assertSee(route('admin.appointments.show', $a), false);
        // 10:00 com a grade começando às 08:00 = 2 h × 72 px.
        $day->assertSee('top: 145px', false);

        $this->get(route('admin.agenda', ['canceled' => 1]))->assertSee('Cancelado Silva');
        $this->get(route('admin.agenda', ['view' => 'week']))->assertOk()->assertSee('07/12 a 13 de dezembro')->assertSee('Paula Souza');
        $this->get(route('admin.agenda', ['date' => '2026-12-13']))->assertOk()->assertSee('Fechado');
    }

    // 2 e 3. Botões rápidos e "carro pronto"

    public function test_quick_actions_walk_the_status_and_offer_the_ready_message(): void
    {
        $a = $this->appointment(status: StatusAgendamento::InProgress);
        $this->actingAs($this->owner);

        $this->get(route('admin.appointments.index'))->assertSee('Pronto');

        $this->from(route('admin.appointments.index'))
            ->patch(route('admin.appointments.status', $a), ['status' => 'completed'])
            ->assertSessionHas('ready_prompt', $a->id);
        $this->get(route('admin.appointments.index'))->assertSee('Avisar pronto');

        $response = $this->post(route('admin.appointments.ready', $a));
        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/5548999990000?text=', $response->headers->get('Location'));
        $this->assertNotNull($a->fresh()->ready_notified_at);

        $message = $a->fresh()->readyMessage();
        $this->assertStringContainsString('Seu Onix está pronto!', $message);
        $this->assertStringContainsString('R$ 80,00', $message);
        $this->assertStringContainsString('até as 16h', $message);
        $this->get(route('admin.appointments.index'))->assertSee('Avisado');
    }

    // 4. Painel como app e avisos

    public function test_device_subscribes_and_owner_is_notified_of_bookings(): void
    {
        $this->actingAs($this->owner);
        $this->assertFileExists(public_path('painel.webmanifest'));

        $sub = ['endpoint' => 'https://push.example.com/abc', 'keys' => ['p256dh' => 'BPublicKey', 'auth' => 'AuthToken']];
        $this->postJson(route('admin.push.subscribe'), $sub)->assertOk();
        $this->postJson(route('admin.push.subscribe'), $sub)->assertOk();
        $this->assertSame(1, InscricaoPush::count());

        $push = Mockery::mock(EnvioPush::class);
        $push->shouldReceive('notify')->once()->withArgs(fn ($title, $body) => str_starts_with($title, 'Novo agendamento · hoje às 10:00') && str_contains($body, 'Paula Souza'))->andReturn(1);
        $this->app->instance(EnvioPush::class, $push);

        $this->withoutDefer();
        AvisoDono::appointment($this->appointment(), 'booked');

        $this->postJson(route('admin.push.unsubscribe'), ['endpoint' => $sub['endpoint']])->assertOk();
        $this->assertSame(0, InscricaoPush::count());
    }

    public function test_push_keys_are_generated_once_and_kept(): void
    {
        $keys = app(EnvioPush::class)->keys();

        $this->assertSame(65, strlen(base64_decode(strtr($keys['publicKey'], '-_', '+/'))));
        $this->assertSame($keys, app(EnvioPush::class)->keys());
        $this->assertSame($keys, Configuracao::get('vapid'));
    }

    // 5. Configurações

    public function test_settings_change_the_site_without_editing_files(): void
    {
        $this->actingAs($this->owner);
        $hours = collect(range(0, 6))->mapWithKeys(fn ($d) => [$d => ['open' => $d === 0 ? 0 : 1, 'from' => '09:00', 'to' => '19:00']])->all();

        $this->put(route('admin.settings.update'), [
            'whatsapp' => '(48) 98888-7777', 'instagram' => '@frnova', 'pix_key' => 'chave@pix.com',
            'hours' => $hours, 'capacity' => 2, 'slot_interval' => 30, 'min_notice' => 60, 'max_days_ahead' => 30, 'cancel_notice' => 120,
        ])->assertSessionHasNoErrors();

        ConfiguracoesNegocio::apply();
        $this->assertSame('5548988887777', config('negocio.whatsapp'));
        $this->assertSame('frnova', config('negocio.instagram'));
        $this->assertSame(['09:00', '19:00'], config('negocio.hours')[1]);
        $this->assertNull(config('negocio.hours')[0]);
        $this->assertSame(2, config('negocio.capacity'));
        $this->get('/')->assertSee('wa.me/5548988887777', false);

        $hours[2] = ['open' => 1, 'from' => '18:00', 'to' => '08:00'];
        $this->put(route('admin.settings.update'), ['whatsapp' => '48988887777', 'hours' => $hours, 'capacity' => 1, 'slot_interval' => 30, 'min_notice' => 0, 'max_days_ahead' => 30, 'cancel_notice' => 0])
            ->assertSessionHasErrors('hours.2.to');
    }

    // 6. Usuários e permissões

    public function test_staff_sees_the_schedule_but_not_money_or_settings(): void
    {
        $this->appointment();
        $this->actingAs($this->staff());

        $this->get(route('admin.agenda'))->assertOk()->assertDontSee('previsto');
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee('Faturado no mês')->assertDontSee('Números');
        $this->get(route('admin.appointments.index'))->assertOk()->assertDontSee('Planilha');
        foreach (['admin.insights', 'admin.settings.edit', 'admin.users.index', 'admin.expenses.index', 'admin.services.index', 'admin.export.customers'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_owner_manages_users_and_everyone_changes_own_password(): void
    {
        $this->actingAs($this->owner);

        $this->post(route('admin.users.store'), ['name' => 'Lucas', 'email' => 'lucas@example.com', 'role' => 'staff', 'password' => 'senha-forte-1'])->assertSessionHasNoErrors();
        $lucas = Usuario::where('email', 'lucas@example.com')->sole();
        $this->assertFalse($lucas->isOwner());

        // O dono não tira o próprio acesso nem se apaga.
        $this->patch(route('admin.users.update', $this->owner), ['role' => 'staff'])->assertSessionHasErrors();
        $this->delete(route('admin.users.destroy', $this->owner))->assertStatus(422);

        $this->patch(route('admin.users.update', $lucas), ['role' => 'staff', 'password' => 'outra-senha-9'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('outra-senha-9', $lucas->fresh()->password));

        $this->actingAs($lucas = $lucas->fresh());
        $this->put(route('admin.account.update'), ['name' => 'Lucas', 'email' => 'lucas@example.com', 'current_password' => 'errada', 'password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('admin.account.update'), ['name' => 'Lucas S.', 'email' => 'lucas@example.com', 'current_password' => 'outra-senha-9', 'password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nova-senha-123', $lucas->fresh()->password));
        $this->assertSame('Lucas S.', $lucas->fresh()->name);

        $this->actingAs($this->owner)->delete(route('admin.users.destroy', $lucas))->assertRedirect();
        $this->assertModelMissing($lucas);
    }

    // 7. Fotos de antes e depois

    public function test_photos_are_uploaded_deleted_and_published_to_the_gallery(): void
    {
        Storage::fake('public');
        $a = $this->appointment(status: StatusAgendamento::Completed);
        $png = fn (string $name) => UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/icone-app-192.png')));
        $this->actingAs($this->owner);

        $this->post(route('admin.appointments.photos.store', $a), ['kind' => 'before', 'photos' => [$png('a.png'), $png('b.png')]])->assertSessionHasNoErrors();
        $this->post(route('admin.appointments.photos.store', $a), ['kind' => 'after', 'photos' => [$png('c.png')]])->assertSessionHasNoErrors();
        $this->post(route('admin.appointments.photos.store', $a), ['kind' => 'after', 'photos' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('photos.0');

        $this->assertSame(3, $a->photos()->count());
        $before = $a->photos()->where('kind', 'before')->first();
        $after = $a->photos()->where('kind', 'after')->first();
        Storage::disk('public')->assertExists($before->path);
        $this->get(route('admin.appointments.show', $a))->assertSee('Fotos do atendimento')->assertSee('Publicar na galeria');

        $this->post(route('admin.appointments.photos.publish', $a), ['before' => $before->id, 'after' => $after->id])->assertSessionHasNoErrors()->assertRedirect();
        $item = ItemGaleria::sole();
        $this->assertSame('Lavação simples · Onix', $item->title);
        Storage::disk('public')->assertExists($item->after_path);

        // Apagar a foto do atendimento não mexe na galeria.
        $this->delete(route('admin.appointments.photos.destroy', [$a, $after]))->assertRedirect();
        Storage::disk('public')->assertMissing($after->path);
        Storage::disk('public')->assertExists($item->after_path);
        $this->assertSame(2, FotoAgendamento::count());
    }

    // 8. Anotações no cliente

    public function test_customer_notes_show_up_where_the_team_works(): void
    {
        $a = $this->appointment();
        $this->actingAs($this->staff());

        $this->patch(route('admin.customers.notes', $a->customer), ['notes' => 'Prefere sem pretinho no pneu'])->assertSessionHasNoErrors();

        $this->get(route('admin.appointments.show', $a))->assertSee('Prefere sem pretinho no pneu');
        $this->get(route('admin.dashboard'))->assertSee('Prefere sem pretinho no pneu');
        $this->get(route('admin.customers.show', $a->customer))->assertSee('Prefere sem pretinho no pneu');
        $this->get(route('booking.show', $a))->assertDontSee('Prefere sem pretinho no pneu');
    }

    // 9. Despesas e lucro

    public function test_expenses_give_the_month_profit(): void
    {
        $this->appointment('2026-12-05 10:00', StatusAgendamento::Completed);
        $this->actingAs($this->owner);

        $this->post(route('admin.expenses.store'), ['description' => 'Shampoo', 'category' => 'products', 'amount' => '25,50', 'spent_on' => '2026-12-03'])->assertSessionHasNoErrors();
        $this->post(route('admin.expenses.store'), ['description' => 'Antigo', 'category' => 'other', 'amount' => '999', 'spent_on' => '2026-11-03']);
        $this->post(route('admin.expenses.store'), ['description' => 'Errado', 'category' => 'products', 'amount' => 'abc', 'spent_on' => '2026-12-03'])->assertSessionHasErrors('amount');

        $this->get(route('admin.expenses.index'))->assertOk()
            ->assertSee('R$ 80,00')->assertSee('R$ 25,50')->assertSee('R$ 54,50')->assertDontSee('Antigo');
        $this->get(route('admin.insights'))->assertSee('Lucro do mês')->assertSee('R$ 54,50');
        $this->get(route('admin.expenses.index', ['mes' => '2026-11']))->assertSee('Antigo')->assertSee('Prejuízo');

        $this->delete(route('admin.expenses.destroy', Despesa::where('description', 'Shampoo')->sole()))->assertRedirect();
        $this->assertSame(1, Despesa::count());
    }

    // 10. Planilhas

    public function test_exports_open_in_excel_with_accents_and_commas(): void
    {
        $a = $this->appointment('2026-12-05 10:00', StatusAgendamento::Completed, ['notes' => '=HYPERLINK("x")']);
        Despesa::create(['description' => 'Água', 'category' => 'bills', 'amount_cents' => 12345, 'spent_on' => '2026-12-02']);
        $this->actingAs($this->owner);

        $csv = $this->get(route('admin.export.appointments', ['de' => '2026-12-01', 'ate' => '2026-12-31']))->assertOk()->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFNº;Data;Hora;Status", $csv);
        $this->assertStringContainsString($a->number.';05/12/2026;10:00;Concluído;"Paula Souza"', $csv);
        $this->assertStringContainsString(';80,00;', $csv);

        $customers = $this->get(route('admin.export.customers'))->streamedContent();
        $this->assertStringContainsString('"\'=HYPERLINK(""x"")"', $customers);

        $expenses = $this->get(route('admin.export.expenses', ['de' => '2026-12-01', 'ate' => '2026-12-31']))->streamedContent();
        $this->assertStringContainsString('02/12/2026;Água;"Água, luz e internet";123,45', $expenses);
    }

    // --- Celular: contador de pendentes e aviso de novidades -----------------------

    public function test_pending_badge_and_pulse_tell_when_the_schedule_changes(): void
    {
        $this->actingAs($this->owner);
        $this->appointment('2026-12-14 10:00', StatusAgendamento::Pending);
        $this->appointment('2026-12-14 14:00', StatusAgendamento::Confirmed, ['phone' => '48999990002']);

        $page = $this->get(route('admin.dashboard'))->assertOk()->assertSee('data-pending-badge', false)->assertSee('name="admin-pulse"', false);
        preg_match('/data-sig="(\w+)" data-since="(\d+)"/', $page->getContent(), $m);
        [, $sig, $since] = $m;

        // Nada mudou
        $this->getJson(route('admin.pulse', ['desde' => $since]))->assertOk()->assertJson(['sig' => $sig, 'pending' => 1, 'new' => 0]);

        // Chega um agendamento novo pelo site
        $this->appointment('2026-12-15 09:00', StatusAgendamento::Pending, ['phone' => '48999990003']);
        $pulse = $this->getJson(route('admin.pulse', ['desde' => $since]))->assertOk()->assertJson(['pending' => 2, 'new' => 1]);
        $this->assertNotSame($sig, $pulse->json('sig'));

        // Telas que não são "ao vivo" não consultam o pulso
        $this->get(route('admin.customers.index'))->assertOk()->assertDontSee('name="admin-pulse"', false);

        auth()->logout();
        $this->getJson(route('admin.pulse'))->assertUnauthorized();
    }
}