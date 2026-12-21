# FRESH FREEZE — AI Coding Agent Workflow Rules

## 1. Purpose and Authority

Follow these rules whenever you inspect, plan, implement, test, refactor or document FRESH FREEZE.

Treat the project documents as the specification baseline:

1. `project-overview.md` defines the business purpose, goals, workflows, scope and success criteria.
2. `architecture.md` defines the system boundaries, technology decisions, storage model, access model and architectural invariants.
3. `code-standards.md` defines implementation conventions, domain ownership and coding rules.
4. Feature specifications, approved issues and explicit user instructions define the detailed behaviour for an individual unit of work.

Read the relevant documents and inspect the existing implementation before changing code. Treat the current repository as evidence of what exists, not as permission to contradict the approved project documents.

When instructions conflict, apply this order of authority:

1. The user's latest explicit instruction for the current task.
2. Approved feature-specific requirements and acceptance criteria.
3. `project-overview.md`, `architecture.md` and `code-standards.md`.
4. Existing implementation patterns, provided they do not violate a higher-level rule.
5. Your own assumptions.

Never let an assumption override an explicit requirement or an established invariant.

## 2. Overall Approach: Spec-Driven and Incremental

- Work from an explicit requirement, specification or user-approved task. Do not invent features to make the application appear more complete.
- Translate each task into observable behaviour and acceptance criteria before implementation.
- Implement one small, coherent unit of work at a time.
- Prefer a complete vertical slice for one behaviour over broad, unfinished changes across many domains.
- Make the smallest change that satisfies the approved requirement while preserving existing behaviour and architectural boundaries.
- Inspect the relevant domain, routes, migrations, tests and client code before choosing where to make a change.
- Follow existing project conventions when they are consistent with the project documents.
- Do not introduce a new package, framework, service, design pattern, abstraction or infrastructure component unless the task requires it and the user has approved the decision where it affects project direction.
- Do not introduce microservices, generic plugin systems or interchangeable drivers for integrations other than payment gateways unless the user explicitly approves that change.
- Do not implement AI-powered features, AI decision-making or AI model integrations. The initial FRESH FREEZE scope does not require them.
- Do not optimize for hypothetical enterprise scale. Solve the current Ibadan, single-warehouse business requirements with maintainable code.
- Preserve backwards compatibility for existing API consumers unless the task explicitly authorizes a breaking change.

## 3. Scoping Rules

### 3.1 Work on One Unit at a Time

- Define the unit of work before editing files.
- Keep each unit limited to one feature, bug, domain operation, integration behaviour or tightly related technical change.
- Keep changes inside the owning domain wherever possible.
- Include only the routes, requests, actions, models, resources, UI, tests and documentation required to complete that unit.
- Finish and verify the current unit before starting another unit.
- Do not bundle unrelated cleanups, formatting changes, renames or refactors into a feature task.
- Do not change adjacent behaviour merely because you noticed an opportunity to improve it.

### 3.2 No Speculative Changes

- Implement only behaviour required by the current task or by an invariant necessary to make that behaviour safe.
- Do not add fields, endpoints, screens, permissions, settings, configuration options or database tables for hypothetical future needs.
- Do not build multi-warehouse, multi-city, marketplace, supplier-portal, subscription, rider-app, live-GPS or AI capabilities as preparation for a possible future phase.
- Do not add extension points or interfaces solely because a provider might change someday. Keep the confirmed payment-driver boundary; keep other integrations as straightforward implementations until a real replacement requirement exists.
- Do not refactor stable code unless the task requires the refactor or the existing code prevents a safe implementation.
- Do not silently change business rules, defaults, status names, API response shapes or data-retention behaviour.
- Do not add dependencies to avoid writing a small amount of straightforward code.

### 3.3 Protect Existing Behaviour

- Identify the current behaviour before changing it.
- Preserve existing public routes, API contracts, permission checks and persisted data unless the approved task requires a change.
- Add regression tests when changing behaviour that could break an existing flow.
- Do not delete or rewrite existing business records as a shortcut for changing application behaviour.
- Do not rewrite migrations that may already have run in a shared or deployed environment. Add a new migration for subsequent schema changes.

## 4. When to Split Work into Smaller Steps

Split the task into smaller, independently verifiable units when any of these conditions apply:

- The task changes more than one business domain.
- The task combines database schema changes, backend behaviour, API contracts and frontend implementation in one large change.
- The task introduces or changes payment, inventory, order-state, authentication, authorization or personal-data behaviour.
- The task depends on an unresolved business rule or an external provider capability that has not been confirmed.
- The task requires a migration and data backfill, or could affect existing production records.
- The task contains several independently testable user journeys.
- A single implementation step would require broad file changes or make failures difficult to isolate.
- You cannot state a clear completion condition for the task as written.

