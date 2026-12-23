@php
    $sections = [
        'start' => 'Getting started',
        'bill' => 'Issuing a bill',
        'print' => 'Printing and copies',
        'return' => 'Returns (credit notes)',
        'cancel' => 'Cancelling a bill',
        'debit' => 'Charging more on a bill (debit notes)',
        'money' => 'Payments and purchases',
        'tds' => 'TDS certificates and challans',
        'lists' => 'Saved items, customers, users and settings',
        'reports' => 'Reports',
        'ird' => 'Sending bills to the IRD',
        'backup' => 'Backup and restore',
        'rules' => 'What Bijak will not let you do',
        'trouble' => 'Common problems',
    ];
    if (config('bijak.solana.enabled')) {
        $sections['seals'] = 'Blockchain seals (Solana)';
    }
@endphp
<x-layouts.app title="Help — Bijak">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="grow">
            <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline print:hidden">← Dashboard</a>
            <h1 class="mt-2 text-2xl font-semibold">Bijak user manual <span class="text-base font-normal text-slate-500">· प्रयोगकर्ता निर्देशिका</span></h1>
            <p class="mt-1 text-sm text-slate-600">How to use Bijak day to day. Press Print to keep a paper copy.</p>
        </div>
        <a href="{{ route('help.ne') }}" lang="ne" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100 print:hidden">नेपालीमा पढ्नुहोस्</a>
        <button type="button" onclick="window.print()" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 print:hidden">Print</button>
    </div>

    <nav aria-label="Manual contents" class="mt-6 rounded-lg border border-slate-200 bg-white p-4 print:hidden">
        <ol class="grid list-decimal gap-x-8 gap-y-1 pl-5 text-sm sm:grid-cols-2">
            @foreach ($sections as $id => $title)
                <li><a href="#{{ $id }}" class="text-teal-700 hover:underline">{{ $title }}</a></li>
            @endforeach
        </ol>
    </nav>

    <div class="mt-6 flex max-w-3xl flex-col gap-8 text-base leading-relaxed [&_h2]:text-xl [&_h2]:font-semibold [&_li]:mt-1.5 [&_ol]:mt-2 [&_ol]:list-decimal [&_ol]:pl-6 [&_p]:mt-2 [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:pl-6">
        <section id="start">
            <h2>1. {{ $sections['start'] }}</h2>
            <p>The first time Bijak is opened it shows the setup screen. Fill it in once:</p>
            <ol>
                <li>Enter the business name exactly as on your PAN certificate, the nine-digit PAN, and the address.</li>
                <li>Say whether you are registered for VAT. If yes, bills are titled “Tax Invoice” and show 13% VAT. If no, they are titled “Invoice” and carry no VAT.</li>
                <li>Pick your type of business.</li>
                <li>Create your own login with an email and a password.</li>
            </ol>
            <p>After that, open Bijak and log in. The dashboard shows today’s sales, the number of bills, and how many bills are waiting to reach the IRD.</p>
        </section>

        <section id="bill">
            <h2>2. {{ $sections['bill'] }}</h2>
            <ol>
                <li>On the dashboard press <strong>+ New bill</strong>.</li>
                <li>Type each item: description, quantity and rate. Add a discount on the line if there is one. Use <strong>Add item</strong> for more lines.</li>
                <li>For each item choose whether it is taxable, exempt or zero rated (VAT-registered businesses only).</li>
                <li>Enter the customer’s name and address, and their PAN if they are a registered business. A bill above Rs {{ number_format((float) config('bijak.buyer_name_required_above')) }} must carry the customer’s name.</li>
                <li>Choose how the customer paid, check the total, and press <strong>Issue bill</strong>.</li>
            </ol>
            <p>For a small retail sale to a customer without a PAN you may tick <strong>Abbreviated tax invoice</strong>, if your tax office allows you to issue them. The bill is then titled “Abbreviated Tax Invoice” and shows the total with VAT included.</p>
            <p>The bill gets the next number for the fiscal year. Numbers start again from 1 on Shrawan 1 and never skip.</p>
        </section>

        <section id="print">
            <h2>3. {{ $sections['print'] }}</h2>
            <p>Open the bill and press <strong>Print</strong>. The first print is the original. Every later print is marked “Copy of Original” with its number, and Bijak records who printed it and when. Sign the bill on the “Authorized Signature” line.</p>
        </section>

        <section id="return">
            <h2>4. {{ $sections['return'] }}</h2>
            <p>When a customer brings goods back:</p>
            <ol>
                <li>Open the original bill and press <strong>Return items</strong>.</li>
                <li>Enter the quantity returned for each item, and the reason.</li>
                <li>Press <strong>Issue credit note</strong>.</li>
            </ol>
            <p>The credit note has its own number and refers to the original bill. You cannot return more than was sold.</p>
        </section>

        <section id="cancel">
            <h2>5. {{ $sections['cancel'] }}</h2>
            <p>Use this when a whole bill was made by mistake.</p>
            <ol>
                <li>Open the bill and press <strong>Cancel bill</strong>.</li>
                <li>Write the reason and confirm.</li>
            </ol>
            <p>The bill is not deleted. It keeps its number, is marked CANCELLED, and a credit note for the full amount reverses it. Cancelling cannot be undone. A bill that already has returned items cannot be cancelled; return the remaining items instead.</p>
        </section>

        <section id="debit">
            <h2>6. {{ $sections['debit'] }}</h2>
            <p>When a bill charged too little, open it and press <strong>Add a charge</strong>. Enter what the extra charge is for, the amount and the reason. A debit note with its own number is issued against the bill; the bill itself is not changed. The IRD’s central system has no entry for debit notes at present, so they are recorded in Bijak only.</p>
        </section>

        <section id="money">
            <h2>7. {{ $sections['money'] }}</h2>
            <ul>
                <li><strong>Receive a payment</strong>: open a bill sold on credit and press <strong>Receive payment</strong>, or use Payments received on the dashboard for money not tied to one bill. A numbered receipt is made, which you can print.</li>
                <li><strong>Enter a purchase</strong>: open Purchases and copy the supplier’s name, PAN, bill number, date and amounts from their bill. The same supplier bill cannot be entered twice.</li>
                <li><strong>Pay a supplier</strong>: in Purchases press <strong>Pay</strong> beside the bill, or use Payments made for other payments.</li>
                <li><strong>Purchase book</strong>: the month’s purchases with totals, for your VAT return.</li>
            </ul>
            <p>Dates are entered in Bikram Sambat as year-month-day, for example 2083-09-08. A payment or purchase cannot be edited or deleted. If one is wrong, void it with a reason and enter it again.</p>
        </section>

        <section id="tds">
            <h2>8. {{ $sections['tds'] }}</h2>
            <ul>
                <li><strong>TDS certificate</strong>: when you hold back tax from a payment such as rent or a service fee, open TDS certificates and press <strong>New certificate</strong>. Enter who was paid, their PAN, the kind of payment, the amount before TDS and the rate. Bijak works out the tax and makes a numbered certificate to print for the payee. The rate offered is only a starting point; check it against the current rules.</li>
                <li><strong>Challan</strong>: when goods leave before their bill is issued, open Challans and press <strong>New challan</strong>. List the goods, the delivery address and the vehicle. The printed challan travels with the goods. It carries no prices and is not a bill.</li>
            </ul>
            <p>Like payments, a certificate or challan cannot be edited. Void it with a reason and issue a new one.</p>
        </section>

        <section id="lists">
            <h2>9. {{ $sections['lists'] }}</h2>
            <ul>
                <li><strong>Items</strong>: save each thing you sell with its price and tax. On a new bill, type the start of the name and pick it, or type or scan its code, and the price and tax fill in. Changing a saved price does not change bills already issued. Selling a saved item lowers its stock and a return raises it; press <strong>Stock</strong> beside an item to enter goods received, or a minus number to correct the count.</li>
                <li><strong>Customers</strong>: save regular customers. Typing the name on a new bill fills in the PAN and address.</li>
                <li><strong>Users</strong>: the owner gives each person their own login. A cashier can issue bills, returns, receipts, purchases and challans. Only an owner can cancel bills, void records, make backups, see the activity log, and change users or settings. To stop someone using Bijak, switch their login off; they are never deleted, because their name stays on the records they made.</li>
                <li><strong>Settings</strong>: the owner can change the address and phone printed on bills, and choose the bill paper: an A4 or A5 sheet, or an 80 mm thermal roll.</li>
                <li><strong>Digital payments</strong>: when a bill is paid by wallet, QR or card, enter the transaction number from the slip. The Digital payments report lists these bills with the VAT refund figure, ready to export.</li>
                <li><strong>Language</strong>: the button at the top switches every screen between English and Nepali. Printed bills, receipts and certificates, the column headings the IRD sets for reports, and error messages for a wrongly filled field stay in English.</li>
            </ul>
        </section>

        <section id="reports">
            <h2>10. {{ $sections['reports'] }}</h2>
            <ul>
                <li><strong>All bills</strong>: every bill and credit note, newest first.</li>
                <li><strong>Sales register</strong>: one row per bill in the layout the IRD prescribes, by fiscal year, in the layout the procedure sets out.</li>
                <li><strong>Sales book</strong>: the month’s sales with totals. Enter the month as year-month in Bikram Sambat, for example 2083-09.</li>
                <li><strong>Cancelled bills</strong>: every cancelled bill with the reason, time and user.</li>
                <li><strong>Activity log</strong>: every login, bill, print, return, cancellation, backup and IRD delivery.</li>
            </ul>
            <p>Each bill can also be downloaded as a UBL 2.1 XML file, from the link under the bill, for accounting software that reads that format. Every report can be downloaded as CSV, Excel, XML or PDF, and the Sales book, Cancelled bills and Activity log also have a Print button.</p>
        </section>

        <section id="ird">
            <h2>11. {{ $sections['ird'] }}</h2>
            <p>When the IRD connection is set up by whoever installed Bijak, each bill and credit note is sent to the IRD’s central billing system as it is issued. If the internet is down the bill is still issued, and Bijak keeps trying every five minutes. The dashboard shows how many are still waiting, and each bill shows its own status at the bottom.</p>
            <p>A credit note marked “needs checking” was sent but no clear answer came back. Ask your installer to confirm with the IRD before it is sent again.</p>
        </section>

        <section id="backup">
            <h2>12. {{ $sections['backup'] }}</h2>
            <p>Bijak makes a backup every night and keeps the latest thirty. To make one yourself, open <strong>Backups</strong> on the dashboard and press <strong>Back up now</strong>.</p>
            <ul>
                <li>Download a backup regularly and keep it on another device or drive. A backup that lives only on the billing computer is lost with it.</li>
                <li>Keep the yearly backups for as long as the law requires you to keep your accounts.</li>
                <li>A backup contains all your business data and login details. Store it safely.</li>
            </ul>
            <p>To restore, a backup is loaded into a new, empty install. This is done from the command line by whoever installed Bijak:</p>
            <pre class="mt-2 overflow-x-auto rounded-md bg-slate-900 p-3 text-sm text-slate-100"><code>php artisan migrate
