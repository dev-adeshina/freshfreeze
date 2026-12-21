# Main Repository Agent Instructions

- This repository is the authoritative FRESH FREEZE Laravel monolith.
- The React customer frontend and admin experience are integrated into this Laravel application; do not create separate web applications.
- The main repository owns the authoritative MySQL database and all business rules.
- The versioned API (initially `/api/v1/`) is the integration boundary for the NativePHP mobile client and WhatsApp channel.
- WhatsApp is an integration channel; use the same central domain services and rules.
- Never duplicate mobile app screens/runtime in this repository.
- Follow the current unit specification, `ai-workflow-rules.md` and architecture baseline.
- Build on completed work. Inspect before editing. Never rebuild or replace working deliverables without explicit approval.
- Run baseline and regression checks. Do not include unrelated working-tree changes in commits.
- Stop and ask when requirements conflict with this architecture or a decision blocks safe implementation.
