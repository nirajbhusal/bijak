<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Document;
use App\Models\Item;
use App\Models\Party;
use App\Models\User;
use App\Services\DocumentIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListsRolesAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Namaste Cafe', 'pan' => '123456789', 'category' => 'cafe', 'vat_registered' => true, 'address' => 'Lalitpur']);
        $this->owner = User::factory()->create(['business_id' => $business->id]);
        $this->cashier = User::factory()->create(['business_id' => $business->id]);
        $this->cashier->forceFill(['role' => User::CASHIER])->save();
    }

    private function bill(array $extra = []): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, $extra + ['lines' => [['description' => 'Tea', 'quantity' => '1', 'rate' => '100.00']]]);
    }

    public function test_saved_items_can_be_added_changed_and_removed_and_reach_the_bill_form(): void
    {
        $this->actingAs($this->owner)->post(route('items.store'), ['name' => 'Masala tea', 'code' => '8901', 'unit' => 'cup', 'price' => '80', 'tax_category' => 'taxable'])->assertRedirect();
        $this->post(route('items.store'), ['name' => 'Masala tea', 'price' => '90', 'tax_category' => 'taxable'])->assertSessionHasErrors('name');
        $this->post(route('items.store'), ['name' => 'Coffee', 'code' => '8901', 'price' => '90', 'tax_category' => 'taxable'])->assertSessionHasErrors('code');

        $item = Item::sole();
        $this->get(route('bills.create'))->assertOk()->assertSee('Masala tea')->assertSee('8901');
        $this->put(route('items.update', $item), ['name' => 'Masala tea', 'code' => '8901', 'price' => '85.50', 'tax_category' => 'taxable'])->assertSessionHasNoErrors();
        $this->assertSame('85.50', $item->fresh()->price);

        $this->delete(route('items.destroy', $item))->assertRedirect();
        $this->assertFalse($item->fresh()->active);
        $this->get(route('items.index'))->assertDontSee('Masala tea');
        $this->get(route('bills.create'))->assertDontSee('8901');
    }

    public function test_stock_falls_on_a_sale_rises_on_a_return_and_can_be_received_or_corrected(): void
    {
        $item = Item::create(['business_id' => $this->owner->business_id, 'name' => 'Cake', 'price' => '240', 'tax_category' => 'taxable']);
        $onHand = fn (): string => (string) $item->stockMovements()->sum('quantity');

        $this->actingAs($this->cashier)->post(route('items.stock', $item), ['quantity' => '10', 'note' => 'Opening'])->assertSessionHasNoErrors();
        $this->post(route('items.stock', $item), ['quantity' => '0'])->assertSessionHasErrorsIn('stock', 'quantity');
        $this->post(route('bills.store'), ['payment_mode' => 'cash', 'lines' => [
            ['description' => ' cake ', 'quantity' => '3', 'rate' => '240', 'tax_category' => 'taxable'],
            ['description' => 'Something unsaved', 'quantity' => '5', 'rate' => '10', 'tax_category' => 'taxable'],
        ]])->assertRedirect();
        $this->assertSame('7.000', $onHand());

        $bill = Document::sole();
        $this->post(route('credit-notes.store', $bill), ['reason' => 'Stale', 'quantities' => [$bill->lines[0]->id => '1']])->assertSessionHasNoErrors();
        $this->assertSame('8.000', $onHand());
        $this->post(route('items.stock', $item), ['quantity' => '-0.5', 'note' => 'Broken'])->assertSessionHasNoErrors();
        $this->assertSame('7.500', $onHand());
        $this->get(route('items.index'))->assertOk()->assertSee('7.5');

        $this->expectExceptionMessage('bijak:');
        DB::table('stock_movements')->where('item_id', $item->id)->update(['quantity' => '99']);
    }

    public function test_saved_customers_can_be_added_and_removed_without_touching_old_bills(): void
    {
        $this->actingAs($this->owner)->post(route('customers.store'), ['name' => 'Ram Traders', 'pan' => '987654321', 'address' => 'Butwal'])->assertRedirect();
        $this->post(route('customers.store'), ['name' => 'Sita', 'pan' => '12'])->assertSessionHasErrors('pan');
        $customer = Party::sole();
        $this->get(route('bills.create'))->assertSee('Ram Traders');

        $this->delete(route('customers.destroy', $customer));
        $this->get(route('customers.index'))->assertDontSee('Ram Traders');
        $this->assertDatabaseHas('parties', ['id' => $customer->id, 'is_customer' => false]);
    }

    public function test_a_cashier_can_bill_but_cannot_do_owner_only_things(): void
    {
        $bill = $this->bill();
        $this->actingAs($this->cashier)->get(route('dashboard'))->assertOk()->assertDontSee('Backups')->assertDontSee('Users');
        $this->get(route('bills.create'))->assertOk();
        $this->get(route('bills.show', $bill))->assertOk()->assertDontSee('Cancel bill');

        $this->get(route('bills.cancel.create', $bill))->assertForbidden();
        $this->post(route('bills.cancel.store', $bill), ['reason' => 'x'])->assertForbidden();
        $this->get(route('backups.index'))->assertForbidden();
        $this->get(route('reports.activity'))->assertForbidden();
        $this->get(route('users.index'))->assertForbidden();
        $this->put(route('settings.update'), ['address' => 'X', 'print_layout' => 'a4'])->assertForbidden();
        $this->post(route('users.store'), ['name' => 'Me', 'email' => 'me@example.com', 'password' => 'password123', 'role' => 'owner'])->assertForbidden();
        $this->assertNull($bill->fresh()->cancelled_at);
    }

    public function test_the_owner_manages_users_and_a_switched_off_user_cannot_log_in(): void
    {
        $this->actingAs($this->owner)->post(route('users.store'), ['name' => 'Hari', 'email' => 'hari@example.com', 'password' => 'secret-pass', 'role' => 'cashier'])->assertSessionHasNoErrors();
        $hari = User::query()->where('email', 'hari@example.com')->sole();
        $this->assertSame([User::CASHIER, $this->owner->business_id], [$hari->role, $hari->business_id]);
        $this->post(route('users.store'), ['name' => 'Hari', 'email' => 'hari@example.com', 'password' => 'secret-pass', 'role' => 'cashier'])->assertSessionHasErrors('email');

        $this->put(route('users.update', $hari), ['role' => 'cashier', 'active' => '0'])->assertSessionHasNoErrors();
        $this->put(route('users.update', $this->owner), ['role' => 'cashier', 'active' => '1'])->assertSessionHasErrors('users');
        $this->put(route('users.update', $this->owner), ['role' => 'owner', 'active' => '0'])->assertSessionHasErrors('users');
        $this->assertTrue($this->owner->fresh()->isOwner());

        $this->post(route('logout'));
        $this->post(route('login'), ['email' => 'hari@example.com', 'password' => 'secret-pass'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_another_business_cannot_change_these_users_or_lists(): void
    {
        $item = Item::create(['business_id' => $this->owner->business_id, 'name' => 'Tea', 'price' => '10']);
        $stranger = User::factory()->create(['business_id' => Business::create(['name' => 'Other', 'pan' => '111111111', 'category' => 'cafe'])->id]);

        $this->actingAs($stranger)->put(route('users.update', $this->cashier), ['role' => 'owner', 'active' => '1'])->assertNotFound();
        $this->put(route('items.update', $item), ['name' => 'X', 'price' => '1', 'tax_category' => 'exempt'])->assertNotFound();
        $this->delete(route('items.destroy', $item))->assertNotFound();
        $this->get(route('items.index'))->assertDontSee('Tea');
    }

    public function test_the_screens_switch_to_nepali_and_back(): void
    {
        $this->actingAs($this->owner)->get(route('dashboard'))->assertSee('Sales today')->assertSee('नेपाली');
        $this->post(route('language'), ['locale' => 'ne'])->assertRedirect();
        $this->get(route('dashboard'))->assertSee('आजको बिक्री')->assertSee('करकट्टी प्रमाणपत्र')->assertDontSee('Sales today')->assertSee('lang="ne"', false);
        $this->get(route('bills.create'))->assertSee('बिल जारी गर्नुहोस्')->assertSee('भ्याट १३%');
        $this->get(route('items.index'))->assertSee('सामान थप्नुहोस्')->assertSee('मौज्दात')->assertDontSee('Add an item');
        $this->get(route('tds.create'))->assertSee('सेवा शुल्क (पाउने भ्याटमा दर्ता)')->assertSee('प्रमाणपत्र जारी गर्नुहोस्');
        $this->get(route('payments.index', ['direction' => 'made']))->assertSee('अहिलेसम्म भुक्तानी गरिएको छैन।');
        $this->post(route('customers.store'), ['name' => 'Sita Traders'])->assertSessionHas('status', 'ग्राहक सेभ भयो।');
        $this->post(route('language'), ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->post(route('language'), ['locale' => 'en']);
        $this->get(route('dashboard'))->assertSee('Sales today');
    }

    public function test_settings_change_the_address_phone_and_bill_paper(): void
    {
        $this->actingAs($this->owner)->put(route('settings.update'), ['address' => 'Jhamsikhel, Lalitpur', 'phone' => '01-5550000', 'print_layout' => '80mm'])->assertSessionHasNoErrors();
        $this->put(route('settings.update'), ['address' => 'X', 'print_layout' => 'poster'])->assertSessionHasErrors('print_layout');

        $this->get(route('bills.show', $this->bill()))->assertOk()->assertSee('01-5550000')->assertSee('size: 80mm auto', false);
        $this->assertSame('Namaste Cafe', $this->owner->business->fresh()->name);
    }

    public function test_a_digital_payment_is_kept_with_its_transaction_number_and_vat_refund_figure(): void
    {
        $this->actingAs($this->owner)->post(route('bills.store'), [
            'payment_mode' => 'wallet', 'payment_reference' => 'ESW-7781', 'payer_id' => '9800000000',
            'lines' => [['description' => 'Cake', 'quantity' => '1', 'rate' => '1000', 'tax_category' => 'taxable']],
        ])->assertRedirect();
        $this->post(route('bills.store'), [
            'payment_mode' => 'cash', 'payment_reference' => 'IGNORED',
            'lines' => [['description' => 'Tea', 'quantity' => '1', 'rate' => '100', 'tax_category' => 'taxable']],
        ])->assertRedirect();

        [$digital, $cash] = Document::query()->orderBy('id')->get()->all();
        $this->assertSame(['ESW-7781', '9800000000', '13.00'], [$digital->payment_reference, $digital->payer_id, $digital->vat_refund_amount]);
        $this->assertSame([null, '0.00'], [$cash->payment_reference, $cash->vat_refund_amount]);

        $this->get(route('bills.show', $digital))->assertSee('Txn ESW-7781');
        $this->get(route('reports.digital-payments'))->assertOk()->assertSee('ESW-7781')->assertDontSee('IGNORED');
        $csv = $this->get(route('reports.digital-payments', ['format' => 'csv']))->streamedContent();
        $this->assertStringContainsString('1130.00,130.00,13.00,9800000000,ESW-7781', $csv);
        $this->assertStringContainsString('13.00,ESW-7781', $this->get(route('reports.sales-register', ['format' => 'csv']))->streamedContent());
    }
}
