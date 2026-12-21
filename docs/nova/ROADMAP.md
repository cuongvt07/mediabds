# NOVA Living implementation roadmap

Implement one phase at a time. A phase is complete when its data, server-side rules, screens, and acceptance checks agree with the design source. Keep the design and image references as the UI/behavior authority.

## Progress snapshot

### Role coverage snapshot (2026-12-15)

This is the implemented route and data-scope coverage; it does not mark a role as accepted until its access has been exercised in the local browser.

| NOVA role | Staff | Intake | Valuation | Kho BĐS | CRM / matching | Tasks / appointments | Current scope |
|---|---|---|---|---|---|---|---|
| Admin | Yes | Yes | Yes | Yes | Yes | Yes | System-wide; final inventory admission remains Admin-only |
| TP CTV | No | Yes | No | Yes | Yes | Yes | Self and direct active CTV reports; intake review within branch |
| CTV | No | Yes | No | Yes | Yes | Yes | Own submitted products, assigned customers, own tasks |
| TP CG | No | Yes | Yes | Yes | Yes | Yes | Self and direct active expert reports; valuation review within branch |
| CG / Expert | No | Yes | Yes | Yes | Yes | Yes | Own submitted products, assigned customers, own tasks |
| Nhân viên tư vấn | No | No | No | Yes | Yes | Yes | Assigned customers and tasks; no intake or valuation |

**Still open:** field-level privacy checks inside intake and valuation workflows (owner phone, exact address, legal files), intake branch boundary/mutation acceptance, team-lead/expert/consultant task mutations, and organization-tree comparison with the original mockup. All six synthetic role types have passed local sign-in and dashboard desktop/mobile checks; CRM/valuation route scopes were spot-checked by role. Task filtering for TP CTV uses the NOVA role correctly, and intake service mutations filter direct reports by the lead's own CTV or expert branch.

- **Preparation — complete:** dedicated branch, project documentation hub, Nova skill, and initial legacy database mapping are in place.
- **Database foundation — applied to confirmed local dev DB:** the additive foundation migration is applied to MySQL `laravel` on `127.0.0.1`; the existing users, listings, and customers tables were empty before the migration. No existing business rows were changed.
- **Authentication and permissions — code slice implemented; runtime acceptance pending:** separate employee-code + password sign-in, five-attempt rate limit, active-profile check, success audit event, eight-hour verified Nova session, and server-side route gates. A CLI bootstrap command is available for the first Admin, and an Admin-only four-step staff creation flow is implemented. The additive schema is applied to local development; account flows have not been validated.
- **Staff and organization trees — implemented; visual and role acceptance pending:** admin-only screens provide the management tree, fixed recruitment tree, staff list, four-step creation, manager transfer history, and status changes. Nine clearly labeled synthetic staff profiles and four management-history rows are seeded locally to populate both branches and training/suspended states. The local Admin browser view has been opened; comparison against the original organization mockup remains pending because the image is not in this workspace.
- **Property intake and product admission — core flow implemented:** the `/nova/listings` screen creates one pending legacy listing plus a protected Nova workflow, records the asking price and audit events, screens likely duplicates, supports information-request/resubmission without changing the listing ID/code, verifies and rejects records, and gives Admin the final product-admission action. Two local synthetic listings were submitted; one used a supplied image saved under private storage. A third local demo record passed duplicate review, verification, independent price approval, and Admin product approval. It remains `pending` in the public legacy table; the NOVA inventory scope admits it only after workflow approval and an approved final price. Role/privacy and responsive acceptance across staff roles remain open.
- **Inventory — initial read-only module implemented:** `/nova/inventory` lists only canonical legacy listings admitted by the approved workflow and a separately approved final valuation. Search, property/transaction/province/availability/price filters, responsive cards, property photos where public listing images exist, and a detail sheet are included. The view omits owner contact, precise address and legal notes. Role-specific acceptance with real listings and image coverage remains pending.
- **Valuation and price references — comparison worksheet implemented; live-data acceptance pending:** `/nova/valuations` shows verified products awaiting price, preserves asking price history, captures proposals with rationale/source, prevents self-approval, scopes team leads to their expert branch, and records review actions with audit events. The reference register captures location, comparable-property features, type, observed date, provenance, optional evidence link, source party and computed price/m²; new references require separate verification. Matching verified references display by province/district/type/area and can be attached to a proposal. The comparison worksheet requires at least three different source parties, valuation date, per-sample similarity rationale, factor adjustments and reasons, 100% weights with conclusion rationale, and a 15% dispersion cap. It applies legal/transaction adjustments before economic/technical adjustments, absolute before percentage in each group, and stores each indicated price and its adjustment metrics. Synthetic/local evidence has not been represented as real market proof; acceptance with at least three independently sourced real comparables remains pending. No trained AI model is implemented.

## Work order

### 0. Preserve and map the existing system — complete

- Inventory the Laravel app, existing authentication, listing, customer, work, and sales tables.
- Keep `users`, `real_estate_listings`, `customers`, and existing transaction tables as the canonical legacy records where their meaning fits.
- Record Nova-only fields and workflows in additive `nova_*` tables.

**Acceptance:** the source data and legacy IDs remain intact; documentation shows which table owns each kind of data.

### 1. Authentication, sessions, and authorization — code implemented, validation pending

- Use the chosen initial sign-in: employee code + the existing account's individually set password. Reject the known default password `password`; do not enable OTP until an SMS provider and delivery flow are selected.
- Keep one account per person and link the NOVA staff profile to the existing `users` account.
- Gate all Nova routes and API actions on an active NOVA profile; deny by default.
- Add role checks and organizational data scope on the server; revoke access for suspended or ended staff.
- Add sign-in rate limits, session renewal/revocation, and security audit events.

**Acceptance:** unauthenticated, inactive, and unauthorized accounts cannot read or mutate Nova data; active staff see only permitted functions and records. Do not route Nova through the current phone-only login.

### 2. Staff and the two organization trees — implementation in progress

- Build the four-step staff creation flow from the design: basic details, role, organization relationships, review/activation.
- Match the documented staff screen: management tree, recruitment tree, and staff list; branch cards show member counts and open direct reports.
- Store stable recruitment origin separately from dated management assignments.
- Require Admin approval for management moves and keep effective dates and history.
- Keep the staff code configurable until the user resolves `NS` versus `NV`.

**Acceptance:** role-specific access and both trees match the design; transfer history is preserved; suspended/ended users keep their business records.

### 3. Property intake, verification, and inventory

- Build the shared source form for CTV and expert roles with the documented land, building, location, owner-contact, media, and legal fields.
- Keep source provider, data-entry person, product owner, and customer owner distinct.
- Implement duplicate screening, information-needed, verification, rejection, and approval states.
- Keep one canonical listing ID/code on updates; import the supplied property photos as listing content.
- Mask owner contact and exact-address fields by permission.

**Acceptance:** a property cannot enter the inventory until verification, product approval, and approved final pricing have all completed.

### 4. CRM and two-way customer/property matching

- Extend existing `customers` and `customer_works` without duplicating customer identities.
- Capture budget, property type, location criteria, source, owner, contact history, appointments, and lifecycle status.
- Match customer needs to admitted inventory on request; reverse matching when inventory changes remains pending.
- Explain matching criteria and misses; require a staff member to confirm before introducing a property.

**Acceptance:** one canonical customer record is reused; suggestions never contact customers or reassign ownership. CRM fields and screens are implemented. Local migration, role-scope checks, and desktop/mobile acceptance remain pending.

