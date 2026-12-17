# NOVA Living: database foundation

This branch adds NOVA as an additive business layer over the existing Laravel database. It does not replace the current property, user, customer, or sales records.

## Reuse from vmphuthinhland

| Existing table | NOVA use |
|---|---|
| `users` | Authentication identity and stable foreign key for NOVA staff, creators, reviewers, and assignees |
| `real_estate_listings` | Canonical property record, including existing location, area, asking price, description, and media fields |
| `customers` | Canonical customer/CRM contact and assigned user |
| `customer_works` | Existing customer work timeline |
| `real_estate_listing_sales` | Existing sale/transaction record |
| `real_estate_listing_sale_members` | Existing participant allocations; NOVA commission rules are not applied to this legacy table yet |

## New additive tables

- `nova_staff_profiles`: NOVA role/status on an existing `users` account. `staff_code` stays nullable until the NS/NV prefix is resolved.
- `nova_staff_relationships`: effective dated, approval-aware manager history for the two separate CTV and expert branches.
- `nova_listing_workflows`: NOVA intake, verification, duplicate, and approval lifecycle attached one-to-one to a legacy listing.
- `nova_valuations`: append-only valuation evidence and review records. Asking, verified transaction, government reference, AI estimate, expert proposal, and approved final values stay distinct.
- `nova_price_references`: location/property-specific market and government comparables, with provenance and a separate verification state.
- `nova_audit_logs`: actor, event, subject, reason, and before/after snapshots for consequential actions.

## Deliberate boundaries

- No existing table is renamed or dropped. The listing remains the single canonical property record, so updates keep its existing code and ID.
- A listing is not considered NOVA inventory merely because a `real_estate_listings` row exists; NOVA workflow approval and an approved valuation are separate states.
- Staff recruitment origin and current management are distinct. The recruiter is stored on the staff profile; manager moves are stored as dated, approved relationship records.
- Role labels, status labels, and relationship labels are strings to keep the schema portable while workflows are being confirmed.
- The document leaves the staff code prefix, exact commission mapping and missing 1%, promotion criteria, and some approval boundaries unresolved. No defaults or automated commission math are introduced for those decisions.
- Existing customer and transaction schemas are reused. Buyer needs, matching suggestions, and appointments are represented by additive Nova tables. Reverse matching runs on inventory admission; refreshing on edits to already admitted inventory and payout approvals remain future work.
- The NOVA transaction register reads legacy sales and participant rows. Its reconciliation view only compares the recorded participant sum with the recorded net-received amount; it does not apply an allocation formula or mutate legacy finance rows.

## First implementation slice

The additive migration provides persistence models and relations for staff profiles, management history, property intake, valuation history, and audit records. Domain services enforce staff creation, manager transfer history, profile status changes, initial intake, duplicate screening, verification, price proposals, and inventory-approval gates. The foundation migration has been applied to the confirmed local development database `laravel` on `127.0.0.1`. Its `users`, `real_estate_listings`, and `customers` tables were empty before the migration. No production or remote database was changed.

`Database\\Seeders\\NovaDemoSeeder` creates repeatable synthetic NOVA users and staff relationships only in `APP_ENV=local` on a loopback MySQL host. It does not edit existing account passwords or call the global `DatabaseSeeder`.

## CRM table extension

- `nova_customer_needs`: versioned customer requirements linked to the canonical `customers` identity; earlier requirements remain in history.
- `nova_customer_listing_matches`: explainable, staff-reviewed suggestions linked to a customer need and a canonical listing. Status `introduced` records that staff presented a confirmed listing; NOVA never messages customers or transfers customer ownership.
- `nova_customer_appointments`: calls, meetings, and viewings linked to a canonical customer and optional need; outcome feedback is written to existing `customer_works`.
- `nova_tasks`: assignable work items and reminder timestamps, optionally linked to a customer and active need. Completion is audited and writes a work entry to the existing `customer_works` timeline.
- `nova_notifications`: private in-app notifications for the assigned staff member. A unique task/reminder key prevents duplicate notifications when the scheduler runs repeatedly; the table stores read state and does not send external messages.

Lifecycle/source fields, appointments and reviewable outcomes are also part of this CRM slice. Inventory admission creates reverse suggestions against active customer needs. Payout approvals remain future additive work. CRM migration is applied to the confirmed local development database.

`database/seeders/NovaCrmDemoSeeder.php` adds four clearly marked synthetic customers, needs, appointments, care-history entries and sample tasks for local UI work. It requires `APP_ENV=local`, a loopback MySQL host and active NOVA demo profiles; it does not run from the global database seeder. The scheduler creates in-app notifications for due reminders; the application host must run `php artisan schedule:run` each minute.
