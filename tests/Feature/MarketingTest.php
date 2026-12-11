<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\DeliveryZone;
use App\Models\GalleryItem;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarketingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-12-14 07:00'));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'vehicle_size' => 'small',
            'services' => [Service::factory()->duration(60)->create(['price_cents' => 5000])->id],
            'name' => 'Ana Lima',
            'phone' => '48999990000',
            'vehicle_model' => 'Onix',
            'date' => '2026-12-14',
            'time' => '10:00',
            'payment_method' => 'pix',
        ], $overrides);
    }

    // --- Pix -----------------------------------------------------------------

    public function test_confirmation_shows_pix_copy_paste_with_amount_when_key_is_set(): void
    {
        config(['business.pix.key' => 'fr@example.com', 'business.pix.city' => 'Florianopolis']);

        $this->post('/agendar', $this->payload())->assertSessionHasNoErrors();
        $appointment = Appointment::sole();

        $this->get(route('booking.show', $appointment))
            ->assertOk()
            ->assertSee('Copiar código Pix')
            ->assertSee('540550.00', false)
            ->assertSee('<svg', false);
    }

    public function test_pix_block_is_hidden_without_key_or_for_other_methods(): void
    {
        config(['business.pix.key' => null]);
        $this->post('/agendar', $this->payload())->assertSessionHasNoErrors();
        $this->get(route('booking.show', Appointment::sole()))->assertDontSee('Copiar código Pix');

        config(['business.pix.key' => 'fr@example.com']);
        $this->post('/agendar', $this->payload(['payment_method' => 'card', 'time' => '14:00']))->assertSessionHasNoErrors();
        $this->get(route('booking.show', Appointment::latest('id')->first()))->assertDontSee('Copiar código Pix');
    }

    // --- Leva e traz ------------------------------------------------------------

    public function test_pickup_adds_fee_buffer_and_address(): void
    {
        $zone = DeliveryZone::create(['name' => 'Centro', 'fee_cents' => 1500, 'active' => true]);

        $this->post('/agendar', $this->payload([
            'pickup' => '1',
            'delivery_zone_id' => $zone->id,
            'address' => 'Rua das Flores, 100',
        ]))->assertSessionHasNoErrors();

        $appointment = Appointment::sole();
        $this->assertTrue($appointment->pickup);
        $this->assertSame(6500, $appointment->total_cents);
        $this->assertSame(1500, $appointment->delivery_fee_cents);
        $this->assertSame(60 + config('business.pickup_buffer'), $appointment->duration_minutes);
        $this->assertStringContainsString('Leva e traz · Centro (R$ 15,00)', $appointment->whatsappMessage());
        $this->assertStringContainsString('Endereço: Rua das Flores, 100', $appointment->whatsappMessage());

        $this->get(route('booking.show', $appointment))->assertSee('Leva e traz · Centro')->assertSee('Rua das Flores, 100');
    }

    public function test_pickup_requires_zone_and_address(): void
    {
        $this->post('/agendar', $this->payload(['pickup' => '1']))
            ->assertSessionHasErrors([
                'delivery_zone_id' => 'Escolha o bairro para o leva e traz.',
                'address' => 'Informe o endereço para buscarmos o carro.',
            ]);
    }

    public function test_inactive_zone_is_rejected_and_hidden(): void
    {
        $zone = DeliveryZone::create(['name' => 'Longe', 'fee_cents' => 3000, 'active' => false]);

        $this->get('/')->assertDontSee('A gente busca e devolve');

        $this->post('/agendar', $this->payload(['pickup' => '1', 'delivery_zone_id' => $zone->id, 'address' => 'Rua X']))
            ->assertSessionHasErrors('delivery_zone_id');
        $this->assertSame(0, Appointment::count());
    }

    public function test_without_pickup_fee_and_address_requirement_are_ignored(): void
    {
        $zone = DeliveryZone::create(['name' => 'Centro', 'fee_cents' => 1500, 'active' => true]);

        $this->post('/agendar', $this->payload(['pickup' => '0', 'delivery_zone_id' => $zone->id]))->assertSessionHasNoErrors();

        $appointment = Appointment::sole();
        $this->assertFalse($appointment->pickup);
        $this->assertNull($appointment->delivery_zone_id);
        $this->assertSame(5000, $appointment->total_cents);
    }

    public function test_availability_accounts_for_pickup_buffer(): void
    {
        // Sábado fecha às 16h: 60 min de serviço + 30 de folga não cabem às 15:00.
        $service = Service::factory()->duration(60)->create();
        $query = ['date' => '2026-12-19', 'services' => [$service->id]];

        $slot = fn (array $q) => collect($this->getJson(route('availability', $q))->json('slots'))->firstWhere('time', '15:00');

        $this->assertTrue($slot($query)['available'] ?? false);
        $this->assertNull($slot($query + ['pickup' => 1]));
    }

    // --- Galeria e depoimentos ------------------------------------------------------

    public function test_admin_uploads_gallery_item_and_it_shows_on_home(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.gallery.store'), [
            'title' => 'Polimento Civic',
            'before' => UploadedFile::fake()->image('antes.jpg', 2400, 1800),
            'after' => UploadedFile::fake()->image('depois.png', 800, 600),
            'active' => '1',
        ])->assertRedirect(route('admin.gallery.index'))->assertSessionHasNoErrors();

        $item = GalleryItem::sole();
        Storage::disk('public')->assertExists([$item->before_path, $item->after_path]);
        $this->assertStringEndsWith('.jpg', $item->after_path);

        // Redimensionada para no máximo 1600px.
        [$w] = getimagesizefromstring(Storage::disk('public')->get($item->before_path));
        $this->assertSame(1600, $w);

        $this->get('/')->assertSee('Antes e depois')->assertSee('Polimento Civic');

        $this->delete(route('admin.gallery.destroy', $item))->assertRedirect();
        Storage::disk('public')->assertMissing($item->before_path);
    }

    public function test_gallery_rejects_non_images(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.gallery.store'), [
            'title' => 'X',
            'before' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
            'after' => UploadedFile::fake()->image('depois.jpg'),
        ])->assertSessionHasErrors('before');

        $this->assertSame(0, GalleryItem::count());
    }

    public function test_reviews_crud_and_home_section(): void
    {
        config(['business.google_url' => null]);
        Review::query()->delete(); // começa sem as avaliações iniciais da migration
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertDontSee('Quem já cuidou do carro');

        $this->post(route('admin.reviews.store'), [
            'author' => 'Carlos P.',
            'rating' => 5,
            'body' => 'Carro ficou novo, atendimento excelente!',
            'source' => 'google',
            'active' => '1',
        ])->assertRedirect(route('admin.reviews.index'));

        $this->get('/')->assertSee('Quem já cuidou do carro')->assertSee('Carro ficou novo');

        $review = Review::sole();
        $this->put(route('admin.reviews.update', $review), [
            'author' => 'Carlos P.', 'rating' => 4, 'body' => 'Ótimo', 'source' => 'instagram',
        ])->assertRedirect();
        $this->assertFalse($review->fresh()->active);
        $this->assertSame('Ótimo', $review->fresh()->body);
        $this->get('/')->assertDontSee('“Ótimo”', false);
    }

    public function test_admin_zone_crud_and_review_request_button(): void
    {
        config(['business.google_review_url' => 'https://g.page/r/abc/review']);
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.zones.store'), ['name' => 'Kobrasol', 'fee' => '12,50', 'active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1250, DeliveryZone::sole()->fee_cents);
        $this->get(route('admin.zones.index'))->assertOk()->assertSee('Kobrasol');
        $this->get('/')->assertSee('A gente busca e devolve');

        $this->post('/agendar', $this->payload())->assertSessionHasNoErrors();
        $appointment = Appointment::sole();

        $this->get(route('admin.appointments.show', $appointment))->assertDontSee('Pedir avaliação no Google');
        $appointment->update(['status' => AppointmentStatus::Completed]);
        $this->get(route('admin.appointments.show', $appointment))
            ->assertSee('Pedir avaliação no Google')
            ->assertSee(rawurlencode('https://g.page/r/abc/review'), false);

        foreach (['admin.gallery.index', 'admin.gallery.create', 'admin.reviews.index', 'admin.reviews.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    // --- Avaliações do Google ---------------------------------------------------

    private function fakeGoogle(int $status = 200): void
    {
        config(['services.google_places.key' => 'test-key', 'business.google_place_id' => 'ChIJtest']);
        Http::fake(['places.googleapis.com/*' => Http::response($status === 200 ? [
            'rating' => 4.9,
            'userRatingCount' => 37,
            'googleMapsUri' => 'https://maps.google.com/?cid=123',
            'reviews' => [[
                'rating' => 5,
                'relativePublishTimeDescription' => 'há 2 semanas',
                'text' => ['text' => 'Serviço impecável, carro saiu brilhando!'],
                'authorAttribution' => ['displayName' => 'Bruno Martins', 'uri' => 'https://www.google.com/maps/contrib/1', 'photoUri' => 'https://lh3.googleusercontent.com/a/x'],
            ]],
        ] : ['error' => ['message' => 'API key not valid']], $status)]);
    }

    public function test_home_shows_real_google_reviews_and_caches_them(): void
    {
        $this->fakeGoogle();

        $this->get('/')
            ->assertSee('Serviço impecável, carro saiu brilhando!')
            ->assertSee('Bruno Martins')
            ->assertSee('37 avaliações no Google')
            ->assertSee('4,9')
            ->assertSee('writereview?placeid=ChIJtest', false);

        $this->get('/')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('X-Goog-Api-Key', 'test-key') && str_contains($r->url(), 'places/ChIJtest'));
    }

    public function test_google_failure_does_not_break_home(): void
    {
        $this->fakeGoogle(403);

        $this->get('/')->assertOk()->assertDontSee('avaliações no Google');
    }

    public function test_google_reviews_disabled_without_key(): void
    {
        config(['services.google_places.key' => null]);
        Http::fake();

        $this->get('/')->assertOk();
        Http::assertNothingSent();
    }

    // --- Datas -------------------------------------------------------------------

    public function test_cannot_book_past_or_beyond_limit(): void
    {
        $this->post('/agendar', $this->payload(['date' => '2025-12-15']))->assertSessionHasErrors(['date' => 'Escolha uma data a partir de hoje.']);

        $tooFar = today()->addDays(config('business.max_days_ahead') + 1)->toDateString();
        $this->post('/agendar', $this->payload(['date' => $tooFar]))->assertSessionHasErrors('date');

        $this->assertSame(0, Appointment::count());
    }
}
