---
name: nova-living
description: Use for implementing, reviewing, or changing the NOVA Living real-estate system in this Laravel repository. Covers project docs, legacy database reuse, staff and property workflows, authorization, valuation, audit, and unresolved business rules.
---

# NOVA Living project skill

Use this skill when working on NOVA Living features in this repository.

## Before changing code

1. Read `docs/nova/README.md`, `docs/nova/ROADMAP.md`, `docs/nova/RULES.md`, `docs/nova/UI_IMPLEMENTATION_CHECKLIST.md`, and `docs/nova/DATABASE_MAPPING.md`.
2. Read the relevant section of `NOVA_THIET_KE_TONG_HOP.md`; treat it as the product source of truth.
3. Locate and inspect the relevant screenshots, diagrams, and supplied project images before implementing UI. Map each reference to page structure, roles, content, and interactions.
4. Inspect the existing Laravel model, migration, route, and authorization pattern before adding a parallel implementation.
5. Check whether a requested business rule is still open. Preserve it as configurable or leave the dependent behavior unimplemented; do not invent a final decision.

## Implementation guidance

- Extend the existing application and reuse legacy `users`, `real_estate_listings`, `customers`, work, and sales records when their meaning matches.
- Put new Nova persistence in additive `nova_*` migrations and models. Do not duplicate canonical property or customer records.
- Put business transitions and permission checks in server-side policies/services. Routes and UI must call those checks rather than writing workflow state directly.
- Keep the two staff relationships distinct: fixed recruitment origin and dated, approval-aware management history.
- Keep property workflow and price history explicit. Admission to inventory requires verification, product approval, and an approved final price.
- Do not overwrite the legacy asking price with an AI or approved valuation. Keep price provenance, reviewer, date, rationale, and audit trail.
- Scope every list and mutation to role and organizational branch. Mask sensitive owner/contact fields unless the caller is authorized.
- Keep Nova behind its dedicated employee-code + linked account password login, active-profile middleware, and an eight-hour verified session. Reject the known default password `password`. Do not route Nova through the site's phone-only login; OTP remains unimplemented until an SMS provider is chosen.
- AI output is a proposal only. Require human confirmation for extracted data and pricing; never let AI publish or message customers automatically.
- Do not implement automatic Nova commission calculations while the split totals 99% and role mapping is unresolved.
- Match the documented interface, structure, navigation, labels, emerald/gold identity, and responsive behavior closely. Do not redesign or omit documented elements by preference.
- Deliver each module together with its screens and interaction states. Use the brand guide in `README (1).md` for the official emerald/gold values, Be Vietnam Pro, logo variants, favicons, avatar, and the 21 SVG/PNG icon names. Keep fallbacks while those image files are absent from the application public path.
- Follow all documented user flows and states for the delivered feature. If a referenced visual is missing, follow the written description and report the missing reference rather than guessing exact visual details.
- Treat ZIP listing photos as property content, not interface screenshots; use the supplied photos instead of unrelated stock imagery for matching property listings.

## When finishing a change

- Summarize the files and workflow changed, and distinguish code/schema work from anything actually migrated or deployed.
- Keep the supplied design source intact unless the user explicitly requests a product-document update.
- Note validation gaps plainly. Avoid claiming a migration or production workflow works before it has been run in the intended environment.
