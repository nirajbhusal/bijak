<?php

namespace App\Services\Solana;

use App\Support\Base58;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Writes and reads short memos on the Solana blockchain over its JSON-RPC interface. */
class SolanaClient
{
    public const MEMO_PROGRAM = 'MemoSq4gqABAXKb96qnH8TysNcWxMyWCqXgDLGmfcHr';

    public function configured(): bool
    {
        return (bool) config('bijak.solana.enabled') && filled(config('bijak.solana.secret_key'));
    }

    public function cluster(): string
    {
        return (string) config('bijak.solana.cluster');
    }

    /** The wallet address that pays for and signs the memos. */
    public function address(): string
    {
        return Base58::encode(sodium_crypto_sign_publickey_from_secretkey($this->secretKey()));
    }

    /** @return string the transaction signature, once the network has confirmed it */
    public function sendMemo(string $memo): string
    {
        $blockhash = $this->rpc('getLatestBlockhash', [['commitment' => 'confirmed']])['value']['blockhash'];
        $signature = $this->rpc('sendTransaction', [base64_encode($this->memoTransaction($memo, $blockhash)), ['encoding' => 'base64']]);

        for ($try = 0; $try < (int) config('bijak.solana.confirm_tries'); $try++) {
            $status = $this->rpc('getSignatureStatuses', [[$signature]])['value'][0] ?? null;
            if ($status && $status['err'] !== null) {
                throw new RuntimeException('Solana rejected the transaction: '.json_encode($status['err']));
            }
            if (in_array($status['confirmationStatus'] ?? null, ['confirmed', 'finalized'], true)) {
                return $signature;
            }
            usleep((int) config('bijak.solana.confirm_wait_ms') * 1000);
        }

        throw new RuntimeException("Solana did not confirm transaction {$signature} in time.");
    }

    /** @return string|null the memo a transaction carries, or null when the network does not know it */
    public function memoOf(string $signature): ?string
    {
        $transaction = $this->rpc('getTransaction', [$signature, ['encoding' => 'json', 'commitment' => 'confirmed', 'maxSupportedTransactionVersion' => 0]]);
        if (! $transaction || $transaction['meta']['err'] !== null) {
            return null;
        }
        $message = $transaction['transaction']['message'];
        foreach ($message['instructions'] as $instruction) {
            if (($message['accountKeys'][$instruction['programIdIndex']] ?? null) === self::MEMO_PROGRAM) {
                return Base58::decode($instruction['data']);
            }
        }

        return null;
    }

    /** The wallet's balance in SOL. */
    public function balance(): float
    {
        return $this->rpc('getBalance', [$this->address()])['value'] / 1_000_000_000;
    }

    /** A signed transaction holding one memo instruction, in Solana's wire format. */
    public function memoTransaction(string $memo, string $blockhash): string
    {
        $secret = $this->secretKey();
        $message = "\x01\x00\x01"
            ."\x02".sodium_crypto_sign_publickey_from_secretkey($secret).Base58::decode(self::MEMO_PROGRAM)
            .Base58::decode($blockhash)
            ."\x01\x01\x01\x00".self::compact(strlen($memo)).$memo;

        return "\x01".sodium_crypto_sign_detached($message, $secret).$message;
    }

    /** Solana's short variable-length integer. */
    private static function compact(int $value): string
    {
        $out = '';
        do {
            $byte = $value & 0x7F;
            $value >>= 7;
            $out .= chr($value ? $byte | 0x80 : $byte);
        } while ($value);

        return $out;
    }

    /** The 64-byte signing key, given either as base58 or as the number list a Solana key file holds. */
    private function secretKey(): string
    {
        $raw = trim((string) config('bijak.solana.secret_key'));
        $key = str_starts_with($raw, '[') ? pack('C*', ...json_decode($raw, true, 2, JSON_THROW_ON_ERROR)) : Base58::decode($raw);
        if (strlen($key) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new RuntimeException('SOLANA_SECRET_KEY is not a 64-byte Solana secret key.');
        }

        return $key;
    }

    private function rpc(string $method, array $params): mixed
    {
        $reply = Http::timeout(20)->acceptJson()->post((string) config('bijak.solana.rpc_url'), ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params])->throw()->json();
        if (isset($reply['error'])) {
            throw new RuntimeException("Solana {$method} failed: ".($reply['error']['message'] ?? 'unknown error'));
        }

        return $reply['result'] ?? null;
    }
}