### 5. Valuation and AI assistance

- Add verified market and government reference data with provenance and verification state.
- Keep asking, market asking, verified transaction, government reference, AI estimate, expert proposal, and approved final prices distinct.
- Allow expert proposals; require a different authorized reviewer to approve them.
- Add AI extraction/estimation only as a proposal with missing/uncertain fields clearly marked.

**Acceptance:** approval never overwrites the legacy asking price; every final price has evidence, reviewer, date, and audit history.

### 6. Work, marketing, and assistant functions

- Implement tasks, reminders, appointments, and reporting from confirmed role workflows.
- Implement saved property selections and draft content for the documented social channels.
- Keep “written” content in draft state until a person approves/publishes it.
- Add assistant suggestions with reasons and a user-adjustable preference profile.

**Acceptance:** no automatic customer message or social post; work and content history are attributable to a staff account.

### 7. Transactions, commission, and finance

- `/nova/transactions` now provides an Admin-only, read-only register over existing sales linked to admitted NOVA inventory. It displays legacy amounts and participant allocations as stored, with search and date filters.
- Keep existing legacy sale records canonical. Do not create NOVA allocation or payout records until business rules are approved.
- Keep commission calculation, role allocation and payouts paused until the commission role mapping and missing 1% are approved.

**Acceptance:** the historical register does not recalculate or mutate amounts. No commission math or payout before the full 100% split and role mapping are confirmed.

### 8. Operations and release readiness

- Add management reports, notifications, backups, anomaly review, and audit review.
- Compare each delivered screen with its Markdown/image reference at desktop and mobile sizes.
- Verify role and branch boundaries, workflow transitions, data migration, and restore procedures in a safe environment.

**Acceptance:** documented screen flows work end to end; privacy boundaries and recovery steps are verified before production release.

## Immediate next implementation slice

Complete role-scope plus desktop/mobile acceptance for intake, valuation, CRM, and work/reminders. Approved inventory edits now refresh pending reverse-match suggestions; changes to area or asking price first return the listing through final-price and product approval. Keep comparison estimates as human-reviewed references; a trained AI model remains future work. The organization mockup comparison remains open until its image is available.

The inventory screen now exists as a read-only consumer of admitted products. Customer-property suggestions are available in the matching desk. A read-only historical transaction register is available to Admin; transaction capture, commission allocation, and payouts remain paused until the unresolved split is approved.

## CRM slice added (2026-12-15)

- `nova_customer_needs` keeps versioned purchase/rent criteria linked to the existing `customers` contact.
- `nova_customer_listing_matches` stores explainable suggestions and staff review status. Matching is explicit/on-demand and uses only the NOVA inventory gate plus approved final prices.
- `/nova/customers` includes customer/need capture, existing customer phone collision handling, scoped care history using `customer_works`, match explanations and confirm/dismiss actions. No automatic messaging or customer reassignment occurs.
- `/nova/matches` provides a dedicated matching desk for active needs in the caller's assigned or direct-report branch scope. It lists only still-available records that continue to pass the NOVA inventory gate, shows approved final price and explainable criteria, and requires staff confirmation or dismissal.
- Desktop navigation and the dashboard link now open the dedicated matching desk. `/nova/customers` remains the customer profile, need capture, care-history and appointment workspace.
- CRM and task migrations are applied to confirmed local development database `laravel` on `127.0.0.1`; browser, role-scope, and desktop/mobile acceptance remain pending.
- Captures source and lifecycle states (new, consulting, matched, callback, viewing, negotiating, transacted, paused), appointments and completion feedback through the existing care timeline.
- Matching scores only criteria the customer supplied; unspecified criteria are shown as unset and do not inflate the score. A new match moves eligible needs to matched and writes an audit event.
- Matching is criteria scoring, not a trained AI model. Customer-to-inventory matching remains on-demand; reverse suggestions run on inventory admission.
- Reverse matching now runs when an Admin admits an inventory item. It evaluates active customer needs and stores explainable suggestions for staff review. Already confirmed/dismissed suggestions are preserved; no customer is contacted automatically. Refresh on changes to already admitted listing details/prices remains pending because those update transitions are not yet available.

## Work and reminder slice (2026-12-15)

- `/nova/tasks` adds scoped tasks linked optionally to the existing customer and an active need, with assignee, due time, reminder time, and open/in-progress/completed status.
- Task and reminder screens use compact headers so their filters, counters, and work lists occupy more of the first viewport while preserving key scope and reminder behavior notes.
- Authorized assignees and managers can edit in-scope task details, assignment and schedule. Each edit stores before/after values in `nova_audit_logs`.
- Status transitions use a shared workflow service. Completing a customer-linked task writes a `customer_works` history entry and audit event atomically; completed tasks cannot be completed repeatedly or reopened through the status action. Reminder times are stored and shown; automatic delivery is not enabled.
- Fixed the task customer's manager-scope lookup to use the canonical `nova_role` field, so team leads include customers assigned to their active direct reports.
- CRM migration `2026_12_15_000004_create_nova_crm_tables` and task migration `2026_12_15_000005_create_nova_tasks_table` are applied to local MySQL database `laravel` on `127.0.0.1`. No production database was touched.
- Admin and CTV local desktop/mobile views opened for tasks/reminders. Team-lead/expert/consultant scopes, scheduler delivery and mutation flows still need acceptance.
- `NovaCrmDemoSeeder` has populated four synthetic local-only customer profiles and needs, four appointments, care-history entries, and tasks spanning open, in-progress, and completed states. These are demo fixtures, not real customer records.

## Marketing draft slice (2026-12-15)

- `/nova/marketing` implements the manual product selection basket described in A6: ten available properties per page and selections persisted per staff account across pagination.
- If an item leaves approved inventory, the basket now offers targeted cleanup of unavailable items while preserving the account's still-eligible selections.
- The page header is compacted to keep the title, approved-product rule, basket count and compose action visible without the previous long introduction.
- Staff can create and edit their own Facebook, TikTok, or Zalo drafts from selected products. The draft screen supports copying content, then manually recording a published URL after the user posts externally. NOVA does not generate text, connect to social APIs, or publish automatically.
- The basket and draft-to-listing links use additive `nova_marketing_*` tables and only accept products that remain unsold and pass the approved NOVA inventory gate. Draft ownership is scoped to its creator; important draft changes and publish acknowledgements are audited.
- Migration `2026_12_15_000006_create_nova_marketing_tables` is applied to the local development database `laravel`. Role/data-scope and desktop/mobile browser acceptance remain pending.

## Operations report slice (2026-12-15)

- `/nova/reports` summarizes admitted active inventory, intake state, valuation queue, customer lifecycle, match review, tasks/overdue work, upcoming appointments and the current user's own marketing drafts.
- Counts follow the same assigned-user/direct-report branch scope as the intake, CRM and task modules. Consultant accounts do not receive source/valuation queue counts. The report contains no customer/owner identities and no commission calculations.
- Task metrics require both an in-scope assignee and, when linked, an in-scope customer; unlinked personal/team tasks remain counted for their in-scope assignees.
- The report header is compact, keeping the scope/privacy note while reducing introductory space above the metrics.
- No schema change is needed. The route is available to active NOVA roles; visual and per-role browser acceptance remain pending.
- `/nova/transactions` lists legacy sales linked to admitted NOVA inventory for Admin review. It filters by listing/project and date, summarizes recorded transaction and net-received values, and shows recorded participant amounts without recalculating them.
- The transaction desk now offers a read-only reconciliation filter comparing the sum of stored participant amounts with the stored net-received amount (1 VND tolerance), and shows the comparison in each record. This does not derive or apply any commission rates; financial rules remain unresolved.
- Added a separate read-only completeness flag/filter for legacy records with no recorded sale date or no linked primary recorder. It identifies missing fields without asserting a sale is invalid or modifying it.
- The route and Livewire actions require Admin plus a verified NOVA session. No write, allocation, commission calculation, or payout action is exposed. Commission roles and the missing 1% remain unresolved; AI estimates and AI assistance are deferred.

