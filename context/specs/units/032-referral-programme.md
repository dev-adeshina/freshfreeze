# Unit 032: Referral Programme

- **Status:** Not started
- **Build order:** 32 of 43
- **System boundary:** Referral/reward boundary
- **Visible result:** Customers can share referral codes/links and receive a ₦1,000 next-order discount after a referred customer completes a qualifying purchase of at least ₦20,000.
- **Unit type:** Implementation

## 1. Objective

Deliver the visible result above within this unit's system boundary. Implement only the scope listed here. Treat this file as the acceptance contract for the unit.

## 2. Scope

- Generate unique referral code and shareable link.
- Capture referral attribution at customer registration/first eligible interaction.
- Prevent self-referral using available identity signals.
- Track referred customer qualifying purchase.
- Issue one ₦1,000 reward to the referrer after eligibility is verified.
- Apply reward to next eligible order and record redemption.

## 3. Dependencies

1. Unit 008: Customer Management
2. Unit 022: Order Management
3. Unit 027: Notification Infrastructure

Do not begin implementation until each dependency is complete and its visible result has been verified. Reuse existing project decisions and components; do not rebuild them inside this unit.

## 4. Acceptance Criteria

- A referral is attributed once under the approved attribution policy.
- Self-referrals are rejected.
- Only a completed qualifying purchase with paid value >= ₦20,000 triggers reward.
- Reward issuance and redemption are idempotent.
- Referral reward is not applied twice.

## 5. Explicit Exclusions

- Do not implement multi-level referral trees or cash payouts.
- Do not infer identity from a referral URL alone.

## 6. Verification Checklist

- Test self-referral, threshold boundary, multiple referrals, duplicate completion events and reward redemption.

Before marking this unit complete:

- [ ] Confirm every acceptance criterion has been demonstrated.
- [ ] Run the relevant automated tests and record the result.
- [ ] Confirm no unrelated files, domains or dependencies were changed.
- [ ] Update `progress-tracker.md` with status, completion date and evidence.
- [ ] Update the relevant project documentation if an approved implementation decision changed.
- [ ] Record any unresolved issue as a blocker or decision; do not silently guess.

## 7. Decisions to Confirm

- Confirm attribution window, qualifying order status, whether threshold is before/after discounts and whether referrer reward requires a minimum next-order value.

Resolve only decisions that block this unit. Do not expand the unit to settle unrelated future questions. Where a decision remains open, preserve the boundary and document the assumption before proceeding.

## 8. Agent Execution Rules

- Read `project-overview.md`, `architecture.md`, `code-standards.md`, `ai-workflow-rules.md` and `ui-context.md` before changing project code, where those files are available and relevant.
- Work on this unit only. Do not start a dependent unit in the same change set.
- Inspect existing code before creating files, components, tables or packages.
- Introduce dependencies only when this unit needs them; justify each new package.
- Keep business rules in the domain that owns them.
- Do not modify generated/vendor UI components. Extend them through supported wrappers or composition.
- Do not change an approved business invariant to make implementation easier.
- Report changed files, visible result, tests run, test results and remaining decisions when complete.
