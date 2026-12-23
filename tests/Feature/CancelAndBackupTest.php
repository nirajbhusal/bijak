<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Document;
use App\Models\User;
use App\Services\BackupService;
use App\Services\BillCanceller;
use App\Services\CreditNoteIssuer;
use App\Services\DocumentIssuer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class CancelAndBackupTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware']);
        $this->owner = User::factory()->create(['business_id' => $business->id, 'name' => 'Asha']);
        config(['filesystems.disks.local.root' => storage_path('framework/testing')]);
        $this->app->bind(BackupService::class, fn () => new class extends BackupService
        {
            public function directory(): string
            {
                return storage_path('framework/testing/backups');
            }
        });
        File::deleteDirectory(storage_path('framework/testing/backups'));
    }

    private function bill(): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, [
            'buyer_name' => 'Ram', 'issued_by' => $this->owner->id,
            'lines' => [['description' => 'Cement', 'quantity' => '2', 'rate' => '1000.00']],
        ]);
    }

    public function test_cancelling_a_bill_marks_it_and_reverses_it_with_a_full_credit_note(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->owner)->get(route('bills.show', $bill))->assertSee('Cancel bill');
        $this->post(route('bills.cancel.store', $bill), ['reason' => 'Wrong customer'])->assertRedirect(route('bills.show', $bill));

        $bill->refresh();
        $this->assertNotNull($bill->cancelled_at);
        $this->assertSame('Wrong customer', $bill->cancel_reason);
        $this->assertSame($this->owner->id, $bill->cancelled_by);
        $this->assertSame('2260.00', $bill->creditNotes()->sole()->total_amount);
        $this->assertDatabaseHas('audit_logs', ['action' => 'bill.cancelled', 'subject_id' => $bill->id]);

        $this->get(route('bills.show', $bill))->assertSee('Cancelled · Wrong customer')->assertDontSee('Cancel bill');
        $this->get(route('reports.cancelled-bills'))->assertOk()->assertSee('Wrong customer')->assertSee('Asha');
        $csv = $this->get(route('reports.sales-register', ['format' => 'csv']))->streamedContent();
        $rows = array_map('str_getcsv', explode("\n", trim($csv)));
        $this->assertSame('No', array_combine($rows[0], $rows[1])['Is_Bill_Active']);
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $bill = $this->bill();

        $this->actingAs($this->owner)->post(route('bills.cancel.store', $bill), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->assertNull($bill->fresh()->cancelled_at);
    }

    public function test_a_bill_cannot_be_cancelled_twice_or_after_a_return(): void
    {
        $cancelled = $this->bill();
        app(BillCanceller::class)->cancel($cancelled, 'Mistake', $this->owner->id);
        $this->actingAs($this->owner)->post(route('bills.cancel.store', $cancelled), ['reason' => 'Again'])->assertNotFound();

        $returned = $this->bill();
        app(CreditNoteIssuer::class)->issue($returned, [$returned->lines()->value('id') => '1'], 'Damaged', $this->owner->id);
        $this->get(route('bills.show', $returned))->assertDontSee('Cancel bill');
        $this->expectException(InvalidArgumentException::class);
        app(BillCanceller::class)->cancel($returned, 'Mistake', $this->owner->id);
    }

    public function test_the_database_refuses_to_undo_a_cancellation(): void
    {
        $bill = $this->bill();
        app(BillCanceller::class)->cancel($bill, 'Mistake', $this->owner->id);

        $this->expectException(QueryException::class);
        DB::table('documents')->where('id', $bill->id)->update(['cancelled_at' => null]);
    }

    public function test_another_business_cannot_cancel_the_bill(): void
    {
        $bill = $this->bill();
        $other = Business::create(['name' => 'Other Shop', 'pan' => '111222333', 'category' => 'retail']);

        $this->actingAs(User::factory()->create(['business_id' => $other->id]))
            ->post(route('bills.cancel.store', $bill), ['reason' => 'x'])->assertNotFound();
    }

    public function test_a_backup_can_be_made_and_downloaded_and_holds_every_table(): void
    {
        $this->bill();

        $this->actingAs($this->owner)->post(route('backups.store'))->assertRedirect(route('backups.index'));

        $backup = app(BackupService::class)->all()[0];
        $this->get(route('backups.index'))->assertOk()->assertSee($backup['name']);
        $this->get(route('backups.download', $backup['name']))->assertOk()->assertDownload($backup['name']);

        $lines = gzfile(app(BackupService::class)->path($backup['name']));
        $this->assertSame(BackupService::FORMAT, json_decode($lines[0], true)['format']);
        $tables = array_count_values(array_map(fn (string $line): string => json_decode($line, true)['t'], array_slice($lines, 1)));
        $this->assertSame(1, $tables['documents']);
        $this->assertSame(1, $tables['document_lines']);
        $this->assertSame(1, $tables['businesses']);
        $this->assertGreaterThanOrEqual(1, $tables['audit_logs']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.created']);
    }

    public function test_backup_downloads_need_a_login_and_a_real_backup_name(): void
    {
        $this->get(route('backups.index'))->assertRedirect(route('login'));

        $this->actingAs($this->owner)->get('/backups/..%2F..%2F.env')->assertNotFound();
        $this->get(route('backups.download', 'bijak-20260101-000000-abcdef.json.gz'))->assertNotFound();
    }

    public function test_a_backup_is_only_restored_into_an_empty_database(): void
    {
        $name = app(BackupService::class)->create();

        $this->expectException(RuntimeException::class);
        app(BackupService::class)->restore(app(BackupService::class)->path($name));
    }

    public function test_old_backups_are_pruned(): void
    {
        $service = app(BackupService::class);
        File::ensureDirectoryExists($service->directory());
        foreach (['20260101', '20260102', '20260103'] as $day) {
            File::put($service->directory()."/bijak-{$day}-000000-abcdef.json.gz", 'x');
        }

        $service->prune(2);

        $this->assertSame(['bijak-20260103-000000-abcdef.json.gz', 'bijak-20260102-000000-abcdef.json.gz'], array_column($service->all(), 'name'));
    }

    public function test_help_page_needs_a_login_and_explains_the_main_tasks(): void
    {
        $this->get(route('help'))->assertRedirect(route('login'));
        $this->get(route('help.ne'))->assertRedirect(route('login'));
        $this->actingAs($this->owner)->get(route('help.ne'))->assertOk()->assertSee('बीजक प्रयोगकर्ता निर्देशिका')->assertSee('करकट्टी प्रमाणपत्र')->assertSee('१४.');
        auth()->logout();

        $this->actingAs($this->owner)->get(route('help'))->assertOk()
            ->assertSee('Issuing a bill')->assertSee('Cancelling a bill')->assertSee('Backup and restore');
    }
}
