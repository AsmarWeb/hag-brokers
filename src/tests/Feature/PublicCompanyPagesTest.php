<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Role;
use App\Models\User;
use App\Notifications\AdminPlatformNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PublicCompanyPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_and_contact_pages_are_public_and_show_verified_company_contact_details(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee(__('public_pages.about.title'))
            ->assertSee(config('hag_company.legal_name.en'));

        $this->get(route('contact.show'))
            ->assertOk()
            ->assertSee(config('hag_company.email'))
            ->assertSee(config('hag_company.phone'))
            ->assertSee('name="privacy_accepted"', false)
            ->assertSee('name="website"', false);
    }

    public function test_contact_form_creates_a_private_crm_lead_and_notifies_administrators(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['email_verified_at' => now()]);
        $role = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Administrator']);
        $admin->addRole($role);

        $this->post(route('contact.store'), [
            'name' => 'Website Contact User',
            'company_name' => 'Contact Trading LLC',
            'email' => 'contact@example.test',
            'phone' => '+971501234567',
            'subject' => 'partnership',
            'message' => 'We would like to discuss a potential commercial partnership with HAG Brokers.',
            'privacy_accepted' => '1',
            'website' => '',
        ])->assertRedirect(route('contact.show'))->assertSessionHas('contact_success');

        $lead = Lead::sole();
        $this->assertSame('website', $lead->source);
        $this->assertSame('new', $lead->status);
        $this->assertSame('Contact Trading LLC', $lead->company_name);
        $this->assertSame('Website Contact User', $lead->contact_person);
        $this->assertStringContainsString('Website Contact Request | HAGC-', $lead->notes);
        $this->assertStringContainsString('Subject: partnership', $lead->notes);
        $this->assertStringContainsString('commercial partnership', $lead->notes);
        Notification::assertSentTo($admin, AdminPlatformNotification::class);
    }

    public function test_contact_form_requires_privacy_acceptance_and_rejects_honeypot_submissions(): void
    {
        $payload = [
            'name' => 'Website Contact User',
            'company_name' => null,
            'email' => 'contact@example.test',
            'phone' => null,
            'subject' => 'general',
            'message' => 'Please contact us with more details about your brokerage services.',
            'privacy_accepted' => '1',
            'website' => '',
        ];

        $this->postJson(route('contact.store'), array_replace($payload, ['privacy_accepted' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('privacy_accepted');

        $this->postJson(route('contact.store'), array_replace($payload, ['website' => 'bot submission']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website');

        $this->assertDatabaseCount('leads', 0);
    }
}
