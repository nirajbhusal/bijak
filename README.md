# Bijak (working name)

Free, open-source e-billing software for Nepali businesses, built to meet the
Inland Revenue Department's विद्युतीय बीजक कार्यविधि. No subscription: install it and use it.

**Status: early.** You can set up a business, issue and print bills, issue credit and debit notes, record payments in and out, enter purchases, and issue TDS certificates and delivery challans. All eight functions the draft procedure names are built; none of it has been run against the IRD's test server, and Bijak is not listed.

## What exists

| Area | Where |
|---|---|
| Invoices, credit notes, debit notes with exact tax arithmetic (13% VAT, exempt, zero-rated) | `app/Services/DocumentIssuer.php` |
| Gapless numbering per fiscal year (श्रावण–असार) and document type | same |
| Issued bills cannot be edited or deleted — enforced by PostgreSQL triggers | `database/migrations/2026_12_22_000000_create_billing_core.php` |
| Reprints counted and labelled "Copy of Original" | `DocumentIssuer::recordPrint` |
| Tamper-evident (hash-chained) audit log | `app/Services/AuditLogger.php` |
| CBMS sync with offline queue and retry | `app/Services/Cbms/` |
| Bikram Sambat dates and fiscal year | `app/Support/FiscalYear.php` |
| 20 business categories with feature flags | `app/Enums/BusinessCategory.php` |
| New bill screen, printable bill with counted reprints, bill list | `app/Http/Controllers/BillController.php`, `resources/views/bills/` |
| Credit notes tied to the original bill lines, so returns cannot exceed the sale | `app/Services/CreditNoteIssuer.php`, `resources/views/credit-notes/` |
| Bill cancellation with a reason and a cancelled-bills report | `app/Services/BillCanceller.php` |
| Backups (one press, nightly, `bijak:restore`) | `app/Services/BackupService.php` |
| User manual inside the app | `resources/views/help.blade.php` |
| Sales register in the IRD column layout, with CSV export | `app/Http/Controllers/SalesRegisterController.php` |
| First-run setup wizard, login and category-based dashboard | `app/Http/Controllers/`, `resources/views/` |

The CBMS adapter follows the API used under the 2074 procedure. It must be
re-checked against the specification published with the new procedure.

## Paused: blockchain proof (Solana)

This is parked for a later release. The code is in the repository and switched off; nothing about it shows in the app unless `SOLANA_ANCHOR=true` is set.

Every bill has a fingerprint (a SHA-256 hash of its contents). Every hour the fingerprints of the new bills are combined into a Merkle root and written, with the latest activity-log hash, into one Solana memo transaction. Each bill shows its fingerprint, its seal and the path from one to the other, so anyone can check that a bill was not rewritten after it was sealed. Only hashes leave the server. The blockchain is used as a public record book; there are no coins, payments or trading in Bijak.

It is off by default. Run `php artisan bijak:solana-key`, set `SOLANA_ANCHOR=true` and `SOLANA_SECRET_KEY`, and fund the wallet. It defaults to devnet, which is free but not permanent. `php artisan bijak:anchor --verify` checks every seal against the records and the chain. Status: the transaction format is accepted and signature-checked by devnet, but a full funded write has not been run yet.

## Not built yet

A run against the IRD test server, sending digital payment data to payment providers, VCTS for challans,
iXBRL export, Nepali on printed bills and in error messages.

## Try the demo on GitHub

Open the repository in a GitHub Codespace: **Code → Codespaces → Create codespace on main**, or go to
https://codespaces.new/nirajbhusal/bijak. The demo builds and starts by itself (a few minutes the first time)
and opens in the browser. Log in with `demo@bijak.test` / `bijak-demo`. It runs in your own GitHub account's
free Codespaces hours and stops when you close it.

Every push also runs the tests and starts the Docker demo in GitHub Actions (see the Actions tab).

## Run it with Docker

The quickest way, on Linux or macOS with Docker installed: `sh install.sh` (or `sh install.sh --demo`).
It creates a database password, builds, starts Bijak and tells you the address. Or do it by hand:

```bash
docker compose up -d                  # your own business: open http://localhost:8080 and complete setup
APP_DEMO=true docker compose up -d    # or a demo with sample data and a visible demo login
```

The database is included and data is kept in Docker volumes. A demo install wipes and
reloads its sample data every night; a normal install never does. On a public server, put
it behind an HTTPS reverse proxy and set `APP_URL` and `TRUSTED_PROXIES`.

## Run it without Docker

Requires PHP 8.3+, Composer and PostgreSQL 14+.

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # then set DB_* in .env
php artisan migrate
php artisan test
php artisan serve   # open the address shown; the setup wizard appears on first visit
```

To explore with sample data instead of setting up your own business, run
`php artisan bijak:demo` on an empty database and log in with `demo@bijak.test` /
`bijak-demo`. Setting `APP_DEMO=true` shows those details on the login page; use it
only on a public demo install.

Project page: https://nirajbhusal.github.io/bijak/

The site in `docs/` is generated. To change its text or layout, edit the files in `resources/site/` and run `python3 resources/site/build.py` (Python 3, no packages needed). Styles and images are edited directly in `docs/`. The live site is served from the `gh-pages` branch, a copy of `docs/`: after a change, run `git subtree split --prefix docs -b gh-pages` and push that branch.

Useful commands: `php artisan bijak:sync` (push pending bills to CBMS) and
`php artisan bijak:verify-audit` (check the audit log has not been altered).

## Licence

AGPL-3.0-or-later. See `LICENSE`.
