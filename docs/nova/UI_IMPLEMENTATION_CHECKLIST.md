# NOVA UI implementation checklist

Use this checklist for each screen or user flow so the implementation stays aligned with the design Markdown and visual references.

## Implemented screen mapping

| Reference | Route / component | Implemented behavior | Remaining validation |
|---|---|---|---|
| Design source sections 0, 8.3, 10: employee-code sign-in and emerald–gold identity | `/nova/login` — `Nova\Auth\Login` | Employee code + linked account password, active profile, rate limit, generic credential error, responsive emerald–gold layout | Original login screenshot is not in the workspace; confirm visual comparison if supplied. Validate against active/inactive accounts after migration. |
| Written responsive shell guidance | `/nova` — Nova layout + home | Fixed desktop sidebar, compact mobile bottom navigation, account identity, staged module placeholders | Local Admin dashboard opens at desktop and 390 px mobile widths; role-specific screenshots and task/reminder acceptance remain pending. |
| Design source sections 2, 3, 8.3 and 12: three staff views, direct reports, four-step creation, two separate relationships | `/nova/staff` and `/nova/staff/create` — `Nova\StaffManagement` and `Nova\StaffCreate` | Management tree, recruitment tree, responsive staff list, role/status badges, transfer modal, handover modal, four-step form and confirmation; staff list filters by role/status, both trees filter by status while retaining recruitment ancestry, overview counts each lifecycle status separately, and Admin can advance a pending profile into training under a server-enforced transition flow | Compare desktop/mobile output with the original organization image when available. Test handover recipient scope, audit history and status outcomes with role accounts. |
| Design source property intake and verification flow | `/nova/listings` — `Nova\ListingIntake` | Shared source form, scoped listing/workflow creation, duplicate suggestions, private media upload, information-request edits preserving the listing identity, verification and rejection transitions | Local synthetic Expert submission and TP CG duplicate-review/verification actions succeeded; workflow identity remained stable. Fix verified a missing staff-relationship model import. File access protection, exact-address/contact privacy across intake and desktop/mobile behavior still need acceptance. |
| Design source inventory flow: approved products only, searchable by location/price/type | `/nova/inventory` — `Nova\InventoryDesk` | Read-only cards use the canonical legacy listing plus NOVA-approved workflow and approved-final valuation; filters cover search, property type, transaction type, province, price range and availability. Shows listing photos when present and keeps owner contact, exact address and legal notes out of inventory details. | Admin and CTV local views opened; CTV inventory detail omits owner contact, exact address and legal notes. Intake/valuation workflow privacy and mutation acceptance remain pending. Verify actual product photos resolve from public listing image fields. |
| Design source A4: expert pricing, independent final-price approval, product admission and price references | `/nova/valuations` — `Nova\ValuationDesk`; product action in `/nova/listings` | Verified queue, rationale/source-bearing expert proposal, separate asking/final history, different-person approval/rejection, Admin product admission after approved final price; reference register captures comparison facts, provenance, source party, observed date and computed price/m² with separate verification. The comparison worksheet selects 3–5 distinct source parties, records valuation date and sample suitability, gathers per-factor absolute/percentage adjustments and rationale, applies the prescribed group sequence, requires 100% weights and conclusion rationale, and blocks indicated prices outside the 15% control. Result evidence stores calculations and snapshots. | Local synthetic listing reached the Expert queue; no qualifying independent comparables were available, so no unsupported estimate was submitted. Continue proposal, independent approval and admission acceptance with at least three valid sources. Use only independently verified real source data to accept the estimate flow. No official valuation certificate or state land-price determination is implied. |

## Before implementation

- [ ] Read the relevant sections of `NOVA_THIET_KE_TONG_HOP.md` and `RULES.md`.
- [ ] Locate the referenced screenshot/diagram or project image. Confirm whether it is a UI reference or property content.
- [ ] Map the reference to route, navigation item, page sections, fields, actions, user roles, data sources, and responsive behavior.
- [ ] List all allowed states and transitions, including what happens when a user lacks permission or required data is missing.
- [ ] Identify unresolved rules and keep their behavior uncommitted/configurable.

