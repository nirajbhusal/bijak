<?php

namespace App\Services;

use App\Models\Anchor;
use App\Models\AuditLog;
use App\Models\Document;
use App\Services\Solana\SolanaClient;
use Illuminate\Support\Collection;

/**
 * Seals bills on the Solana blockchain. Each bill has a fingerprint (a SHA-256 hash of its contents).
 * The fingerprints of every bill since the last seal are combined into one Merkle root, and that root,
 * with the latest activity-log hash, is written into a Solana transaction. Only hashes leave the server.
 */
class Anchorer
{
    public function __construct(private SolanaClient $solana) {}

    /** The fingerprint of one bill, credit note or debit note. */
    public function fingerprint(Document $document): string
    {
        $document->loadMissing('business', 'lines');
        $raw = fn (string $key): mixed => $document->getRawOriginal($key);

        return hash('sha256', json_encode([
            'seller_pan' => $document->business->pan,
            'type' => $raw('type'),
            'fiscal_year' => $raw('fiscal_year'),
            'number' => (int) $raw('number'),
            'issued_on' => substr((string) $raw('issued_on'), 0, 10),
            'buyer_name' => $raw('buyer_name'),
            'buyer_pan' => $raw('buyer_pan'),
            'taxable' => (string) $raw('taxable_amount'),
            'vat' => (string) $raw('vat_amount'),
            'total' => (string) $raw('total_amount'),
            'lines' => $document->lines->sortBy('id')->values()->map(fn ($line): array => [
                (string) $line->getRawOriginal('description'), (string) $line->getRawOriginal('quantity'),
                (string) $line->getRawOriginal('rate'), (string) $line->getRawOriginal('discount'), (string) $line->getRawOriginal('tax_category'),
            ])->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /** Seals everything issued since the last seal. Returns null when there is nothing new. */
    public function anchorPending(): ?Anchor
    {
        $last = Anchor::query()->orderByDesc('id')->first();
        $head = AuditLog::query()->orderByDesc('id')->first();
        $documents = Document::query()->where('id', '>', $last?->last_document_id ?? 0)->orderBy('id')->with('business', 'lines')->get();
        $newActivity = AuditLog::query()->where('id', '>', $last?->audit_log_id ?? 0)->where('action', '!=', 'solana.sealed')->exists();
        if (! $head || ($documents->isEmpty() && ! $newActivity)) {
            return null;
        }

        $anchor = new Anchor([
            'first_document_id' => $documents->first()?->id,
            'last_document_id' => $documents->last()?->id ?? $last?->last_document_id,
            'document_count' => $documents->count(),
            'merkle_root' => $documents->isEmpty() ? null : self::root($documents->map($this->fingerprint(...))->all()),
            'audit_log_id' => $head->id,
            'audit_hash' => $head->hash,
            'cluster' => $this->solana->cluster(),
            'address' => $this->solana->address(),
            'created_at' => now(),
        ]);
        $anchor->signature = $this->solana->sendMemo($anchor->memo());
        $anchor->save();

        return $anchor;
    }

    /**
     * Where a bill stands: its fingerprint, the seal that covers it, and whether today's data still matches that seal.
     *
     * @return array{fingerprint: string, anchor: ?Anchor, matches: ?bool, proof: list<array{0: string, 1: string}>}
     */
    public function status(Document $document): array
    {
        $fingerprint = $this->fingerprint($document);
        $anchor = Anchor::query()->where('first_document_id', '<=', $document->id)->where('last_document_id', '>=', $document->id)->where('document_count', '>', 0)->first();
        if (! $anchor) {
            return ['fingerprint' => $fingerprint, 'anchor' => null, 'matches' => null, 'proof' => []];
        }
        $fingerprints = $this->sealed($anchor)->map($this->fingerprint(...));
        $index = $this->sealed($anchor)->search(fn (Document $sealed): bool => $sealed->is($document));

        return ['fingerprint' => $fingerprint, 'anchor' => $anchor, 'matches' => self::root($fingerprints->all()) === $anchor->merkle_root, 'proof' => self::proof($fingerprints->all(), (int) $index)];
    }

    /**
     * Checks every seal against today's records and, when asked, against the blockchain itself.
     *
     * @return list<string> what is wrong; empty when everything matches
     */
    public function verify(bool $onChain = false): array
    {
        $problems = [];
        foreach (Anchor::query()->orderBy('id')->cursor() as $anchor) {
            if ($anchor->document_count && self::root($this->sealed($anchor)->map($this->fingerprint(...))->all()) !== $anchor->merkle_root) {
                $problems[] = "Seal {$anchor->id}: bills {$anchor->first_document_id} to {$anchor->last_document_id} no longer match what was sealed.";
            }
            if (AuditLog::query()->whereKey($anchor->audit_log_id)->value('hash') !== $anchor->audit_hash) {
                $problems[] = "Seal {$anchor->id}: activity log entry {$anchor->audit_log_id} no longer matches what was sealed.";
            }
            if ($onChain && $this->solana->memoOf($anchor->signature) !== $anchor->memo()) {
                $problems[] = "Seal {$anchor->id}: Solana transaction {$anchor->signature} does not carry this seal.";
            }
        }

        return $problems;
    }

    /** @return Collection<int, Document> the bills a seal covers, in order */
    private function sealed(Anchor $anchor): Collection
    {
        return once(fn () => Document::query()->whereBetween('id', [$anchor->first_document_id, $anchor->last_document_id])->orderBy('id')->with('business', 'lines')->get());
    }

    /** @param  list<string>  $fingerprints  hex */
    public static function root(array $fingerprints): string
    {
        $level = array_map(fn (string $hex): string => hash('sha256', "\x00".hex2bin($hex), true), $fingerprints);
        while (count($level) > 1) {
            $level = array_map(fn (array $pair): string => isset($pair[1]) ? hash('sha256', "\x01".$pair[0].$pair[1], true) : $pair[0], array_chunk($level, 2));
        }

        return bin2hex($level[0]);
    }

    /**
     * The sibling hashes that lead from one fingerprint up to the root.
     *
     * @param  list<string>  $fingerprints  hex
     * @return list<array{0: string, 1: string}> each step as [side of the sibling: left|right, hash in hex]
     */
    public static function proof(array $fingerprints, int $index): array
    {
        $level = array_map(fn (string $hex): string => hash('sha256', "\x00".hex2bin($hex), true), $fingerprints);
        $proof = [];
        while (count($level) > 1) {
            $sibling = $index ^ 1;
            if (isset($level[$sibling])) {
                $proof[] = [$sibling < $index ? 'left' : 'right', bin2hex($level[$sibling])];
            }
            $level = array_map(fn (array $pair): string => isset($pair[1]) ? hash('sha256', "\x01".$pair[0].$pair[1], true) : $pair[0], array_chunk($level, 2));
            $index = intdiv($index, 2);
        }

        return $proof;
    }

    /** Rebuilds the root from one fingerprint and its proof, as an outside checker would. */
    public static function rootFromProof(string $fingerprint, array $proof): string
    {
        $hash = hash('sha256', "\x00".hex2bin($fingerprint), true);
        foreach ($proof as [$side, $sibling]) {
            $hash = hash('sha256', "\x01".($side === 'left' ? hex2bin($sibling).$hash : $hash.hex2bin($sibling)), true);
        }

        return bin2hex($hash);
    }
}
