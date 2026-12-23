<?php

namespace Tests\Feature;

use App\Console\Commands\SeedDemo;
use App\Enums\DocumentType;
use App\Models\Business;
use App\Models\Document;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_command_creates_a_working_demo_login_with_sample_data(): void
    {
        $this->artisan('bijak:demo')->assertSuccessful();

        $this->assertSame(6, Document::where('type', DocumentType::Invoice)->count());
        $this->assertSame(1, Document::where('type', DocumentType::CreditNote)->count());
        $this->post(route('login'), ['email' => SeedDemo::EMAIL, 'password' => SeedDemo::PASSWORD])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Namaste Cafe (Demo)');
    }

    public function test_demo_command_refuses_to_touch_an_existing_business(): void
    {
        Business::create(['name' => 'Real Shop', 'pan' => '123456789', 'category' => 'retail']);

        $this->artisan('bijak:demo')->assertFailed();

        $this->assertSame(1, Business::count());
        $this->assertDatabaseMissing('users', ['email' => SeedDemo::EMAIL]);
    }

    public function test_demo_login_details_show_only_in_demo_mode(): void
    {
        $this->artisan('bijak:demo');

        $this->get(route('login'))->assertOk()->assertDontSee(SeedDemo::PASSWORD);

        config(['app.demo' => true]);
        $this->get(route('login'))->assertOk()->assertSee(SeedDemo::EMAIL)->assertSee(SeedDemo::PASSWORD);
    }

    public function test_reset_is_refused_outside_demo_mode(): void
    {
        Business::create(['name' => 'Real Shop', 'pan' => '123456789', 'category' => 'retail']);

        $this->artisan('bijak:demo --reset')->assertFailed();

        $this->assertDatabaseHas('businesses', ['name' => 'Real Shop']);
    }
}