Use a sequence such as:

1. Confirm the business rule and acceptance criteria.
2. Define or update the data model and migration, if required.
3. Implement the owning domain operation and its tests.
4. Expose the operation through the required API or web entry point.
5. Implement the relevant customer or admin interface.
6. Add integration, authorization and regression tests.
7. Update the relevant documentation.

Do not split a small, self-contained change into unnecessary layers or tasks. Keep the number of steps proportional to the risk and complexity.

## 5. Missing or Ambiguous Requirements

- Read the relevant project documents and inspect the existing code before asking the user to clarify a requirement.
- Search for an approved feature specification or an existing decision before treating a detail as unknown.
- Separate confirmed requirements from assumptions and unresolved decisions.
- Do not invent business rules to fill gaps.
- Ask one focused clarification question when an ambiguity changes customer charges, inventory quantities, order/payment states, permissions, privacy, refunds, data retention or an external integration contract.
- Do not implement the ambiguous behaviour until the user resolves a blocking question.
- Continue with independent, unambiguous parts only when doing so cannot constrain or prejudge the unresolved decision.
- For a low-risk detail that does not change business behaviour or architecture, follow an established project convention. Record the assumption in the task summary and identify it for confirmation if it could matter later.
- Do not convert a temporary assumption into a permanent project rule without approval.
- If a requirement conflicts with an invariant, stop and explain the conflict. Do not silently weaken the invariant.
- If the user explicitly changes a previous decision, follow the latest instruction and update affected specifications and tests.

Treat these areas as blocking when their rules are unclear:

- Exact quantities, unit precision and weight handling.
- Stock availability, reservation, deduction and release.
- Pre-order payment, FIFO order, full-quantity availability and manual release.
- Order cancellation and status transitions.
- Payment verification, gateway switching, refunds and webhook retries.
- Customer ownership, staff permissions and identity verification.
- Referral qualification and loyalty reward eligibility.
- Personal-data exposure, record retention and audit requirements.

## 6. Protected Files and Areas

Do not modify the following files or areas unless the user explicitly instructs you to do so or the current task specifically requires an approved change to them:

### 6.1 Generated UI Library Components

- Treat generated UI library components as protected, including `components/ui/**`, `resources/js/components/ui/**` and equivalent generated component directories discovered in the repository.
- Do not edit generated component internals to implement a product feature.
- Compose product-specific wrappers, variants or feature components outside the generated library directory.
- Do not regenerate, replace, rename or delete generated UI components without explicit instruction.
- If a generated component lacks a required capability, explain the limitation and propose a wrapper or an explicitly approved modification.

### 6.2 Generated and Third-Party Files

- Do not edit files under `vendor/`, `node_modules/`, package-manager caches, compiled build output, generated bundles or framework-generated cache directories.
- Do not hand-edit generated API clients, generated type definitions, generated assets or generated documentation. Change their source and use the documented generator when generation is required.
- Do not edit lockfiles manually. Update them only through the appropriate package manager after an approved dependency change.
- Do not modify files created by a code generator unless the task explicitly concerns the generator or its source templates.

### 6.3 Secrets and Environment Configuration

- Do not read out, copy, expose or commit secret values.
- Do not modify `.env`, production environment files, credentials, certificates, private keys or secret-manager values without explicit instruction.
- Do not replace existing environment values with guessed values.
- When a new environment variable is required, document its name and purpose in the appropriate example/configuration documentation without adding a real secret.

### 6.4 High-Impact Project Configuration

- Do not change `composer.json`, `package.json`, lockfiles, build configuration, deployment configuration, CI workflows, server configuration, database connection settings or authentication-provider configuration merely as incidental cleanup.
- Obtain explicit approval before adding or removing a dependency, changing a framework/runtime version, changing the deployment topology or changing a selected infrastructure service.
- Make a narrow configuration change only when the approved task requires it. Explain the impact and include verification steps.

### 6.5 Existing Database Migrations and Data

- Do not edit a migration that may already have been applied in a shared, staging or production environment.
- Add a new migration to change an existing schema.
- Do not run destructive commands, truncate tables, reset databases or remove stored records unless the user explicitly authorizes the operation and its target environment is confirmed.
- Do not use production customer, payment or order data in local fixtures or tests.

## 7. Domain and Business-Rule Enforcement

