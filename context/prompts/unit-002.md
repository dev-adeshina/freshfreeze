# TASK
Review the existing FRESH FREEZE project documentation and prepare the documentation changes required for Product Recommendations, Cross-Selling and Add-On Sales.

# REFERENCES

1. `project-overview.md`
2. `architecture.md`
3. All relevant existing specifications under `specs/units/`
4. Existing architectural decisions under `context/decisions/`, if available.

# BUSINESS REQUIREMENT

FRESH FREEZE must support complementary products such as cooking ingredients, groceries and other add-on items alongside its existing frozen protein catalogue.

Every add-on product must:
- Exist as an independent catalogue product.
- Have its own variations and pricing where applicable.
- Have independently managed inventory.
- Be independently purchasable.
- Be recommendable alongside another product.
- Remain purchasable even when it is not associated with a recommendation.

The system must support cross-selling and add-on recommendations without making products dependent on one another.

# INSTRUCTIONS

1. Read all referenced documents before making changes.
2. Identify existing requirements and architectural capabilities that already support this functionality.
3. Identify the sections of the Project Overview that require extension.
4. Identify whether the existing architecture needs modification.
5. Preserve existing approved requirements unless a change is explicitly necessary.
6. Do not duplicate existing domain responsibilities.
7. Do not introduce microservices or unnecessary infrastructure.
8. Do not begin implementation.

# EXPECTED OUTPUT

Prepare:

A. `context/extended-project-overview.md`

B. `context/extended-architecture.md`

C. A list of existing specifications affected by this feature.

D. A list of architectural decisions requiring approval.

E. A list of unresolved questions and assumptions.

Do not silently approve architectural changes. Clearly distinguish proposed changes from approved decisions.

At the end, provide a summary of all proposed documentation changes.