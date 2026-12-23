<?php

namespace Tests\Feature;

use App\Models\Anchor;
use App\Models\Business;
use App\Models\Document;
use App\Models\User;
use App\Services\Anchorer;
use App\Services\DocumentIssuer;
use App\Services\Solana\SolanaClient;
use App\Support\Base58;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SolanaSealTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private string $publicKey;

    /** @var list<string> the memos the fake network received */
    private array $memos = [];

    protected function setUp(): void
    {
        parent::setUp();
        $business = Business::create(['name' => 'Himal Hardware', 'pan' => '123456789', 'category' => 'hardware']);
        $this->owner = User::factory()->create(['business_id' => $business->id]);
        $pair = sodium_crypto_sign_keypair();
        $this->publicKey = sodium_crypto_sign_publickey($pair);
        config(['bijak.solana.enabled' => true, 'bijak.solana.secret_key' => Base58::encode(sodium_crypto_sign_secretkey($pair)), 'bijak.solana.confirm_wait_ms' => 0]);

        Http::fake(function (Request $request) {
            $params = $request['params'];

            return Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => match ($request['method']) {
                'getLatestBlockhash' => ['value' => ['blockhash' => Base58::encode(str_repeat("\x07", 32))]],
                'sendTransaction' => $this->accept(base64_decode($params[0])),
                'getSignatureStatuses' => ['value' => [['err' => null, 'confirmationStatus' => 'confirmed']]],
                'getTransaction' => ['meta' => ['err' => null], 'transaction' => ['message' => [
                    'accountKeys' => ['payer', SolanaClient::MEMO_PROGRAM],
                    'instructions' => [['programIdIndex' => 1, 'data' => Base58::encode($this->memos[(int) substr($params[0], 3)] ?? 'unknown')]],
                ]]],
            }]);
        });
    }

    /** Plays the network: checks the wire format and the signature, then keeps the memo. */
    private function accept(string $transaction): string
    {
        $this->assertSame("\x01", $transaction[0]);
        $signature = substr($transaction, 1, 64);
        $message = substr($transaction, 65);
        $this->assertTrue(sodium_crypto_sign_verify_detached($signature, $message, $this->publicKey));
        $this->assertSame("\x01\x00\x01\x02".$this->publicKey.Base58::decode(SolanaClient::MEMO_PROGRAM).str_repeat("\x07", 32)."\x01\x01\x01\x00", substr($message, 0, 104));
        $this->assertSame(strlen($message) - 106, ord($message[104]) & 0x7F | (ord($message[105]) & 0x7F) << 7);
        $this->memos[] = substr($message, 106);

        return 'sig'.(count($this->memos) - 1);
    }

    private function bill(string $rate = '1000.00'): Document
    {
        return app(DocumentIssuer::class)->issue($this->owner->business, ['buyer_name' => 'Ram', 'lines' => [['description' => 'Cement', 'quantity' => '1', 'rate' => $rate]]]);
    }

    public function test_new_bills_are_sealed_in_one_transaction_and_each_gets_a_proof(): void
    {
        $bills = [$this->bill('100.00'), $this->bill('200.00'), $this->bill('300.00')];
        $anchorer = app(Anchorer::class);

        $this->artisan('bijak:anchor')->expectsOutputToContain('Sealed 3 bill(s)')->assertSuccessful();

        $anchor = Anchor::sole();
        $this->assertSame($anchor->memo(), $this->memos[0]);
        $this->assertMatchesRegularExpression('/^bijak:1:[0-9a-f]{64}:[0-9a-f]{64}$/', $this->memos[0]);
        foreach ($bills as $bill) {
            $status = $anchorer->status($bill);
            $this->assertTrue($status['matches']);
            $this->assertSame($anchor->merkle_root, Anchorer::rootFromProof($status['fingerprint'], $status['proof']));
        }
        $this->assertNotSame($anchorer->fingerprint($bills[0]), $anchorer->fingerprint($bills[1]));

        $this->artisan('bijak:anchor')->expectsOutputToContain('Nothing new to seal.');
        $this->bill();
        $this->artisan('bijak:anchor')->expectsOutputToContain('Sealed 1 bill(s)');
        $this->assertCount(2, $this->memos);
        $this->artisan('bijak:anchor --verify')->expectsOutputToContain('Every seal matches')->assertSuccessful();
    }

    public function test_a_bill_changed_behind_the_software_no_longer_matches_its_seal(): void
    {
        $bill = $this->bill();
        $this->artisan('bijak:anchor');

        DB::statement('ALTER TABLE document_lines DISABLE TRIGGER USER');
        DB::table('document_lines')->where('document_id', $bill->id)->update(['description' => 'Something else']);
        DB::statement('ALTER TABLE document_lines ENABLE TRIGGER USER');

        $this->assertFalse(app(Anchorer::class)->status($bill->fresh())['matches']);
        $this->artisan('bijak:anchor --verify')->expectsOutputToContain('no longer match what was sealed')->assertFailed();
        $this->actingAs($this->owner)->get(route('bills.show', $bill))->assertSee('no longer match what was written to Solana');
        $this->get(route('reports.seals'))->assertSee('The records no longer match what was sealed.');
    }

    public function test_the_bill_page_and_the_seals_page_show_the_proof(): void
    {
        $bill = $this->bill();
        $this->actingAs($this->owner)->get(route('bills.show', $bill))->assertSee('Not sealed on Solana yet');
        $this->artisan('bijak:anchor');

        $this->get(route('bills.show', $bill))->assertSee('This bill still matches its seal.')->assertSee('https://explorer.solana.com/tx/sig0?cluster=devnet', false);
        $this->get(route('reports.seals'))->assertOk()->assertSee('Every sealed bill and activity log entry still matches its seal.')->assertSee('sig0');
        $cashier = User::factory()->create(['business_id' => $this->owner->business_id, 'role' => User::CASHIER]);
        $this->actingAs($cashier)->get(route('reports.seals'))->assertForbidden();
    }

    public function test_seals_cannot_be_edited_and_nothing_is_stored_when_the_network_fails(): void
    {
        $this->bill();
        $this->artisan('bijak:anchor');
        $this->assertThrows(fn () => DB::transaction(fn () => Anchor::query()->update(['merkle_root' => str_repeat('0', 64)])), QueryException::class);

        $this->bill();
        Http::swap(new Factory);
        Http::fake(fn () => Http::response(['jsonrpc' => '2.0', 'id' => 1, 'error' => ['message' => 'node is behind']]));
        $this->assertThrows(fn () => app(Anchorer::class)->anchorPending(), \RuntimeException::class);
        $this->assertSame(1, Anchor::count());
    }

    public function test_sealing_does_nothing_when_switched_off(): void
    {
        config(['bijak.solana.enabled' => false]);
        $this->bill();
        $this->artisan('bijak:anchor')->expectsOutputToContain('switched off')->assertSuccessful();
        $this->actingAs($this->owner)->get(route('bills.show', Document::first()))->assertDontSee('Blockchain proof');
        $this->get(route('dashboard'))->assertDontSee('Blockchain seals');
        $this->get(route('help'))->assertDontSee('Solana');
        $this->get(route('help.ne'))->assertDontSee('Solana');
        config(['bijak.solana.enabled' => true]);
        $this->get(route('help'))->assertSee('15. Blockchain seals (Solana)');
        $this->assertSame(0, Anchor::count());
        Http::assertNothingSent();
    }

    public function test_base58_matches_known_values(): void
    {
        $this->assertSame('2NEpo7TZRRrLZSi2U', Base58::encode('Hello World!'));
        $this->assertSame(str_repeat('1', 32), Base58::encode(str_repeat("\0", 32)));
        $this->assertSame("\0\0abc", Base58::decode(Base58::encode("\0\0abc")));
    }
}
