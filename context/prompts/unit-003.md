# TASK: Refine the Extended Architecture and Project Overview

Read the following project documents:

- `project-overview.md`
- `architecture.md`
- `context/extended-project-overview.md`
- `context/extended-architecture.md`
- All relevant existing specifications under `specs/units/`

Your task is to review and refine the extended documentation for Product Recommendations, Cross-Selling and Add-On Sales.

## Decisions to apply

1. Products remain normal, independently purchasable catalogue products.
2. Do not introduce a separate add-on product catalogue.
3. Do not require an `is_add_on` boolean on products. Use product categories for classification and recommendation associations to determine which products are suggested together.
4. Recommendation associations are one-directional by default.
5. Administrators manage recommendation associations.
6. Customers must explicitly choose recommended products. Never automatically add them to the cart.
7. Customers choose the quantity of each recommended product.
8. Recommendations should initially be displayed on product detail pages and in the cart.
9. Administrators can configure multiple recommendations, while the customer interface displays a reasonable limited number.
10. Reuse existing product categories where appropriate. Introduce grocery or cooking-ingredient categories only where necessary.
11. All products use existing pricing, inventory, cart, checkout and order processes.
12. No bundle pricing or AI-driven recommendations in this feature.

## Required work

- Refine `context/extended-project-overview.md`.
- Refine `context/extended-architecture.md`.
- Remove duplicated documentation.
- Ensure terminology is consistent throughout.
- Use one consistent naming convention for recommendation relationships and database fields.
- Check existing architecture and specifications before introducing new responsibilities.
- Identify any existing specifications that need amendments.
- Record important architectural decisions where the project maintains architecture decision records.

## Important restrictions

Do not write application code.
Do not create database migrations.
Do not modify existing feature specifications without identifying the proposed changes.
Do not invent existing project functionality.
Do not assume the next feature unit number.

## Final report

Provide:
1. Documents reviewed.
2. Documents updated.
3. Decisions applied.
4. Existing specifications affected.
5. Remaining unresolved questions.
6. Confirmation that the documentation is ready for feature specification development.