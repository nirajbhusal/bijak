<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BillScreenTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->ownerOf(['name' => 'Chiya Ghar', 'pan' => '123456789', 'category' => 'tea_shop']);
    }

    /** @param array<string, mixed> $business */
    private function ownerOf(array $business): User
    {
        return User::factory()->create(['business_id' => Business::create($business)->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function billInput(array $overrides = []): array
    {
        return $overrides + [
            'buyer_name' => 'Hari',
            'payment_mode' => 'cash',
            'lines' => [
                ['description' => 'Milk tea', 'quantity' => '4', 'rate' => '25.00', 'discount' => '', 'tax_category' => 'taxable'],
                ['description' => 'Bread', 'quantity' => '1', 'rate' => '50', 'discount' => '5', 'tax_category' => 'exempt'],
            ],
        ];
    }

    public function test_bill_pages_require_login(): void
    {
        $this->get(route('bills.create'))->assertRedirect(route('login'));
        $this->post(route('bills.store'), $this->billInput())->assertRedirect(route('login'));
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_issuing_a_bill_stores_it_and_shows_it(): void
    {
        $response = $this->actingAs($this->owner)->post(route('bills.store'), $this->billInput());

        $bill = Document::sole();
        $response->assertRedirect(route('bills.show', $bill));
        $this->assertSame(
            [1, 'Hari', '100.00', '45.00', '13.00', '158.00', $this->owner->id, 'pending'],
            [$bill->number, $bill->buyer_name, $bill->taxable_amount, $bill->exempt_amount, $bill->vat_amount, $bill->total_amount, $bill->issued_by, $bill->sync_status],
        );
        $this->assertSame(2, $bill->lines()->count());

        $this->get(route('bills.show', $bill))->assertOk()
            ->assertSeeInOrder(['Chiya Ghar', 'Tax Invoice', 'Milk tea', 'Bread', '158.00']);
        $this->get(route('bills.index'))->assertOk()->assertSee('Hari');
        $this->get(route('dashboard'))->assertOk()->assertSee('Rs 158.00');
    }

    public function test_a_business_without_vat_issues_a_plain_invoice_with_no_vat(): void
    {
        $owner = $this->ownerOf(['name' => 'Sano Pasal', 'pan' => '987654321', 'category' => 'kirana', 'vat_registered' => false]);

        $this->actingAs($owner)->post(route('bills.store'), $this->billInput());

        $bill = Document::sole();
        $this->assertSame(['0.00', '145.00'], [$bill->vat_amount, $bill->total_amount]);
        $this->get(route('bills.show', $bill))->assertOk()->assertDontSee('Tax Invoice')->assertSee('PAN No: 987654321');
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidBills(): array
    {
        $line = ['description' => 'Tea', 'quantity' => '1', 'rate' => '25', 'discount' => '', 'tax_category' => 'taxable'];

        return [
            'no items' => [['lines' => []], 'lines'],
            'zero quantity' => [['lines' => [['quantity' => '0'] + $line]], 'lines.0.quantity'],
            'negative rate' => [['lines' => [['rate' => '-5'] + $line]], 'lines.0.rate'],
            'too many decimals' => [['lines' => [['rate' => '1.999'] + $line]], 'lines.0.rate'],
            'discount above amount' => [['lines' => [['discount' => '30'] + $line]], 'lines'],
            'unknown tax category' => [['lines' => [['tax_category' => 'free'] + $line]], 'lines.0.tax_category'],
            'bad buyer PAN' => [['buyer_pan' => '123'], 'buyer_pan'],
            'unknown payment mode' => [['payment_mode' => 'barter'], 'payment_mode'],
        ];
    }

    /** @param array<string, mixed> $overrides */
    #[DataProvider('invalidBills')]
    public function test_invalid_bills_are_rejected_without_using_a_number(array $overrides, string $errorKey): void
    {
        $this->actingAs($this->owner)->post(route('bills.store'), $this->billInput($overrides))->assertSessionHasErrors($errorKey);

        $this->assertDatabaseCount('documents', 0);
        $this->post(route('bills.store'), $this->billInput());
        $this->assertSame(1, Document::sole()->number);
    }

    public function test_printing_counts_every_copy_and_labels_reprints(): void
    {
        $this->actingAs($this->owner)->post(route('bills.store'), $this->billInput());
        $bill = Document::sole();

        $this->followingRedirects()->post(route('bills.print', $bill))->assertOk()->assertDontSee('Copy of Original');
        $this->followingRedirects()->post(route('bills.print', $bill))->assertOk()->assertSee('Copy of Original (1)');

        $this->assertSame(2, $bill->fresh()->print_count);
    }

    public function test_another_business_cannot_see_or_print_a_bill(): void
    {
        $this->actingAs($this->owner)->post(route('bills.store'), $this->billInput());
        $bill = Document::sole();
        $stranger = $this->ownerOf(['name' => 'Other Shop', 'pan' => '111222333', 'category' => 'retail']);

        $this->actingAs($stranger)->get(route('bills.show', $bill))->assertNotFound();
        $this->actingAs($stranger)->post(route('bills.print', $bill))->assertNotFound();
        $this->actingAs($stranger)->get(route('bills.index'))->assertOk()->assertDontSee('Hari');
        $this->assertSame(0, $bill->fresh()->print_count);
    }

    public function test_item_names_are_escaped_on_the_bill(): void
    {
        $input = $this->billInput();
        $input['lines'][0]['description'] = '<script>alert(1)</script>';
        $this->actingAs($this->owner)->post(route('bills.store'), $input);

        $this->get(route('bills.show', Document::sole()))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }
}
