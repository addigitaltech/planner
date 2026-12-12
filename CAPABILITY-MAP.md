# Planner capability map — review draft

**Status:** Review-ready draft; not approved. This file records the approved capability identifiers and build order. It does not authorize implementation, deployment changes, seeding, or external service actions.

| Stable capability id | Responsibility | Depends on |
|---|---|---|
| `identity-admin` | Session login, panel access, user/role administration, least-privilege access, and guarded preview administrator setup. | — |
| `catalogue-pricing` | Catalogue and dependency configuration, pricing versions, packages/discounts where approved, deterministic server-side quote calculation. | — |
| `customer-planner` | Customer configuration journey, question answers, estimate presentation, save/resume, and enquiry submission. | `catalogue-pricing`; panel/catalogue permissions from `identity-admin` for staff operations. |
| `enquiry-quotation-delivery` | Enquiry operations, quotation preparation and delivery, customer accept/decline, and project handoff. | `customer-planner`; `identity-admin`; `catalogue-pricing`. |
| `project-finance-preview` | Project and milestone tracking, finance permissions and records, and safe preview payment behavior. | `enquiry-quotation-delivery`; `identity-admin`. |
| `preview-qa` | Operational preview build/deployment verification and end-to-end quality checks on the approved free services. | All preceding capabilities. |

## Approved dependency and build order

1. **Foundations:** `identity-admin` and `catalogue-pricing`.
2. **Customer journey:** `customer-planner`, then enquiry submission and operations under `enquiry-quotation-delivery`.
3. **Commercial handoff:** quotations and project handoff under `enquiry-quotation-delivery`, alongside `project-finance-preview`.
4. **End-to-end verification:** `preview-qa` after all prior capabilities.

The table expresses capability dependencies; it does not change the approved sequence. The quotation/project-handoff work precedes project-finance-preview within the third stage. No implementation plan or task breakdown is included in this specification-phase package.

## Prototype assumption and boundaries

The approved prototype is an operational preview of the application using clearly labeled demo catalogue data. It is not a separate static mockup. The permitted infrastructure is a free Render preview service and a separate free Neon PostgreSQL database only. No cPanel, production database, main website, DNS change, live payment gateway, or real payment transaction is in scope.

## Draft basis and review gate

These draft specs synthesize six source audits. They distinguish audited source behavior from proposed missing work and leave unresolved policy choices visible as questions. Source audits did not execute application behavior. The current preview facts and qualification are recorded in `SPEC-preview-qa.md`; the presence of a deployed seeder is not evidence that it has run. Human review and approval are required before planning or implementation.