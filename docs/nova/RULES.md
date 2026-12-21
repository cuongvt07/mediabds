# NOVA Living implementation rules

These rules translate the design source into safe implementation constraints. The design source remains authoritative when details differ.

## UI, structure, and feature fidelity

- Treat the NOVA design Markdown, its referenced diagrams/screenshots, and supplied project images as product requirements. Match the documented screens, information hierarchy, navigation, labels, colors, roles, and user flows closely.
- Deliver each module with its user-facing screens in the same implementation slice: list/overview, create/edit flow, loading/empty/error states, permission feedback, and mobile layout where the documented workflow requires them. A module is not complete until the screens and workflow are both implemented and navigation is enabled.
- Use the brand guide in [README (1).md](../../README%20(1).md): emerald `#0f3d2e`, gold `#C9A227`, pale gold `#E3C565`, Be Vietnam Pro, NOVA logos, and the 21 named menu/action icons. Keep text/icon fallbacks until the source image files are present under the app's public asset path.
- Before implementing a screen or feature, map each relevant document section/reference to its route, page/component, role, data, and interactions. Use [UI_IMPLEMENTATION_CHECKLIST.md](UI_IMPLEMENTATION_CHECKLIST.md).
- Do not redesign, omit, rename, or reorder documented elements just for personal preference. If a technical constraint requires a change, keep it minimal and record the difference.
- Follow the documented emerald and gold accents, white/mint surfaces, fixed desktop sidebar, and mobile-first adaptations. On mobile, use the documented compact menu, bottom navigation, step forms, and cards in place of wide tables.
- Build the complete documented interaction states for each delivered flow: loading, empty, validation, error, permission denied, confirmation, and success. Keep workflow states and allowed actions consistent with the business rules.
- Use supplied property photos as listing content. Do not mistake them for UI mockups. When a referenced interface image or diagram is not available in the repository, follow its written description and note the missing visual reference rather than inventing exact details.
- Keep the supplied design document as the source of truth; add implementation checklists and screen mappings in this folder without silently changing requirements.

## Data and architecture

- Build Nova as an additive layer in the existing Laravel application; do not replace or rename legacy tables.
- Reuse `users` for authentication, `real_estate_listings` as the canonical property record, `customers` for CRM contacts, and existing customer work and sale tables where their fields fit.
- Put Nova-specific workflow data in `nova_*` tables and link it to the existing record IDs. Keep one property ID/code through updates.
- Keep recruitment origin separate from current management history. Do not rewrite a recruiter's origin when a manager changes.
- Do not make a property visible in Nova inventory until it is verified, approved, and has an approved final valuation.
- Keep asking price, verified transaction price, government reference price, AI estimate, expert proposal, and approved final price as distinct records.
- Keep the standards-guided comparison estimate as its own price type. It is a calculation from verified comparables and assessor-entered adjustments, not AI output; it remains a reference until a person submits and independently approves the final-price proposal.

## Permissions, privacy, and audit

- Enforce role and data-scope checks on the server for every read or write. A hidden button is not authorization.
- Keep Nova separate from the existing phone-only web login. The initial Nova sign-in uses employee code + the linked account's password, rejects the known default password `password`, rate limits attempts, requires an active staff profile, and marks a Nova session verified for eight hours. OTP remains out of scope until an SMS provider is chosen.
- Return only fields the active role may see. Protect owner phone numbers, exact addresses, and legal documents with explicit permissions.
- Record actor, time, reason, and before/after values for approval, transfer, status, and financial changes.
- AI may analyze and suggest. A person must confirm extracted property data and approve prices; AI must not contact customers, publish content, or transfer ownership on its own.
- Keep staff and business records with history; use statuses and handover flows instead of hard deletion.

## Decisions that remain open

- Staff code prefix is `NS` or `NV`. Keep the code nullable/configurable until the user chooses one.
- The first Nova Admin is provisioned through the interactive `nova:bootstrap-admin` CLI command, not through a public route. The command sets the selected existing `users` account password. New staff accounts created in the four-step form get their password once; linking an existing account preserves its current shared password.
- Commission shares currently total 99%, and the role mapping is unresolved. Do not calculate or pay Nova commissions automatically until the full split is approved.
- Product approval authority is unresolved. Current service code limits admission to a Nova admin as the conservative interim rule; do not broaden it without an approved decision.
- The exact CG role definition, promotion/KPI/discipline criteria, customer self-service, and AI module scope are not finalized.
- The existing Apps Script application has only been confirmed at its login screen. Do not assume its internal behavior or data model.

## Delivery

- Follow the documented roadmap: inventory current state, authentication and permissions, staff/org trees, property intake and inventory, CRM and matching, valuation/AI, then work/KPI/commission and operations.
- Keep migrations additive and reversible. Do not apply migrations to an environment until its target database is confirmed.
- Do not put credentials or personal customer data in source, logs, sample docs, or public API responses.

## Demo-only exception (2026-12-23)

`config/nova_demo.php` holds invented commission, KPI and DENY numbers for the preview server. They are read-only estimates, labelled DEMO and enabled only with `NOVA_DEMO_RULES=true`. The rule above still stands for real operation: do not calculate or pay commissions from them, and keep the flag off in production.
