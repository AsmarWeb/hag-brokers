<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\MarineBoardInquiry;
use App\Models\MarineCargoListing;
use App\Models\MarineVesselListing;
use App\Models\Port;
use App\Models\Role;
use App\Models\User;
use App\Mail\QuotationAlertMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class QuickRfqTest extends TestCase
{
    use RefreshDatabase;

    private function port(string $name): Port
    {
        return Port::create(['name' => $name, 'country_code' => 'AE', 'is_active' => true]);
    }

    private function cargo(): MarineCargoListing
    {
        $origin = $this->port('Jebel Ali');
        $destination = $this->port('Umm Qasr');

        return MarineCargoListing::create([
            'public_reference' => 'CG-'.Str::upper(Str::random(10)),
            'company_name' => 'Private Cargo Owner LLC',
            'contact_name' => 'Private Contact',
            'email' => 'private-cargo@example.test',
            'phone' => '+971500000001',
            'cargo_type' => 'dry_bulk',
            'description' => 'Private cargo details for HAG review only.',
            'public_description' => 'Dry bulk cargo available from Jebel Ali to Umm Qasr.',
            'quantity' => 2500,
            'loading_port_id' => $origin->id,
            'discharging_port_id' => $destination->id,
            'laycan_from' => now('Asia/Dubai')->addDays(7)->toDateString(),
            'laycan_to' => now('Asia/Dubai')->addDays(12)->toDateString(),
            'status' => 'published',
            'published_at' => now(),
            'terms_accepted_at' => now(),
        ]);
    }

    private function vessel(): MarineVesselListing
    {
        $port = $this->port('Fujairah');

        return MarineVesselListing::create([
            'public_reference' => 'VS-'.Str::upper(Str::random(10)),
            'company_name' => 'Private Vessel Operator LLC',
            'contact_name' => 'Private Operator',
            'email' => 'private-vessel@example.test',
            'phone' => '+971500000002',
            'vessel_type' => 'bulk',
            'dwt_capacity' => 32000,
            'current_port_id' => $port->id,
            'open_date' => now('Asia/Dubai')->addDays(5)->toDateString(),
            'preferred_trading_area' => 'Arabian Gulf and Iraq',
            'status' => 'published',
            'published_at' => now(),
            'terms_accepted_at' => now(),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        $origin = $this->port('RFQ Origin');
        $destination = $this->port('RFQ Destination');

        return array_replace([
            'request_key' => (string) Str::uuid(),
            'origin_port_id' => $origin->id,
            'destination_port_id' => $destination->id,
            'request_type' => 'bulk_cargo',
            'name' => 'Quick RFQ Contact',
            'company_name' => 'Quick RFQ Trading LLC',
            'email' => 'rfq@example.test',
            'phone' => '+971501234567',
            'cargo_type' => 'dry_bulk',
            'quantity' => '1200.500',
            'quantity_unit' => 'MT',
            'notes' => 'We need a freight option for a bulk cargo shipment with flexible dates.',
            'terms_accepted' => '1',
        ], $overrides);
    }

    public function test_guest_can_open_quick_rfq_without_an_account(): void
    {
        $this->get(route('quick-rfq.create'))
            ->assertOk()
            ->assertSee(__('quick_rfq.title'))
            ->assertSee('name="request_type"', false)
            ->assertSee('name="terms_accepted"', false);
    }

    public function test_general_quick_rfq_is_saved_in_the_existing_crm_as_a_new_lead(): void
    {
        $this->post(route('quick-rfq.store'), $this->payload(['email' => null]))
            ->assertRedirect(route('quick-rfq.create'))
            ->assertSessionHas('quick_rfq_success');

        $lead = Lead::sole();
        $this->assertSame('quick_rfq', $lead->source);
        $this->assertSame('new', $lead->status);
        $this->assertSame('Quick RFQ Trading LLC', $lead->company_name);
        $this->assertSame('Quick RFQ Contact', $lead->contact_person);
        $this->assertNull($lead->email);
        $this->assertStringContainsString('Request Type: bulk_cargo', $lead->notes);
        $this->assertStringContainsString('Estimated Quantity: 1200.500 MT', $lead->notes);
        $this->assertDatabaseCount('marine_board_inquiries', 0);
    }

    public function test_general_quick_rfq_creates_an_admin_notification(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $admin->addRole(Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']));

        $this->post(route('quick-rfq.store'), $this->payload())
            ->assertRedirect(route('quick-rfq.create'));

        $notification = $admin->notifications()->latest()->firstOrFail();
        $this->assertSame('quick_rfq.received', $notification->data['type']);
        $this->assertStringContainsString('admin/leads/', $notification->data['url']);
    }

    public function test_quick_rfq_email_alert_can_be_enabled_without_changing_default_configuration(): void
    {
        Mail::fake();
        config()->set('quick_rfq.email_enabled', true);

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $admin->addRole(Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']));

        $this->post(route('quick-rfq.store'), $this->payload())
            ->assertRedirect(route('quick-rfq.create'));

        Mail::assertQueued(QuotationAlertMail::class, 1);
    }

    public function test_quick_rfq_from_a_cargo_card_creates_an_inquiry_linked_to_that_cargo(): void
    {
        $cargo = $this->cargo();
        $url = route('quick-rfq.board.create', ['kind' => 'cargo', 'reference' => $cargo->public_reference]);

        $this->get($url)->assertOk()->assertSee($cargo->public_reference);

        $this->post(route('quick-rfq.store'), $this->payload([
            'board_kind' => 'cargo',
            'board_reference' => $cargo->public_reference,
        ]))->assertRedirect(route('maritime-board.index', ['tab' => 'cargoes']));

        $inquiry = MarineBoardInquiry::sole();
        $this->assertSame($cargo->id, $inquiry->cargo_listing_id);
        $this->assertNull($inquiry->vessel_listing_id);
        $this->assertSame('new', $inquiry->status);
        $this->assertStringContainsString($cargo->public_reference, $inquiry->message);
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_quick_rfq_from_an_open_vessel_card_creates_an_inquiry_linked_to_that_vessel(): void
    {
        $vessel = $this->vessel();

        $this->get(route('quick-rfq.board.create', ['kind' => 'vessel', 'reference' => $vessel->public_reference]))
            ->assertOk()
            ->assertSee($vessel->public_reference)
            ->assertSee('name="board_kind"', false);

        $this->post(route('quick-rfq.store'), $this->payload([
            'board_kind' => 'vessel',
            'board_reference' => $vessel->public_reference,
            'request_type' => 'vessel_chartering',
            'cargo_type' => null,
            'vessel_type' => 'bulk',
        ]))->assertRedirect(route('maritime-board.index', ['tab' => 'vessels']));

        $inquiry = MarineBoardInquiry::sole();
        $this->assertNull($inquiry->cargo_listing_id);
        $this->assertSame($vessel->id, $inquiry->vessel_listing_id);
        $this->assertStringContainsString($vessel->public_reference, $inquiry->message);
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_board_cards_link_to_the_unified_quick_rfq_form(): void
    {
        $cargo = $this->cargo();
        $vessel = $this->vessel();

        $this->get(route('maritime-board.index'))
            ->assertOk()
            ->assertSee(route('quick-rfq.board.create', ['kind' => 'cargo', 'reference' => $cargo->public_reference]), false);

        $this->get(route('maritime-board.index', ['tab' => 'vessels']))
            ->assertOk()
            ->assertSee(route('quick-rfq.board.create', ['kind' => 'vessel', 'reference' => $vessel->public_reference]), false);
    }

    public function test_closed_or_expired_board_listings_cannot_receive_quick_rfq_inquiries(): void
    {
        $cargo = $this->cargo();
        $cargo->update(['status' => 'closed', 'closed_at' => now()]);

        $this->get(route('quick-rfq.board.create', ['kind' => 'cargo', 'reference' => $cargo->public_reference]))
            ->assertNotFound();

        $this->post(route('quick-rfq.store'), $this->payload([
            'board_kind' => 'cargo',
            'board_reference' => $cargo->public_reference,
        ]))->assertNotFound();

        $this->assertDatabaseCount('marine_board_inquiries', 0);
    }

    public function test_quick_rfq_requires_terms_and_rejects_a_filled_honeypot(): void
    {
        $this->postJson(route('quick-rfq.store'), $this->payload(['terms_accepted' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('terms_accepted');

        $this->postJson(route('quick-rfq.store'), $this->payload(['website' => 'https://spam.example']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website');

        $this->assertDatabaseCount('leads', 0);
        $this->assertDatabaseCount('marine_board_inquiries', 0);
    }

    public function test_listing_linked_quick_rfq_requires_an_email_address(): void
    {
        $cargo = $this->cargo();

        $this->postJson(route('quick-rfq.store'), $this->payload([
            'board_kind' => 'cargo',
            'board_reference' => $cargo->public_reference,
            'email' => null,
        ]))->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('marine_board_inquiries', 0);
    }
}