## Audit review slice (2026-12-15)

- `/nova/audit` gives active Admin users a read-only, filterable view of audit events by action, actor, subject and date range. It shows actor/time/reason, before/after values, and recorded session metadata.
- Audit values can include sensitive business fields, so both route and Livewire component require the Admin role and a verified NOVA session. There is no edit/delete/export action.
- No schema change is needed. Browser acceptance and review of individual audit payload completeness remain pending.

## In-app reminders slice (2026-12-16)

- `/nova/reminders` gives each active role a scoped view of due task reminders, overdue work, and appointments in the next seven days. It reuses `nova_tasks` and `nova_customer_appointments`.
- Customers' names/phones are not displayed in this screen. Authorized staff can complete an assigned in-scope task here; the action records the existing customer-care history and audit event in one transaction.
- Role and branch scope mirrors the task desk. No external message or customer notification is sent. Admin and CTV local desktop/mobile reminder views opened; other-role scope and reminder scheduler acceptance remain pending.
- Notification task links use the same assignee-plus-customer visibility rule. If a task is no longer accessible or was removed, its title and body are hidden while the recipient can still mark the notification read.

## In-app notification slice (2026-12-16)

- `/nova/notifications` is a private inbox for the signed-in NOVA staff member, with unread/all filters and individual or bulk read actions.
- `nova:dispatch-reminders` creates one notification for each due reminder assigned to an active NOVA staff profile. A unique task/reminder key makes repeated scheduler runs idempotent.
- The schedule runs every minute when the host invokes `php artisan schedule:run` each minute. It does not send email, SMS, Zalo, push notifications, or customer messages.
- The notification route and read actions require a verified NOVA session and active role. The code is ready, but the local migration could not be applied because MySQL at `127.0.0.1:3306` is not accepting connections; command execution, browser and scheduled-host acceptance remain pending.

## CRM appointment lifecycle hardening (2026-12-16)

- Appointment completion/cancellation now reloads and locks the appointment inside a database transaction, then rechecks customer visibility and permits the change only while the appointment is `scheduled`.
- Appointment status, optional customer-care feedback, and audit history commit or roll back together. Repeated submissions cannot add duplicate feedback or audit events after the first status transition.
- Runtime acceptance remains pending while the local MySQL service is unavailable.

## CRM match review hardening (2026-12-16)

- Confirming or dismissing a customer/property suggestion now reloads and locks the current row, rechecks customer scope, and accepts only the pending `suggested` state.
- The decision and audit event share one transaction, so concurrent/repeated review actions cannot silently replace an earlier decision or leave a partial audit trail.
- The user must still confirm a suggestion before introducing the property to the customer. Role-account and browser acceptance remain pending.

## CRM property introduction tracking (2026-12-16)

- The matching desk and customer CRM can record `confirmed` suggestions as `introduced` after staff manually presents the property to the customer.
- The service rechecks branch scope, locks the match, and verifies the property remains in available NOVA inventory. The status change and audit event are atomic.
- No customer communication is sent. The operations report now shows pending, confirmed, and introduced match counts in the caller's scope. No schema change was needed because `introduced` was already an allowed stored status.

## Appointment outcome follow-up in operations report (2026-12-16)

- The scoped operations report now separately counts scheduled appointments whose time has passed, alongside appointments scheduled within the next seven days.
- Past scheduled appointments are a follow-up queue indicator only; the report does not mark appointments completed, cancelled, or missed automatically. Counts follow the same assigned-customer scope as CRM.
- No schema change was needed. Browser acceptance remains pending.

## Appointment outcome queue in reminders (2026-12-16)

- `/nova/reminders` now lists past scheduled appointments and lets authorized in-scope staff record required outcome feedback or cancel the appointment.
- Completion and cancellation use the existing CRM transaction, which locks and rechecks the appointment/customer scope, permits only the scheduled state, and writes status plus audit/history atomically. Customer identity remains hidden in the reminders screen.
- No schema change was needed. Browser and role-account acceptance remain pending.

## Staff handover before suspension or exit (2026-12-16)

- Admin selects an active recipient and records a reason before suspending or ending a non-admin staff profile.
- Customer assignments, current NOVA listing owners, open/in-progress task assignees, and unread reminders for transferred tasks move in one transaction with per-record audit events. Source attribution and authored/history records are retained.
- Existing direct reports must still be transferred through the management-tree workflow first. No migration was needed; runtime and role-account acceptance remain pending.

## Audit handover review (2026-12-16)

- `/nova/audit` now filters the four staff handover event types as a group, while retaining event, actor, subject and date filters.
- Aggregate handover entries show transferred customer, listing, task and unread-reminder counts. The before/after details retain recipient and final staff status; individual event rows retain each affected record and the handover reason.
- No schema change or audit export was added. Browser acceptance remains pending while the local database is unavailable.

## Closing task reminders on completion (2026-12-16)

- Completing a task now marks its unread reminder notifications as read inside the same transaction as the task state change, care-history entry and audit event.
- The notification history labels completed-task reminders as closed. Other recipients cannot see the notification because inbox queries remain scoped to the signed-in user.
- No schema change was needed. Browser acceptance remains pending.

## Unavailable task notifications (2026-12-16)

- Notification history now checks the task against the same assignee/customer scope as the task desk. Removed or out-of-scope tasks are labeled and have no task link; the recipient can still mark the notification read.
- Existing inbox recipient scoping remains unchanged; no notification deletion or external delivery was added.
- No schema change was needed. Browser acceptance remains pending.

## Notification to task deep link (2026-12-16)

- Available task reminders now link to the exact task in `/nova/tasks`; the task desk validates that ID against the signed-in role's live scope before showing it.
- The linked task is highlighted, with a control to return to the full task list. Removed, completed or out-of-scope tasks do not offer an active-task link from the inbox.
- No schema change was needed. Browser acceptance remains pending.

## Keep reminders aligned with task edits (2026-12-16)

- Editing a task closes unread reminders for the prior reminder time when the reminder time changes or is removed. If only the assignee changes, unread reminders transfer to the new assignee; title edits refresh the unread notification title.
- These notification changes happen in the same transaction as the task update and are included in the task update audit payload.
- No schema change was needed. Browser and recipient-scope acceptance remain pending.

## Staff list role and status filters (2026-12-16)

- Admin can narrow the staff list by NOVA role and profile status, combine the filters with name/code/phone search, and see the matching-to-total profile count. Both organization trees can also be filtered by profile status; recruitment view keeps ancestors visible when a descendant matches. Management branch totals count matching leaders and direct reports, and leader cards show their status.
- The staff overview shows separate counts for pending approval, training, active, suspended, and ended profiles alongside the total; training and pending approval are no longer combined.
- The management and recruitment trees remain unchanged; this adds no KPI, promotion rule, or disciplinary decision.
- No schema change was needed. Browser and role acceptance remain pending.

