<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Models\User;
use App\Services\CreditNoteIssuer;
use App\Services\DocumentIssuer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bijak:demo {--reset : Wipe the whole database first. Only allowed when APP_DEMO=true}')]
#[Description('Fill an empty install with a demo cafe, a demo login and sample bills')]
class SeedDemo extends Command
{
    public const EMAIL = 'demo@bijak.test';

    public const PASSWORD = 'bijak-demo';

    public function handle(DocumentIssuer $bills, CreditNoteIssuer $creditNotes): int
    {
        if ($this->option('reset')) {
            if (! config('app.demo')) {
                $this->error('Refusing to wipe the database: --reset only works on a demo install (APP_DEMO=true).');

                return self::FAILURE;
            }
            $this->call('migrate:fresh', ['--force' => true]);
        }

        if (Business::query()->exists()) {
            $this->error('This install already has a business. The demo only loads into an empty database (php artisan migrate:fresh).');

            return self::FAILURE;
        }

        $business = Business::create([
            'name' => 'Namaste Cafe (Demo)',
            'pan' => '999999999',
            'address' => 'Jhamsikhel, Lalitpur',
            'category' => 'cafe',
        ]);
        $user = new User(['name' => 'Demo Owner', 'email' => self::EMAIL, 'password' => self::PASSWORD]);
        $user->business_id = $business->id;
        $user->save();

        $sales = [
            ['Sita', 'cash', [['Cappuccino', '2', '220.00'], ['Banana bread', '1', '180.00']]],
            [null, 'wallet', [['Milk tea', '3', '60.00'], ['Samosa', '4', '40.00']]],
            ['Everest Trading Pvt. Ltd.', 'bank', [['Lunch set', '12', '450.00', '400.00'], ['Mineral water', '12', '30.00']]],
            [null, 'cash', [['Americano', '1', '180.00']]],
            ['Hari', 'card', [['Chicken momo', '2', '260.00'], ['Lemon soda', '2', '120.00']]],
            [null, 'wallet', [['Masala tea', '2', '80.00'], ['Chocolate cake', '1', '240.00']]],
        ];
        foreach ($sales as [$buyer, $payment, $items]) {
            $last = $bills->issue($business, [
                'buyer_name' => $buyer,
                'buyer_pan' => $buyer === 'Everest Trading Pvt. Ltd.' ? '601234567' : null,
                'payment_mode' => $payment,
                'issued_by' => $user->id,
                'lines' => array_map(fn (array $item): array => [
                    'description' => $item[0], 'quantity' => $item[1], 'rate' => $item[2], 'discount' => $item[3] ?? '0',
                ], $items),
            ]);
            $first ??= $last;
        }
        $creditNotes->issue($first, [$first->lines()->orderBy('id')->value('id') => '1'], 'Wrong order', $user->id);

        $this->info('Demo ready. Log in with '.self::EMAIL.' / '.self::PASSWORD);
        $this->line('Set APP_DEMO=true in .env to show these details on the login page.');

        return self::SUCCESS;
    }
}