## Match the documented design

- [ ] Preserve the documented page hierarchy, menu placement, tabs, labels, role badges, member counts, and drill-in behavior.
- [ ] Use the emerald/gold identity with white/mint surfaces and a clear contrast hierarchy.
- [ ] Keep desktop navigation and page density consistent with the reference; make mobile navigation compact and use bottom navigation, step forms, and cards where the document calls for them.
- [ ] Use real supplied listing photos for property content. Do not substitute unrelated stock imagery when source photos exist.
- [ ] Keep terminology consistent across UI, API, validation messages, status labels, and documentation.
- NOVA screens use a compact 12 px data-text baseline, visibly bordered input controls and separated table rows. Desktop navigation can collapse to an icon rail and remembers the user's choice. Split screens with distinct dense work areas into task-oriented tabs so users only scroll within the selected area; preserve mobile touch target sizing.

## Match the documented behavior

- [ ] Show only routes, fields, and actions allowed for the signed-in role and organizational scope.
- [ ] Enforce permissions on the server; hiding a control in the browser is not enough.
- [ ] Keep property intake, duplicate screening, verification, valuation, and inventory approval as distinct steps.
- [ ] Require a human confirmation step wherever AI extracts, matches, values, or drafts information.
- [ ] Include loading, empty, error, validation, permission-denied, confirmation, and success states for the delivered flow.
- [ ] Record required audit events for approvals, transfers, important status changes, and financial actions.

## Review before calling a screen complete

- [ ] Compare the rendered screen with the referenced image and Markdown at desktop and mobile widths.
- [ ] Check every listed action and state, not only the initial page view.
- [ ] Record any missing reference image, unresolved product decision, or unavoidable visual difference in the implementation notes.

## CRM implementation note

See `/nova/customers` for customer profiles, need capture, care history and appointments. `/nova/matches` is the dedicated workspace for active customer needs, on-demand matching, criteria review, and staff confirmation or dismissal. It reuses `customers` and `customer_works`; additive tables store needs, appointments and explainable match suggestions. The matching page scopes customer records to the assigned user or direct active reports in the correct branch and excludes products that no longer pass the admitted inventory/available-product filter. Staff can record a confirmed property as introduced after presenting it manually; NOVA does not contact customers. The action rechecks inventory and branch scope and records an audit event atomically. Appointment completion/cancellation locks and rechecks the record, accepts only the `scheduled` state, and writes optional care feedback and audit history atomically. Match review also locks the suggestion and commits its decision and audit event together, accepting only the pending `suggested` state. CRM scope spot-checks pass across all six local role types. The 2026-12-18 customer-list and customer-detail mockups were checked from `phong phát land [18-12-2026 09_11] (1).zip`; `/nova/customers` now has a compact customer profile with overview, need, eligible matches, care history and appointments tabs. The profile rechecks customer scope and audits access. Further field-level privacy and full role mutation acceptance remain pending. Customer needs can match admitted inventory on demand, and inventory admission creates reverse suggestions. Approved listing edits stale and recalculate undecided suggestions; confirmed and dismissed decisions remain intact. Area or asking-price edits require renewed final-price and product approval before the listing re-enters inventory.

## Work and reminder implementation note

See `/nova/tasks`. Work items can be assigned within the active management branch, optionally linked to a visible customer and need, given a due time and reminder time, edited with before/after audit values, and moved through open, in-progress and completed states. Status transitions share one server-side workflow; completion writes customer-linked work to the legacy `customer_works` timeline and records an audit event atomically, and the completed state cannot be applied repeatedly. Migration is applied locally; Admin and CTV task lists opened at desktop/mobile widths. Expert task creation and open-to-in-progress succeeded locally after fixing a missing `NovaAuditLog` import. Team-lead and consultant scope plus remaining mutation states still need acceptance.

## Marketing draft implementation note