## Staff approval transition (2026-12-17)

- Admin can move a pending-approval profile into training from either responsive staff-list layout. The service enforces pending approval → training, training → active, and suspended → active; ended profiles remain terminal.
- Each transition is recorded by the existing staff-status audit event. No schema change was needed; browser and role acceptance remain pending.

## NOVA interface density and navigation (2026-12-17)

- The shared NOVA layout applies 12 px data text, clearer input borders/focus states, and visible table row separators. Desktop navigation can collapse to an icon rail and persists the user's choice in browser storage.
- `/nova/valuations` separates the reference register and valuation queue into tabs, keeping each data area within its own view. Other dense screens should be reviewed against this preference as their modules are continued.
- No schema change was needed. Desktop/mobile visual acceptance remains pending.


## Navigation and CRM density slice (2026-12-17)

- Desktop navigation is grouped by overview, property, CRM, work, and administration; the current route opens its group. Collapsed mode retains icon shortcuts for every permitted destination.
- Mobile keeps five quick destinations and adds a grouped All Functions sheet for all permitted routes, including logout.
- Removed the repeated CRM introduction cards and implementation-only copy; compacted shared header and page spacing to keep customer actions and records higher in the viewport.
- No schema or migration change. CRM mockup image was not found in the workspace; the layout follows section A5 and the documented fixed-sidebar/mobile behavior. Local browser and role acceptance remain pending.
- Claude review adjustments: mobile CRM controls use 16 px text, form fields have 12 px horizontal padding, and the desktop title has a 12 px gap from the sidebar toggle. Verified with PHP 8.2 Blade view caching and a fresh Vite build.


## CRM workspace tabs (2026-12-17)

- `/nova/customers` now separates assigned customer needs, product matches, and appointments/care history into three task-focused tabs so the list, matches and care panels do not stack into one long page.
- Row actions switch to the relevant tab; empty states guide staff back to selecting a need or customer. Server-side role and record scope checks remain in place.
- No schema change. Local DB/browser acceptance remains pending.


## CRM workspace tabs (2026-12-17)

- `/nova/customers` separates assigned customer needs, product matches, and appointments/care history into task-focused tabs, preventing these dense panels from stacking into one long page.
- Row actions switch to the relevant tab; empty states guide staff back to selecting a need or customer. Existing server-side role and record scope checks remain in place.
- No schema change. Local database and browser acceptance remain pending.

## Approved listing change requests (2026-12-17)

- Inventory detail lets active NOVA inventory roles submit a reasoned proposal for title, description, legal status, land area, asking price/unit, video link and additional media. One pending proposal is allowed per listing; canonical listing fields remain unchanged until an Admin decision.
- Admin reviews pending proposals in `/nova/inventory` with before/after values. Approval applies proposed data, records asking price as a new history row without overwriting approved final price, and audits the request/review. Rejection records reviewer, note and audit event. Only Admin can review.
- An approved area or asking-price change supersedes the previous approved-final row and returns the verified workflow to `pending_approval`, so the listing leaves inventory until a new price and product approval are completed. Other allowed field changes preserve the approved-final price. Pending suggestions become stale and are recalculated when the listing remains admitted; staff-confirmed or dismissed match decisions are preserved.
- Added `nova_listing_change_requests` as an additive migration and applied it to the confirmed local development database. No demo request was seeded. Live role/browser acceptance remains pending.

## Notification migration applied locally (2026-12-17)

- Applied the previously pending `nova_notifications` migration to the confirmed local development database after Laragon/MySQL became available.
- No reminder dispatch was run, so this step did not generate notifications or modify task data. Browser and scheduled-host acceptance remain pending.

## Inventory detail access audit (2026-12-17)

- Opening an admitted product's detail in `/nova/inventory` writes `listing.inventory_viewed` to the existing NOVA audit log with the actor, listing code/title, timestamp, IP and user agent.
- The event is emitted only by the authorized detail action and does not include owner contact, exact address, or legal notes. No schema change was needed; Admin audit-screen acceptance remains pending.

## CRM detail access audit (2026-12-17)

- Opening a scoped customer's care history in `/nova/customers` records `crm.customer_care_history_viewed`; opening a scoped need's matches from `/nova/customers` or `/nova/matches` records `crm.customer_matches_viewed`.
- Each event records the actor, CRM record ID, timestamp, IP and user agent after the existing role/session and customer/need scope checks succeed. The payload omits customer name, phone, care-history contents and matching details.
- No schema change was needed. Admin audit-screen and role-account acceptance remain pending.

## Audit event labels (2026-12-17)

- `/nova/audit` now renders Vietnamese labels for recorded authentication, staff, intake, valuation, price-reference, CRM, task, marketing and inventory events. Unknown event codes continue to display their stored value.
- Filtering still uses the original event codes, and the audit details remain read-only. No schema change was needed; Admin browser acceptance remains pending.

## Desktop brand and home-screen parity (2026-12-17)

- The desktop content header now carries the same NOVA city-banner artwork used by mobile headers while keeping its existing compact height and page title/notification controls.
- The desktop dashboard now follows the mobile visual direction with the supplied city banner, house artwork, NOVA brand mark, welcome panel, and a compact role-aware quick-access grid. The previous long catalog of explanatory cards was removed; other destinations remain in the role-filtered navigation.
- No schema change was needed. PHP 8.2 Blade view caching and Vite production build pass; desktop/browser role acceptance remains pending.
- Claude review adjustment: enlarge the desktop hero mark, give the notification control an opaque surface, and preserve extra right-side header padding so the banner does not compete with the action.

## Local dashboard route and responsive acceptance (2026-12-18)

- Moved NOVA static images under `public/nova-assets` so the physical asset directory no longer shadows the `/nova` dashboard route in local Laragon/PHP serving. Updated desktop/mobile layout references.
- Wrapped the dashboard's mobile and desktop layouts in one Livewire root element to prevent `MultipleRootElementsDetectedException` on `/nova`.
- Confirmed the Admin dashboard renders at desktop and 390 px mobile widths. Intake, valuation, inventory, customer CRM, and matching desk routes opened in the local Admin session. Captured screenshots in `output/playwright/nova-dashboard-local-desktop.png` and `output/playwright/nova-dashboard-local-mobile.png`; browser console reported no errors.
- Remaining: verify detailed field privacy inside intake/valuation, authorized workflow mutations, and task/reminder scope for team leads, experts and consultants. No schema change.


## Six-role local browser acceptance (2026-12-18)

- Signed in with one synthetic account for each role type and captured the dashboard at 1440×900 and 390×844. Evidence images are local-only under output/playwright/nova-*-dashboard-local-*.png.
- CRM lists followed the expected sample scopes: Admin system-wide, CTV/TP CTV A the CTV branch's two assigned customers, TP CG/Expert the expert branch's customer, and Consultant one assigned customer. Inventory detail shown to CTV omitted owner contact, exact address and detailed legal files. CTV valuation and Consultant intake returned HTTP 403; Expert and TP CG valuation routes opened.
- Admin mobile intake and valuation screens also opened at 390×844 with no browser console errors; local captures are `output/playwright/nova-intake-admin-local-mobile.png` and `output/playwright/nova-valuations-admin-local-mobile.png`. Intake/valuation list rows, tabs and pending states are visible; no business transition was changed during this view check.
- Remaining acceptance: intake submission/review and valuation changes by authorized roles, full mutation checks for CRM/tasks/appointments, task/reminder scope across remaining roles, and the original organization mockup comparison. No schema change.