php artisan bijak:restore path/to/bijak-backup.json.gz</code></pre>
            <p>The restore checks the activity log afterwards and reports if the file was altered.</p>
        </section>

        <section id="rules">
            <h2>13. {{ $sections['rules'] }}</h2>
            <ul>
                <li>Edit or delete a bill or credit note after it is issued.</li>
                <li>Skip or reuse a bill number.</li>
                <li>Return more than was sold, or cancel a bill twice.</li>
                <li>Change or delete an entry in the activity log.</li>
            </ul>
            <p>These limits are required by the IRD’s e-billing procedure and are enforced by the database itself.</p>
        </section>

        <section id="trouble">
            <h2>14. {{ $sections['trouble'] }}</h2>
            <ul>
                <li><strong>“Waiting to reach IRD” keeps growing.</strong> Check the internet connection. If it is fine, the IRD login may be wrong or not set up; ask your installer.</li>
                <li><strong>A bill has a mistake.</strong> Cancel it and issue a new one, or return the wrong items with a credit note.</li>
                <li><strong>The date looks wrong.</strong> Bijak uses Nepal time and the Bikram Sambat calendar. Check the clock on the computer or server.</li>
                <li><strong>Forgotten password.</strong> An owner can set a new one on the Users screen. If the only owner has forgotten theirs, ask your installer.</li>
            </ul>
        </section>

        @if (config('bijak.solana.enabled'))
        <section id="seals">
            <h2>15. {{ $sections['seals'] }}</h2>
            <p>Bijak gives every bill a fingerprint: a hash worked out from the bill's contents. Every hour it combines the fingerprints of the new bills and the activity log into one hash and writes it into a transaction on the Solana blockchain. Nobody can change that record, so anyone can check that the bills were not rewritten afterwards. Only hashes are sent; no bill or customer details leave your computer. No coins, payments or trading are involved; the blockchain is used only as a public record book.</p>
            <ul>
                <li><strong>Where to see it</strong>: under every bill, <strong>Blockchain proof</strong> shows the fingerprint, the seal and a link to the Solana transaction. <strong>Blockchain seals</strong> on the dashboard lists every seal (owner only) and warns if any record no longer matches.</li>
                <li><strong>Switching it on</strong> (for the person who installs Bijak): run <code>php artisan bijak:solana-key</code> to make a wallet, then put <code>SOLANA_ANCHOR=true</code> and the <code>SOLANA_SECRET_KEY</code> line in the settings file. It starts on the test network (devnet), which is free but is not a permanent record; get test funds for the wallet at faucet.solana.com.</li>
                <li><strong>Main network</strong>: for a permanent record set <code>SOLANA_CLUSTER=mainnet-beta</code> and a mainnet <code>SOLANA_RPC_URL</code>. Each transaction there costs a very small fee paid in SOL. Check Nepal Rastra Bank's rules on cryptocurrency before obtaining any.</li>
                <li><strong>Checking</strong>: <code>php artisan bijak:anchor --verify</code> compares every seal with the records and with the blockchain itself.</li>
                <li>The IRD procedure does not ask for this; it is extra protection. Sending bills to the IRD works as before.</li>
            </ul>
        </section>
        @endif
    </div>
</x-layouts.app>