See `/nova/marketing`. The selection basket persists by account across ten-item listing pages and admits only available, approved NOVA inventory. Staff can manually write/edit drafts for Facebook, TikTok or Zalo, copy the text, publish outside NOVA, and save the resulting URL. Drafts are private to their creator. No AI generation or automatic publishing is wired in. The additive migration is applied to the local development database; browser and role acceptance remain pending.

## Operations report implementation note

See `/nova/reports`. This screen aggregates admitted inventory, permitted source/valuation queues, scoped customer needs/match outcomes, scoped tasks and appointments, and the signed-in user's marketing drafts. It shows counts without customer or owner identifying details and does not calculate commission. The appointment card separates the next-seven-day schedule from past scheduled appointments that still need an outcome; it does not change appointment status automatically. No AI output is used. Browser and role-specific acceptance remain pending.

## Audit review implementation note

See `/nova/audit`. The screen is read-only and Admin-only because before/after records and session metadata can contain sensitive business information. Filters cover event group, event, actor, subject and dates. The handover group includes the staff-level summary and each customer, listing and task event; the summary shows transferred counts, recipient/status in before/after details, and reason. No audit retention or export action is exposed. Browser acceptance remains pending.

## In-app reminders implementation note

See `/nova/reminders`. It summarizes scoped task reminders, overdue tasks and upcoming appointments without customer contact details. Authorized staff can complete an assigned in-scope task; the action records customer-care history and an audit event transactionally. Past scheduled appointments appear in a separate outcome queue: staff can record required feedback as completed or cancel the appointment, using the CRM service's locked status transition and audit behavior. It does not send push messages or contact customers. No migration is needed; Admin and CTV reminder views opened at desktop/mobile widths. Expert view showed the synthetic future appointment without contact details; its create/cancel flow succeeded through CRM. Other-role scope and scheduler delivery still need acceptance.

## In-app notification implementation note

See `/nova/notifications`. Due task reminders are delivered to the assigned active NOVA staff account in the inbox and deduplicated by task plus reminder time. Staff can mark individual or all messages read. Completing a task closes its unread reminders in the same transaction, and history labels those reminders as closed. Available tasks deep-link to the exact task; the task desk rechecks its current role scope and highlights it. Removed or out-of-scope tasks remain in history without a task link and can still be marked read. The layout shows the unread count. This is an internal database-backed inbox; the host must invoke `schedule:run` each minute. No external delivery or customer messaging is enabled. Browser and scheduler acceptance remain pending.

## Transaction register implementation note

See `/nova/transactions`. The Admin-only screen reads legacy sale records linked to products admitted into NOVA inventory. Search and date filters, summary totals, stored sale fields, and legacy participant amounts are displayed as recorded. Read-only filters flag missing sale dates/primary recorder links and compare the sum of stored participant amounts against the stored net-received amount with a 1 VND tolerance; they do not decide a sale is invalid or calculate commission rates. The screen does not create or edit sales, allocate payouts, or transfer funds. Commission role mapping and the missing 1% remain unresolved; browser and Admin-role acceptance remain pending.

Local screen data: `NovaCrmDemoSeeder` provides synthetic customer/need/appointment and task examples on a loopback development database only. It includes no real customer data.

Mobile usability update: CRM and task controls now use 44px minimum touch targets on narrow screens and 16px form text to avoid small tap targets and browser focus zoom. This follows the written mobile-first guidance; visual comparison with original screen images is still pending where those images are unavailable.


### Menu và mật độ giao diện CRM

Menu desktop được gom theo Tổng quan, Bất động sản, CRM & khách hàng, Công việc, Quản trị & báo cáo; nhóm của trang hiện tại tự mở. Khi thu gọn, các lối tắt biểu tượng vẫn truy cập được. Trên mobile, thanh điều hướng nhanh có mục Tất cả mở bảng chức năng theo nhóm; đăng xuất nằm trong bảng này. CRM bỏ banner giới thiệu lặp với tiêu đề trang, rút gọn khoảng đệm và giữ thao tác/dữ liệu chính ở phần đầu. Ảnh mockup CRM riêng chưa có trong workspace, nên bố cục bám mô tả A5 và quy tắc sidebar/mobile của tài liệu tổng hợp.
