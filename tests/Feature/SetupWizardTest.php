<?php

namespace Tests\Feature;

use App\Enums\BusinessCategory;
use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SetupWizardTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, string> */
    private function validInput(): array
    {
        return [
            'business_name' => 'Himal Pharmacy',
            'pan' => '301234567',
            'vat_registered' => '1',
            'address' => 'Lakeside, Pokhara',
            'category' => 'pharmacy',
            'owner_name' => 'Sita Gurung',
            'email' => 'sita@example.com',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ];
    }

    private function installedUser(): User
    {
        $business = Business::create(['name' => 'Chiya Ghar', 'pan' => '123456789', 'category' => 'tea_shop']);

        return User::factory()->create(['business_id' => $business->id]);
    }

    public function test_every_page_leads_to_setup_before_installation(): void
    {
        $this->get('/')->assertRedirect(route('setup.show'));
        $this->get('/login')->assertRedirect(route('setup.show'));
        $this->get('/setup')->assertOk()->assertSee('Set up your business')->assertSee('औषधि पसल');
    }

    public function test_completing_setup_creates_the_business_and_logs_the_owner_in(): void
    {
        $this->post('/setup', $this->validInput())->assertRedirect(route('dashboard'));

        $business = Business::sole();
        $this->assertSame(['Himal Pharmacy', '301234567', BusinessCategory::Pharmacy, true],
            [$business->name, $business->pan, $business->category, $business->vat_registered]);
        $owner = User::sole();
        $this->assertSame($business->id, $owner->business_id);
        $this->assertAuthenticatedAs($owner);
        $this->assertDatabaseHas('audit_logs', ['action' => 'business.created', 'subject_id' => $business->id]);
    }

    public function test_dashboard_shows_tools_for_the_chosen_category(): void
    {
        $this->post('/setup', $this->validInput());

        $this->get('/')->assertOk()
            ->assertSee('Himal Pharmacy')
            ->assertSee('Batch and expiry tracking')
            ->assertDontSee('Table orders');
    }

    /** @return array<string, array{string, string}> */
    public static function invalidInput(): array
    {
        return [
            'short PAN' => ['pan', '12345'],
            'non-numeric PAN' => ['pan', '12345678a'],
            'unknown category' => ['category', 'casino'],
            'weak password' => ['password', 'short'],
            'missing name' => ['business_name', ''],
        ];
    }

    #[DataProvider('invalidInput')]
    public function test_invalid_input_is_rejected(string $field, string $value): void
    {
        $this->post('/setup', [$field => $value] + $this->validInput())->assertSessionHasErrors($field);

        $this->assertDatabaseCount('businesses', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_setup_is_closed_once_installed(): void
    {
        $this->installedUser();

        $this->get('/setup')->assertRedirect(route('dashboard'));
        $this->post('/setup', $this->validInput())->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('businesses', 1);
        $this->assertDatabaseMissing('users', ['email' => 'sita@example.com']);
        $this->assertGuest();
    }

    public function test_dashboard_requires_login(): void
    {
        $user = $this->installedUser();

        $this->get('/')->assertRedirect(route('login'));
        $this->actingAs($user)->get('/')->assertOk()->assertSee('Chiya Ghar')->assertSee('One-tap quick sale');
    }

    public function test_login_and_logout(): void
    {
        $user = $this->installedUser();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