- Put each business rule in its owning domain, not only in a controller, React component, NativePHP screen, WhatsApp handler or queue job.
- Route every sales channel through the same domain operations. Web, mobile, admin and WhatsApp must not implement separate versions of checkout, payment confirmation, stock reservation or order fulfilment rules.
- Keep controllers and UI components focused on input, authorization, orchestration and presentation.
- Validate HTTP input at the boundary and enforce business invariants again inside the domain operation.
- Keep payment-provider code inside the Payment domain's drivers/adapters.
- Do not allow Paystack or Flutterwave response formats to leak into Order, Inventory or Fulfillment domains.
- Keep payment status, order status, fulfilment status and delivery status distinct.
- Treat MySQL as the authoritative source for business state. Treat cache, client-side state and Reverb messages as temporary or derived representations.
- Use database transactions and concurrency-safe operations for stock reservations and other multi-record business changes.
- Make state transitions explicit. Reject invalid transitions rather than silently forcing a record into a new state.
- Record the acting staff member and timestamp for important administrative operations.

## 8. FRESH FREEZE Rules That Must Be Preserved

Apply these rules to every entry point, including web, mobile, admin, WhatsApp, webhooks, scheduled tasks and queue jobs:

1. **Preserve the customer's order.** Keep the ordered product, variation, requested quantity, applicable price and order totals as a historical snapshot. Do not let later catalogue or price edits change an existing order.
2. **Fulfil exact quantities.** Treat weighing and portioning as internal staff work. Do not expose ordinary measurement correction as an extra customer charge or refund workflow. Do not mark an item as packed unless its recorded measurement satisfies the approved exact-quantity rule and precision.
3. **Prevent overselling.** Validate available stock and active reservations using transaction-safe operations. Do not rely on a cart display or cached stock count to authorize a purchase.
4. **Separate ordinary orders from pre-orders.** A pre-order is paid immediately, remains awaiting stock and does not enter normal fulfilment automatically.
5. **Require manual pre-order release.** Require an authorized administrator to release an eligible pre-order after reviewing stock availability.
6. **Apply FIFO and full-quantity pre-order rules.** Process pre-orders in FIFO order. Require the complete requested quantity before release. Do not partially fulfil a pre-order in the MVP. Leave partial stock receipts in general inventory rather than reserving them for an incomplete pre-order.
7. **Keep payment and order state separate.** A successful payment does not mean an order is packed, dispatched or delivered.
8. **Make payment processing idempotent.** Duplicate webhooks, retries or repeated submissions must not duplicate payment effects, stock movements, rewards or fulfilment transitions.
9. **Preserve payment gateway history.** Switching the active gateway applies to new payment attempts only. Keep the original provider and transaction reference on historical payments.
10. **Enforce cancellation limits.** Allow customers to cancel only their own orders and only before dispatch. Require authorized staff handling for exceptional post-dispatch cases.
11. **Enforce record ownership.** Never grant access to a customer record, address, cart or order solely because the client supplied its identifier.
12. **Enforce staff permissions.** Allow one staff member to hold multiple roles, but require the relevant permission for each protected action.
13. **Keep riders as external resources in the MVP.** Do not create rider authentication or a rider application unless the user explicitly expands scope.
14. **Keep the initial operation single-warehouse and Ibadan-focused.** Do not implement multi-city or multi-warehouse workflows as speculative preparation.
15. **Audit important operations.** Record who performed inventory adjustments, price changes, payment verification/refunds, pre-order release, order transitions, rider assignments and permission changes.

If an implementation request appears to violate one of these rules, stop and explain the conflict before making the change.

## 9. Documentation Synchronization Rules

- Treat documentation as part of the implementation, not as optional cleanup.
- Update the relevant documentation in the same unit of work when implementation changes an approved behaviour, architecture boundary, API contract, data model, permission model, operational process or invariant.
- Update `project-overview.md` when scope, business goals, core workflows or in-scope/out-of-scope features change.
- Update `architecture.md` when technology choices, domain ownership, system boundaries, storage, authentication/access, integrations, background processing or architectural invariants change.
- Update `code-standards.md` when coding conventions, folder ownership, testing expectations or codebase-wide implementation rules change.
- Update or create a feature specification when a detailed user journey, acceptance criterion, state transition or business rule changes.
- Update API documentation or examples when endpoint paths, request fields, response fields, status codes, authentication requirements or side effects change.
- Update environment-variable examples and deployment documentation when an approved configuration requirement changes. Never place real secrets in documentation.
- Do not rewrite unrelated documentation or duplicate the same detailed rule across several documents without a reason.
- Keep terms, statuses, field names and examples consistent across implementation, tests and documents.
- When a decision remains unresolved, document it as unresolved. Do not write it as an implemented fact.
- Do not claim documentation is updated unless the files were actually changed and reviewed.

## 10. Verification Rules

Before declaring a unit complete or moving to the next unit, perform the applicable checks below.

### 10.1 Requirement and Scope Verification