## Local intake-to-valuation acceptance (2026-12-18)

- As an Expert, submitted one synthetic listing through the intake UI. As TP CG, the same branch scope exposed it for duplicate review; the no-duplicate and verification actions advanced it to `pending_approval` (`Chờ duyệt sản phẩm`) with an audit reason. The synthetic listing code remained stable through the flow.
- This review exposed a missing `App\\Models\\NovaStaffRelationship` import in `NovaListingWorkflowService`; fixed the namespace and repeated the branch-lead review successfully. PHP/Blade runtime was exercised by the real local Livewire request. No migration was needed.
- The Expert valuation queue displayed the verified listing and preserved the original asking price separately. It showed no qualifying independent comparables and explicitly required at least three independently sourced assets. The proposal form requires a rationale and source, so no unsupported price was submitted and no approval/admission was simulated.
- Remaining acceptance: complete the comparison worksheet and independent valuation approval only with three valid, independently sourced real references; then verify product approval and admission. Also continue CRM/task/reminder mutation checks and compare against the original organization mockup when available. No official certificate or government land-price determination is implied.

## Local CRM, task and reminder mutations (2026-12-18)

- On the synthetic Expert customer, created a future call appointment and confirmed it appeared in the seven-day reminder view without customer contact details; canceled the test appointment through CRM afterward. No message was sent externally.
- Created a synthetic customer-linked task with a due time and reminder, then moved it from `open` to `in_progress`. The UI reported audit history for creation; the reminder view showed the future appointment separately from overdue tasks.
- Task creation exposed a missing `App\\Models\\NovaAuditLog` import in `TaskDesk`; fixed it and repeated task creation and status transition successfully. No schema change was needed.
- Remaining acceptance: complete privacy/mutation coverage across all CRM fields and each role's task/reminder assignment scope; avoid marking synthetic work complete as if real work occurred. Continue the valuation worksheet only when at least three independent verified reference sources are available.


## 18/12 source archive review and CRM profile (2026-12-18)

- Reviewed all nine root ZIP archives with `18-12-2026` in their filenames: four 09:11 copies and five 09:12 copies. They contain 50 JPG images and no source-code or Markdown files. The contact sheets for all nine archives were inspected; the `(1)` 09:11 archive's seven images were also opened individually.
- The reviewed images include mobile CRM/screens, two customer-profile mockups (list and detail), brand campaign graphics/icons, and property/building imagery. They are visual/data references; no image was imported as a customer or property record.
- `/nova/customers` now opens a scoped customer profile modeled on the supplied detail mockup. Its overview, need, available matched products, and care/appointment content are separated into tabs. Match cards are limited to still-available inventory; customer need and care data continue using the canonical CRM records. Profile access creates a read audit event; no migration is required.
- Local PHP 8.2 syntax checks and Blade view caching passed. Claude's browser review opened the profile and switched tabs for CTV, consultant, TP CG and Admin; all six role access checks returned expected 200/403 results, with the audit event recorded and zero server errors. No migration was required.

## Task and reminder scope tightening (2026-12-18)

- Task and reminder records are now visible only when the assignee is the current staff member or an active direct report in that lead's branch. If a task links a customer, that customer must also be within the viewer's customer scope. Unlinked personal/team tasks remain visible to their in-scope assignees.
- This closes the previous OR-based scope where access to a customer alone could expose a task assigned outside the viewer's branch. Mutations continue to recheck assignable assignees and linked customer scope.
- No migration. PHP syntax and Blade compilation passed. Claude reviewed six roles: CTV/TP CTV previously saw one out-of-branch assigned task through its customer link; after this change only the in-scope task remains. Admin still sees all eight sample tasks, all routes returned the expected 200/403, and the server logged no errors.

## Intake action visibility by role (2026-12-18)

- In both desktop and mobile `/nova/listings` rows, `Đánh dấu trùng` and `Yêu cầu bổ sung` now appear only for TP CTV, TP CG, CG/Expert and Admin, matching the existing service authorization. CTV still has the allowed `Không trùng · xác minh` action.
- This removes controls that previously opened a form but ended in a server-side 403 for CTV. Server authorization and branch-scoped workflow checks remain authoritative.
- No migration. PHP syntax and Blade compilation are pending; Claude should verify the desktop/mobile role states.

## Intake and inventory screen density (2026-12-18)

- Compact the source-intake and approved-inventory page headers so counters and filters begin higher in the viewport.
- Preserve the key acceptance details: inventory requires verification, Admin approval and an approved final price; owner phone, exact address and legal documents remain in the protected source workflow.
- No schema change. Desktop and mobile role acceptance is delegated to the Claude hook review.

## Protected owner contact: request, approval and time-limited grant (2026-12-21)

- Source: the NOVA Access Control specification set (permission matrix, access policy engine, Admin UI). Owner name and phone of an approved inventory item are now a protected field: the staff member recorded as the source/owner and Admin see it directly; everyone else must request access.
- Flow: in the inventory detail the staff member chooses a purpose, a duration (1 h / 4 h / 24 h) and writes a concrete reason (≥ 10 characters). Admin reviews in the new Trung tâm bảo mật (`/nova/security`, Admin only): approve, reject (reason required) or later revoke (reason required). A requester can never approve their own request; one pending request per person and product, at most five pending per person.
- A grant is per person and per product, expires on its own and is rechecked on every render, so expiry and revocation hide the number immediately. The number is only returned after an explicit "Hiện thông tin liên hệ" action; a forged Livewire call without a grant returns nothing and writes `access.contact_denied`.
- Audit events: `access.requested`, `access.approved`, `access.rejected`, `access.cancelled`, `access.revoked`, `access.contact_viewed`, `access.contact_denied`. Requesters and Admins receive in-app notifications (non-task notifications now render normally in the notification desk).
- New table `nova_access_requests` (request and resulting grant in one row, never deleted). Not yet built from the specification: DENY rules, session management, security alerts, policy versioning, document-original access.

## Personal profile and team pages (2026-12-21)

- Based on the supplied desktop mockups (personal profile, team). `/nova/profile` (every active NOVA role): identity and role, direct manager, own counters (sources submitted, approved into inventory, assigned customers, open tasks), tabs for personal information, own recent actions (from the audit log) and access (role data scope plus own owner-contact requests), and quick actions.
- `/nova/team`: Admin sees every team lead's tree, a team lead sees the direct team with member counters and a ranking by products admitted to inventory, any other role sees only the people in their own team with no counters. No revenue or commission is shown; those stay paused until the commission split is approved.
- No schema change. Not built from the mockups: apartment-specific intake fields (project, tower, unit), avatar upload, KPI and commission panels.

## Source intake: 4-step wizard (2026-12-21)

- Based on the supplied desktop mockup "Nguồn mới". The intake form (`ListingIntake`) is now four steps: Thông tin cơ bản, Thông tin chi tiết, Hình ảnh & Pháp lý, Xác nhận & Gửi nguồn. "Tiếp tục" (and Enter) validates only the current step; the stepper can go back to any step already reached, never ahead. A failed final submit jumps to the first step that has an error. Editing a requested-information workflow opens with every step reachable.
- Look: banner header, pill stepper, chips for transaction and property type, live preview card (photos from the uploaded media, area/frontage/legal chips, asking price) and a short card describing what happens after submission. The preview never shows the exact address or owner contact. Nothing about commission is promised, and no "save draft" is offered because drafts do not exist yet.
- Livewire note: each step section carries its own `wire:key`; without it DOM morphing reuses inputs between steps and `wire:model` stays bound to the previous step's property.
- No schema change. Not built from the mockups: apartment fields (project, tower, unit), map picker, saved drafts, "save to customer contacts".

