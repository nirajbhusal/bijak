<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Challan;
use App\Models\TdsCertificate;
use App\Models\User;
use App\Services\PaymentRecorder;
use App\Support\FiscalYear;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TdsAndChallanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $today;

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware', 'vat_registered' => true]);
        $this->owner = User::factory()->create(['business_id' => $business->id]);
        $this->today = FiscalYear::toBs(now());
    }

    /** @return array<string, string> */
    private function tds(array $overrides = []): array
    {
        return $overrides + ['payee_name' => 'Gita Landlord', 'payee_pan' => '400000001', 'payment_type' => 'rent', 'payment_amount' => '50000', 'rate' => '10', 'paid_on_bs' => $this->today];
    }

    /** @return array<string, mixed> */
    private function challan(array $overrides = []): array
    {
        return $overrides + [
            'party_name' => 'Ram Traders', 'destination' => 'Butwal', 'vehicle_number' => 'Ba 2 Kha 1234', 'dispatched_on_bs' => $this->today,
            'lines' => [['description' => 'Cement', 'quantity' => '50', 'unit' => 'bag'], ['description' => '', 'quantity' => '']],
        ];
    }

    public function test_a_tds_certificate_works_out_the_tax_and_gets_the_next_number(): void
    {
        $this->actingAs($this->owner)->get(route('tds.create'))->assertOk()->assertSee('Rent');
        $this->post(route('tds.store'), $this->tds())->assertRedirect();
        $this->post(route('tds.store'), $this->tds(['payment_type' => 'service_vat', 'payment_amount' => '12345.67', 'rate' => '1.5']))->assertRedirect();

        [$first, $second] = TdsCertificate::query()->orderBy('id')->get()->all();
        $this->assertSame([1, '5000.00'], [$first->number, $first->tds_amount]);
        $this->assertSame([2, '185.19', '1.50'], [$second->number, $second->tds_amount, $second->rate]);
        $this->get(route('tds.show', $first))->assertOk()->assertSee('TDS Certificate')->assertSee('45,000.00')->assertSee('Not recorded');
        $this->get(route('tds.index'))->assertOk()->assertSee('Gita Landlord');
        $this->assertStringContainsString('"Gita Landlord",400000001,Rent,50000.00,10.00,5000.00', $this->get(route('tds.index', ['format' => 'csv']))->streamedContent());
    }

    public function test_a_tds_certificate_is_refused_when_the_details_are_wrong(): void
    {
        $this->actingAs($this->owner);
        $this->post(route('tds.store'), $this->tds(['payee_pan' => '123']))->assertSessionHasErrors('payee_pan');
        $this->post(route('tds.store'), $this->tds(['rate' => '0']))->assertSessionHasErrors('paid_on_bs');
        $this->post(route('tds.store'), $this->tds(['rate' => '150']))->assertSessionHasErrors('rate');
        $this->post(route('tds.store'), $this->tds(['payment_type' => 'gift']))->assertSessionHasErrors('payment_type');
        $this->post(route('tds.store'), $this->tds(['paid_on_bs' => '2083-13-01']))->assertSessionHasErrors('paid_on_bs');
        $this->post(route('tds.store'), $this->tds(['deposited_on_bs' => 'yesterday']))->assertSessionHasErrors('paid_on_bs');
        $this->assertSame(0, TdsCertificate::count());
    }

    public function test_a_tds_certificate_can_start_from_a_payment_made(): void
    {
        $payment = app(PaymentRecorder::class)->record($this->owner->business, ['direction' => 'made', 'party_name' => 'Gita Landlord', 'party_pan' => '400000001', 'amount' => '45000', 'paid_on_bs' => $this->today]);

        $this->actingAs($this->owner)->get(route('payments.show', $payment))->assertSee('Issue a TDS certificate');
        $this->get(route('tds.create', ['payment' => $payment->id]))->assertOk()->assertSee('value="Gita Landlord"', false);
        $this->post(route('tds.store'), $this->tds(['payment_id' => $payment->id]));
        $this->assertSame($payment->id, TdsCertificate::sole()->payment_id);
    }

    public function test_a_challan_lists_goods_without_prices_and_gets_the_next_number(): void
    {
        $this->actingAs($this->owner)->get(route('challans.create'))->assertOk();
        $this->post(route('challans.store'), $this->challan())->assertRedirect();

        $challan = Challan::sole();
        $this->assertSame([1, 1], [$challan->number, $challan->lines()->count()]);
        $this->get(route('challans.show', $challan))->assertOk()->assertSee('Delivery Challan')->assertSee('Cement')->assertSee('Ba 2 Kha 1234')->assertSee('not a tax invoice');
        $this->get(route('challans.index'))->assertOk()->assertSee('Ram Traders');

        $this->post(route('challans.store'), $this->challan(['lines' => [['description' => '', 'quantity' => '']]]))->assertSessionHasErrors('lines');
        $this->post(route('challans.store'), $this->challan(['lines' => [['description' => 'Cement', 'quantity' => '0']]]))->assertSessionHasErrors('lines');
        $this->post(route('challans.store'), $this->challan(['dispatched_on_bs' => '2099-01-01']))->assertSessionHasErrors('lines');
        $this->assertSame(1, Challan::count());
    }

    public function test_certificates_and_challans_can_be_voided_once_but_never_edited_or_deleted(): void
    {
        $this->actingAs($this->owner)->post(route('tds.store'), $this->tds());
        $this->post(route('challans.store'), $this->challan());
        $certificate = TdsCertificate::sole();
        $challan = Challan::sole();

        $tampering = [
            fn () => DB::table('tds_certificates')->where('id', $certificate->id)->update(['tds_amount' => '1.00']),
            fn () => DB::table('tds_certificates')->where('id', $certificate->id)->delete(),
            fn () => DB::table('challans')->where('id', $challan->id)->update(['destination' => 'Pokhara']),
            fn () => DB::table('challan_lines')->where('challan_id', $challan->id)->update(['quantity' => '1']),
            fn () => DB::table('challan_lines')->where('challan_id', $challan->id)->delete(),
        ];
        foreach ($tampering as $tamper) {
            try {
                DB::transaction($tamper);
                $this->fail('The database allowed an issued record to be changed.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('bijak:', $e->getMessage());
            }
        }

        $this->post(route('tds.void', $certificate), ['reason' => 'Wrong rate'])->assertSessionHasNoErrors();
        $this->post(route('tds.void', $certificate), ['reason' => 'Again'])->assertSessionHasErrors('reason');
        $this->post(route('challans.void', $challan), ['reason' => 'Order cancelled'])->assertSessionHasNoErrors();
        $this->post(route('challans.void', $challan), ['reason' => 'Again'])->assertSessionHasErrors('reason');
        $this->assertSame(['Wrong rate', 'Order cancelled'], [$certificate->fresh()->void_reason, $challan->fresh()->void_reason]);
        $this->get(route('challans.show', $challan))->assertSee('Voided');
    }

    public function test_another_business_cannot_see_or_void_them(): void
    {
        $this->actingAs($this->owner)->post(route('tds.store'), $this->tds());
        $this->post(route('challans.store'), $this->challan());
        $other = User::factory()->create(['business_id' => Business::create(['name' => 'Other', 'pan' => '111111111', 'category' => 'cafe'])->id]);

        $this->actingAs($other)->get(route('tds.show', TdsCertificate::sole()))->assertNotFound();
        $this->get(route('challans.show', Challan::sole()))->assertNotFound();
        $this->post(route('tds.void', TdsCertificate::sole()), ['reason' => 'x'])->assertNotFound();
        $this->post(route('challans.void', Challan::sole()), ['reason' => 'x'])->assertNotFound();
        $this->get(route('tds.index'))->assertDontSee('Gita Landlord');
        $this->get(route('challans.index'))->assertDontSee('Ram Traders');
    }
}