- Confirm that the implementation satisfies every acceptance criterion for the unit.
- Confirm that the change does not add unrequested features or unrelated refactoring.
- Confirm that the correct domain owns the business logic.
- Confirm that no protected files were modified without authorization.
- Review the final diff for unrelated changes, accidental deletions, debug code and secrets.

### 10.2 Backend Verification

- Run the relevant automated tests.
- Run focused domain or feature tests for the changed behaviour.
- Run the full available test suite when practical and report any unrelated existing failures separately.
- Run Laravel Pint or the formatter configured by the repository for changed PHP files.
- Verify validation, authorization, error handling and invalid state transitions.
- Verify database migrations against a clean test database when schema changes are involved.
- Verify rollback behaviour when the migration is intended to be reversible.
- Verify transaction boundaries and concurrency-sensitive stock operations when relevant.

### 10.3 API and Client Verification

- Verify request validation and response shape against the documented API contract.
- Verify authentication and ownership checks on both read and write operations.
- Verify loading, empty, success, error and retry states for changed customer-facing screens where applicable.
- Verify that mobile offline data is treated as a local cache and is revalidated by the server before a critical action.
- Verify that customer and admin interfaces use backend-calculated prices, totals, permissions and availability.

### 10.4 Payment and Integration Verification

- Test successful, failed, pending and repeated payment notification paths where applicable.
- Verify provider webhook authenticity and idempotency when webhook code changes.
- Verify that a repeated callback cannot duplicate payment confirmation or fulfilment.
- Verify that switching the active payment gateway does not rewrite historical payment records.
- Test provider failure, timeout and retry behaviour for the integration being changed.
- Use sandbox or test credentials only. Never perform a live transaction as part of routine verification without explicit authorization.

### 10.5 FRESH FREEZE Business-Invariant Verification

For any unit affecting the relevant workflow, verify these cases:

- An in-stock order cannot reserve more than the available unreserved stock.
- Concurrent checkout attempts cannot reserve the same stock twice.
- An order preserves its original requested quantity and price snapshot.
- A fulfilment item cannot be marked packed when the measured quantity fails the approved exact-quantity rule.
- A paid pre-order remains awaiting stock after payment confirmation.
- Receiving stock does not automatically release a pre-order.
- Only an authorized administrator can release an eligible pre-order.
- FIFO pre-order ordering is deterministic.
- A pre-order cannot be released until its full requested quantity is available.
- A partial stock receipt does not partially fulfil or reserve stock for an incomplete pre-order.
- A customer cannot cancel an order after dispatch through the ordinary cancellation flow.
- A customer cannot access another customer's order by changing an identifier.
- Unauthorized staff cannot adjust inventory, verify bank transfers, issue refunds or release pre-orders.
- Duplicate payment callbacks cannot duplicate business effects.

Run only the checks relevant to the unit, but do not skip a critical invariant affected by the change.

### 10.6 Documentation and Final Review

- Confirm that affected documentation matches the implementation.
- Confirm that unresolved decisions remain clearly marked.
- Inspect the changed files and summarize the implementation.
- Report commands run and whether they passed.
- Report tests not run and explain why.
- Report known limitations, assumptions and follow-up decisions.
- Do not claim that a check passed unless you actually ran it and observed a successful result.

## 11. Completion Gate

Do not mark a unit complete until all of the following are true:

- [ ] The unit has a clear requirement and acceptance criteria.
- [ ] The implementation is limited to the approved scope.
- [ ] Business logic is in the correct domain.
- [ ] Existing architectural invariants remain intact.
- [ ] Authorization and ownership are enforced where applicable.
- [ ] Relevant automated tests have been added or updated.
- [ ] Relevant tests and formatting checks have been run.
- [ ] Database and integration risks have been verified where applicable.
- [ ] Protected files and unrelated areas have not been changed.
- [ ] Relevant documentation has been synchronized.
- [ ] The final diff has been reviewed.
- [ ] The result, verification status and remaining issues have been reported accurately.

If any required item cannot be completed, state the blocker clearly. Do not silently mark the unit complete, skip verification or move on as though the work were finished.

## 12. Required Agent Response Format

For each completed unit, report:

1. **Unit completed:** State the single feature or change implemented.
2. **Behaviour delivered:** Summarize the observable behaviour added or corrected.
3. **Files changed:** List the important files and their roles.
4. **Verification:** List the exact tests, formatters or commands run and their results.
5. **Documentation:** Identify the documents updated, or state why none required an update.
6. **Outstanding items:** State unresolved decisions, assumptions, failed checks or follow-up work.

Keep the report factual. Distinguish implemented behaviour from proposed follow-up work. Do not claim completion when required verification is outstanding.