## Inventory: list + detail split view (2026-12-21)

- Based on the supplied desktop mockup "Căn hộ" (list on the left, detail panel on the right). The same layout is applied to the whole inventory (`/nova/inventory`), with the property-type filter covering apartments, houses, land, villas and premises; no separate apartment table was added.
- List rows: photo with count, "Nổi bật" badge for `vip_tier`, status (Đang bán / Cho thuê / Đã giao dịch), location, bedrooms/WC/area chips, approved final price and price per m² (sale only). Top cards count the visible inventory scope: total, active, sold, for rent. Revenue and trend percentages from the mockup are intentionally not shown.
- Detail panel (docked on wide screens, bottom sheet on mobile): tabs Thông tin chi tiết (image slider, specs, price, description, change proposal, protected owner contact), Hình ảnh, Pháp lý (status only) and Lịch sử (submission, verification, approval, final price, change requests). The history never lists who viewed the product or the owner contact. Selecting a product still writes `listing.inventory_viewed`, so nothing is auto-selected on load.
- No schema change. Not built from the mockup: apartment fields (project, tower, unit code), share action, per-row actions menu.

## Desktop dashboard with role panel (2026-12-21)

- Based on the supplied desktop mockup (dashboard with "Vai trò hiện tại"). `/nova` on large screens now shows: banner with the role panel, overview cards (sources submitted and approved into inventory within 7/30/90 days, customers, open tasks), "Công việc cần xử lý" (sources needing information, overdue tasks, and for the matching roles verification/approval queues, owner-contact requests and change proposals), an activity chart (sources submitted vs new customers, CSS bars) and recent activity from the person's own audit trail. The mobile dashboard is unchanged.
- Data scope: everyone sees their own numbers; Admin sees system-wide numbers (labelled so).
- Role panel: shows the six NOVA roles with the person's own highlighted. It does not switch accounts. Only Admin can click another role to preview that role's shortcut panel; the preview never changes permissions or data and a forged call from a non-admin returns 403. Roles are still assigned by Admin on the staff pages.
- Shortcut panel "Chức năng dành cho …" lists six destinations per role; every link was verified reachable for its own role.
- Not built from the mockup: commission summary, KPI percentage, avatar. Those wait for the commission and KPI rules to be approved. The italic serif subtitle was replaced by the app font because the italic face broke Vietnamese diacritics (the same fix applies to the intake wizard banner).
- No schema change.

## Apartment intake fields (2026-12-22)

- Based on the supplied desktop mockup "Thêm nguồn căn hộ". The intake wizard now adapts when the property type is "Căn hộ": step 1 adds project, tower and unit code; step 2 replaces the land fields with unit type, net (thông thủy) and gross (tim tường) area, floor, bedrooms/WC, balcony direction, view and the lowest negotiable price; step 3 adds red book, sale contract, ownership term and mortgage status. The banner reads "Thêm nguồn căn hộ".
- Storage: new table `nova_apartment_details` (one row per apartment listing, removed if the type is changed away from "Căn hộ"). The canonical `real_estate_listings.area` holds the net area, so duplicate screening, inventory area and price per m² keep working.
- Protected fields: `unit_code` and `negotiable_price` never appear in the preview or in inventory screens (the inventory query does not even select them). Duplicate screening additionally flags the same project and unit code regardless of the written area.
- Inventory: list rows show project and tower; the detail panel shows an "Thông tin căn hộ" block.
- Also added: Vietnamese validation messages and field names for the whole intake form (previously English), and a required "information is accurate" confirmation on new submissions, recorded in the `listing.intake_started` audit event as `accuracy_confirmed`.
- Commission policy and expected-commission panels from the mockup are intentionally not built (the split is still undecided). "Save draft" and the map picker are not built either.
- Deployment note: run `php artisan migrate` (adds `nova_apartment_details`); no existing table changes.
- Lesson: lint the compiled Blade output (`compileString`) before deploying; a glued `@else@if` or `@endif@endif` broke the intake view once.

## Security alerts and failed-login audit (2026-12-22)

- Source: the remaining part of the Access Control specification set (security alerts). Failed sign-ins were not audited before. `auth.login.failed` (who was attempted, never the password) and a single `auth.login.locked` per lockout window are now written; the audit desk has Vietnamese labels for both.
- New "Cảnh báo" tab in the Security Center (Admin only), computed from the audit log on every view, no new table: ≥ 5 failed or locked sign-ins for one staff code in 1 hour (high), ≥ 3 blocked attempts to read owner contact in 24 hours (high), ≥ 8 owner-contact views in 24 hours, ≥ 40 inventory detail views in 1 hour, ≥ 5 distinct sign-in IP addresses in 24 hours (medium). Alerts only flag; they never lock an account. The tab shows the thresholds and links to the audit log.
- Still not built from the specification: DENY rules, session management (list and revoke sessions), policy versioning, document-original access. Alerts have no acknowledge/close state yet; add a table if Admin needs one.
- No schema change.

## Sign-in session management (2026-12-22)

- Source: the remaining "session management" part of the Access Control specification. Sessions are already stored in the `sessions` table (database driver), so no schema change.
- Everyone: Hồ sơ cá nhân → "Phiên đăng nhập" lists the devices signed in to the account (browser and OS, IP, last activity, "Thiết bị này" marker). A person can sign out any other device, or all other devices at once; the current session can only be ended with the normal sign-out.
- Admin: Trung tâm bảo mật → "Phiên đăng nhập" lists live sessions of every NOVA staff member (latest 60). Revoking another person's session requires a reason (≥ 5 characters), signs that device out on its next request, writes `session.revoked_by_admin` and notifies the person (type `security`). Admin cannot revoke their own current session from this list.
- A session id is a credential: it is never rendered. Screens carry an HMAC handle (app key) and the server re-resolves it against the target user's own sessions, so a forged handle for someone else's session does nothing.
- Audit events: `session.revoked_own`, `session.revoked_others`, `session.revoked_by_admin`.
- Not built: revoking sessions automatically on password change (there is no self-service password change yet), concurrent-session limits, device naming.

## Self-service password change (2026-12-22)

- Hồ sơ cá nhân → "Đổi mật khẩu" (every active NOVA role). Requires the current password; the new one needs ≥ 12 characters (same as staff creation), must be confirmed, differ from the current one, not contain the staff code and not be a trivially guessable value. Wrong current-password attempts are rate limited (5 per 10 minutes per person).
- On success every other device is signed out (reuses the session service) and `auth.password_changed` is audited; no password value is ever written to the log. Passwords are still set initially, and reset, by Admin on the staff pages.
- Not built: forgot-password by email/SMS (no verified contact channel yet) and Admin-forced password change on first login.

## Hardening of the failed-login audit (2026-12-22)

- Review finding: `auth.login.failed` stored whatever was typed in the staff-code box, which could be a password pasted into the wrong field. It now stores the code only when it matches a real staff profile; anything else is kept as `không rõ #<8-character keyed hash>` (still groups repeated attempts, cannot be read back).
- New alert rule: ≥ 10 failed or locked sign-ins from one IP address in 1 hour (high), which also catches staff-code guessing.

## Acknowledging security alerts (2026-12-22)

