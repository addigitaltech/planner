# AD Smart Project Planner preview completion task list

Completed tasks are checked. Each implementation task follows its own test, independent review, and commit cycle. Merge to `main`, Render deployment, migration, and seeding remain separate release gates. See the [full implementation plan](plan.md) for test names, file lists, interfaces, and release gates.

## Test foundation

- [x] 1. Establish isolated PHPUnit harness.

## Identity and admin

- [ ] 2. Enforce panel and role-resource gates.
- [ ] 3. Protect user and Super Admin lifecycle actions.
- [ ] 4. Make preview-seed target checks independently testable.

## Catalogue and pricing

- [ ] 5. Complete dependency and required-page administration.
- [ ] 6. Make pricing deterministic and complete admin validation.
- [ ] 7. Add package-item synchronization.
- [ ] 8. Add package administration.
- [ ] 9. Add discount administration.

## Customer planner

- [ ] 10. Validate planner steps, answers, and customer-facing estimates.
- [ ] 11. Make resume, retry, and upload handling safe.

## Enquiry, quotation, and delivery

- [ ] 12. Make quotation decisions and project handoff atomic.

## Project and finance preview

- [ ] 13. Enforce finance permission boundaries.
- [ ] 14. Fail closed on every preview payment-provider path.

## Preview QA and release

- [ ] 15. Add the default-off private preview seed hook.
- [ ] 16. Verify and release the preview candidate.