- Trung tâm bảo mật → Cảnh báo: Admin can mark an alert "đã xử lý" with a required note (5–500 characters). The acknowledgement is an audit event (`security.alert_acknowledged`, shown in the audit log) — no new table.
- Each alert has a stable key (rule + person, staff code or IP). An acknowledgement covers activity up to the latest event seen when it was made; any newer matching activity re-opens the alert automatically, so a handled alert can never hide a fresh attack.
- Acknowledged alerts leave the default list and the "Cảnh báo bảo mật" counter; a checkbox shows them again with who handled them, when and why. The key is re-derived on the server from a fresh computation, so a forged call with an unknown key is rejected (404).
- Not built: assigning an alert to another admin, snooze/mute rules, email or push notification of alerts.

## Forced password change for admin-chosen passwords (2026-12-23)

- `nova_staff_profiles.password_change_required_at` is set when Admin creates a new account with a password they typed (staff creation form) and when the CLI `nova:staff-set-password` resets one. Accounts that already existed, or existing website users given a NOVA profile with their own password, are not flagged.
- While the flag is set, `EnsureNovaStaffAccess` sends every NOVA page except Hồ sơ cá nhân to the profile page, which opens on the "Đổi mật khẩu" tab with an explanatory banner. Logout still works. The middleware is also registered as Livewire persistent middleware, so a page that was already open cannot keep acting after the flag is set (this also applies to suspended/ended profiles).
- Changing the password (existing rules: current password, ≥ 12 characters, different, no staff code) clears the flag, signs out other devices and audits `auth.password_changed` with `was_required`.
- Not built: an Admin button to force a change for someone (today it only happens through creation and the CLI reset), password expiry/rotation.

## Admin: force a password change (2026-12-23)

- Quản trị nhân sự → Danh sách: Admin can press "Buộc đổi mật khẩu" on any active / training / suspended person except themselves, with a required reason (5–1000 characters). It sets the same `password_change_required_at` flag as account creation and the CLI reset, so the person is limited to Hồ sơ cá nhân until they choose a new password.
- The person is not signed out and their password is untouched; they get a "security" notification. The action is audited as `staff.password_change_required` with the reason. A person who already has the flag shows "Đang chờ đổi mật khẩu" instead of the button; the server re-checks self-targeting, status and an existing flag, so a forged call is rejected (403).
- Not built: forcing everyone at once, expiry/rotation schedules.

## Draft for the source intake form (2026-12-23)

- "Lưu nháp" in the "Nguồn mới" / apartment wizard stores the typed text (all steps) as one private draft per person (`nova_intake_drafts`, payload encrypted, because it holds the owner's name/phone and the exact address). Nobody else, Admin included, can see or open it.
- Back on Nguồn hàng a banner offers "Tiếp tục nháp" (returns to the step where it was saved; moving forward still validates) or "Xóa nháp". A successful new submission deletes the draft; drafts older than 30 days are deleted when next looked at; an unreadable draft (e.g. rotated app key) is dropped instead of failing the page.
- Never saved in a draft: uploaded photos/documents (chosen again at submission), the accuracy confirmation, and the source/owner identity fields. Draft is for new sources only, not for "Bổ sung hồ sơ".
- Not built: autosave while typing, several drafts per person.

## Login page visual refresh (2026-12-23)

- Desktop: left panel with a deep-emerald gradient, gold glow, night-city skyline and three trust points that only state real behaviour (role-based scope, audited sensitive access, lockout after repeated failures); right side with a light background, faded skyline and a card with a gold accent line. Brand mark uses the existing SVG logo because no logo image exists in the repo. Mobile keeps its layout with an added glow and refined card.

## Search inputs visual fix (2026-12-23)

- Root cause: the global `.nova-ui input { padding-inline }` rule is unlayered, so it beats Tailwind's `pl-*` utilities; the search icon in Nguồn hàng, Kho bất động sản and Danh sách nhân sự sat on top of the placeholder. A matching rule now reserves room for a leading icon. Search boxes in Marketing and Ghép khách were unstyled browser pills and now match the others.
- Reminder for future work: any padding utility on an input inside `.nova-ui` needs a rule in `resources/css/app.css` with enough specificity, or it is ignored.

## Forgot password and Admin password reset (2026-12-23)

- Login page: "Quên mật khẩu?" lets a person type their staff code and send a request to Admin. The answer is the same for every code ("Nếu mã nhân viên hợp lệ…"), so it cannot reveal which codes exist; only active staff get a request, never a duplicate while one is pending, and it is limited to 5 requests per IP and 3 per code per hour. It carries no credential and sends nothing by email/SMS (there is no verified contact channel). Admins get a security notification and the event is audited (`auth.password_reset_requested`).
- Trung tâm bảo mật → "Yêu cầu mật khẩu": Admin sees pending requests and either dismisses one (reason required) or resets the password. A reset requires ticking that identity was checked by another channel (phone call to the saved number, in person) plus a note. The system generates a 16-character temporary password, shows it to Admin **once** (never stored, logged or audited), ends every session of that person, sets the forced-change flag and closes the request. Admin can also reset proactively for any active / training / suspended person from the same tab (replaces the CLI for day-to-day use; the CLI command still works). Self-reset is refused; use the profile page.
- New audit events: `staff.password_reset.admin`, `staff.password_reset_request.dismissed`, `auth.password_reset_requested`.
- Login page now fits short laptop screens (the feature list collapses) and centres its content.
- Not built: self-service reset by email/SMS/OTP (needs a verified channel), request expiry/escalation.

## Demo rules: commission estimate, KPI, DENY policy, original documents (2026-12-23)

Requested for the preview server only ("cứ đặt fake đi, đang demo thôi"). The approved rules still do not exist, so everything below is **made-up, clearly labelled DEMO, and switched off unless `NOVA_DEMO_RULES=true`** (the demo server sets it; `.env.example` keeps it `false`). All numbers live in `config/nova_demo.php`; `app/Services/NovaDemoRules.php` is the only code that reads them. Before go-live replace the numbers with approved rules or delete both files and the call sites.

- **Commission estimate (read-only):** Sổ giao dịch shows a DEMO banner with the estimated total (2% of sale price) and, per sale, a fake split (source 35 / seller 35 / team lead 5 / expert 5 / company 20, total 100). It never writes to the register, never changes legacy amounts and has no payout.
- **KPI & hoa hồng (Demo):** new Hồ sơ cá nhân tab with a monthly target bar (fake targets by role) and the person's own estimated share on sales they sourced or closed.
- **DENY rules (override any grant, Admin exempt):** D1 products priced ≥ 30 tỷ — only Admin sees contact/original papers and others cannot even request access; D2 22:00–06:00 — no contact/original-paper viewing for non-admins. Denials are audited with rule id and `policy` version (`demo-1.0`, also stamped on `access.contact_viewed`); Trung tâm bảo mật → "Chính sách (Demo)" lists the rules read-only.
- **Original documents:** PDFs attached at intake can be opened from Kho bất động sản → Pháp lý by Admin, the source/owner or someone with an approved grant (same gate as owner contact, plus DENY). Served inline through `/nova/documents/{listing}/{index}` (storage path never exposed, no-store, nosniff); each open or refusal is audited (`access.document_viewed` / `access.document_denied`). Images and videos are not treated as originals.
- Still unresolved for production: the real commission split (shares total 99%), role mapping, the real DENY policy, policy versioning workflow, who may see which document.

## Kiểm thử tự động (NOVA)

- Bộ test nằm ở `tests/Feature/Nova` (quy tắc demo, quên/đặt lại mật khẩu, buộc đổi mật khẩu), dùng chung `tests/Concerns/BuildsNovaData.php`.
- PHP của máy dev chưa có `pdo_sqlite` nên dùng MySQL riêng: `CREATE DATABASE nova_test;` rồi chạy `php vendor/bin/phpunit -c phpunit.mysql.xml tests/Feature/Nova`. Test dùng `RefreshDatabase` trên `nova_test`, không đụng DB `laravel` hay `nova_demo`.

## Đối chiếu spec Access Control (c1–c8) — đợt siết bảo mật

Đã làm theo kết quả đối chiếu tài liệu ChatGPT với code:

- **Khóa tài khoản lưu DB:** 10 lần sai mật khẩu trên một tài khoản (bất kể IP) → khóa 15 phút, ghi `auth.login.account_locked`; đăng nhập đúng sau khi hết khóa hoặc Admin đặt lại mật khẩu thì mở lại. (Throttle 5 lần/phút theo mã + IP vẫn giữ.)
- **Đình chỉ / ngừng hợp tác:** xóa toàn bộ phiên đăng nhập của người đó ngay (không chờ lần kiểm tra kế tiếp).
- **Giới hạn tốc độ** 20 lượt/phút khi xem thông tin chủ nhà hoặc mở giấy tờ gốc; vượt ngưỡng ghi `access.rate_limited` và vào cảnh báo.
- **Nhật ký kiểm toán bất biến ở tầng ứng dụng** (model chặn sửa/xóa). Chưa có trigger ở tầng MySQL.
- **Hết hạn quyền xem thông tin:** lệnh `nova:expire-access-grants` (5 phút/lần, cần `schedule:run`) ghi `access.expired` một lần và thông báo cho người xin.
- **Cảnh báo mới:** chặn mở giấy tờ gốc, mở giấy tờ nhiều bất thường, bị giới hạn tốc độ, tài khoản bị khóa.
- **Trung tâm bảo mật:** thêm thẻ nhân sự đang hoạt động / phiên đang mở / cảnh báo mức cao / tài khoản bị khóa; nút "Thu hồi mọi phiên của người này" (bắt buộc lý do, có audit và thông báo).
- **Nhật ký kiểm toán:** bộ lọc "Kết quả" (bị chặn/thất bại vs bình thường) và xuất CSV (Admin, tối đa 5.000 dòng, không kèm dữ liệu trước/sau, chống công thức Excel, có ghi log `audit.exported`).
- **Toàn vẹn dữ liệu nguồn hàng:** bổ sung hồ sơ không còn ghi đè người lấy nguồn và thời điểm nộp đầu tiên; giá chào đổi thì đóng dòng cũ (`superseded`) và thêm dòng mới; tin đã có hồ sơ NOVA không xóa được từ màn hình tin đăng cũ.

- **Quy tắc chặn (DENY) lưu DB:** bảng `nova_deny_rules` + tab "Quy tắc chặn" trong Trung tâm bảo mật. Mỗi quy tắc nhắm một nhân sự hoặc một vai trò, một loại dữ liệu (thông tin chủ nhà / giấy tờ gốc / cả hai), tùy chọn một sản phẩm và thời hạn (1/7/30 ngày hoặc không giới hạn). Thắng mọi quyền đã duyệt, hoạt động cả khi tắt bộ quy tắc demo, không thể nhắm vào Admin; gỡ quy tắc bắt buộc lý do và giữ nguyên lịch sử. Audit: `access.deny_rule_created` / `access.deny_rule_disabled`; lần bị chặn ghi `access.contact_denied` kèm mã quy tắc `R<id>-deny-rule`.
- **Số điện thoại khách hàng (CRM):** ẩn mặc định ở danh sách, hồ sơ và việc cần làm; nút "Hiện số" kiểm tra phạm vi khách của người dùng, giới hạn 30 lượt/phút, ghi `crm.customer_phone_viewed`, có cảnh báo khi xem bất thường. Đây là mức trung gian (không cần Admin duyệt) để nhân sự phụ trách vẫn gọi được; nếu cần đúng ma trận "phải xin quyền" thì dùng cơ chế xin quyền như thông tin chủ nhà.
- **Quyền xem giấy tờ gốc tách riêng:** xin riêng (loại `document.view`), hạn 1 hoặc 2 giờ, Admin duyệt; quyền xem thông tin chủ nhà không còn mở được PDF và ngược lại. Admin và người lấy nguồn/phụ trách vẫn mở trực tiếp (khác tài liệu: ở đó Admin cũng phải xin; để một Admin duyệt cho chính mình bị chặn nên chưa áp dụng). Màn Trung tâm bảo mật gắn nhãn loại quyền cho từng yêu cầu. Mã nhân viên đã cấp không còn sửa được.
- **Form sửa hồ sơ của quản lý** không còn hiện tên/số chủ nhà nếu người sửa không phải Admin/người lấy nguồn/phụ trách; để trống thì giữ giá trị cũ.

Chưa làm (cần quyết định nghiệp vụ hoặc quá lớn): kho sản phẩm theo phạm vi giao/nhóm (hiện mọi nhân sự thấy toàn kho), Admin cũng phải xin quyền xem giấy tờ gốc (cần ít nhất hai Admin), ma trận quyền và phiên bản chính sách, tách Admin vận hành/bảo mật/tối cao và duyệt hai cấp, thực thể "đợt chào bán", nhiều nguồn cho một sản phẩm và quy trình tranh chấp nguồn, bảng đánh số mã nguyên tử, trung tâm kiểm thử bảo mật trên giao diện.

## Đối chiếu mockup giao diện — đợt bổ sung

- **CRM:** chip trạng thái có số đếm + tìm khách theo tên/mã/số; hồ sơ khách có "Phụ trách", ngày tạo, "Gọi điện" (sau khi hiện số), sản phẩm đã giới thiệu, "Nhắc chăm sóc" (mở sẵn form việc), **"Kế hoạch 7 ngày"** (tạo 7 việc, mỗi ngày một việc; không tạo trùng khi kế hoạch đang chạy); thẻ đánh giá phù hợp sơ bộ (ngân sách, tiêu chí cần xác minh) và tin nhắn giới thiệu chỉ sao chép, không kèm địa chỉ/chủ nhà.
- **Nguồn hàng:** chip lọc theo trạng thái có số đếm, phân trang không tải lại trang.
- **Tổng quan:** thẻ "Nguồn đã nộp" / "Đã duyệt vào kho" hiện chênh lệch so với kỳ liền trước cùng độ dài; thêm khoảng 12 tháng.
- **Khung giao diện:** thẻ người dùng (tên, vai trò, menu Hồ sơ/Đăng xuất) ở thanh trên; "Nguồn hàng" sáng trên thanh dưới di động khi ở màn Định giá; nút "Soạn bài từ giỏ" luôn hiện (mờ khi giỏ trống).
- Chưa làm: logo/favicon thật (cần file từ chủ sản phẩm — hiện rơi về chữ), khẩu hiệu và hotline (cần chốt nội dung), bảng xếp hạng/hoạt động nhóm, thẻ "Cấp bậc & quyền lợi", bộ lọc dự án/loại căn ở Kho, lọc loại/giá ở Truyền thông, ô "Hướng nhà" ở form nguồn hàng, "Lịch sử giá" ở Định giá.
