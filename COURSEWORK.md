# CMPE 410 submission evidence

## Requirements and evidence

| Assignment item | Evidence |
| --- | --- |
| Real client and problem | London Gate-KRD is a travel agency. The app covers visa enquiries, follow-up, invoices, and payments. The team still needs to supply its interview and feedback. |
| Authentication and roles | Seeded admin, employee, and viewer accounts. Server-side authorization is exercised by the feature suite. |
| Eloquent models and relationships | See [ERD](ERD.md) and the model relationship tests. |
| Controllers and routing | Grouped web routes and named resource routes for banners and visa inquiries. Older URLs remain available. |
| Reproducible demo | Use the fresh SQLite setup and seeded data in [README](README.md). |
| Input validation | Laravel Form Requests cover public requests, tracking, modern accounting mutations, accounting and preview filters, and legacy staff submissions. Legacy JSON API and bookmark-style actions still retain their existing handlers. |
| Responsive UI | Vue/Inertia for the main flows and responsive Blade components for the AI checklist. |
| Git and AI proof | The [coursework repository](https://github.com/vell94467-tech/london-gate-cmpe410) began with one archive-import commit. The team still needs to provide any original development history, its contribution split, and its own AI review decisions. See [AI log](AI_LOG.md). |

## Bonus evidence

| Bonus | Status |
| --- | --- |
| Open source | The coursework repository is public. A release license and original development history still need confirmation. |
| Deployed live | The company homepage is public. This coursework revision has no verified public deployment. |
| Automated tests | PHPUnit covers sign-in, authorization, requests, tracking, invoicing, payments, and AI error handling. |
| JavaScript front end | The main customer and staff pages use Vue with Inertia. |
| In-app AI | The staff checklist calls the OpenAI Responses API. Automated tests use a fake provider. A live demonstration requires a local `OPENAI_API_KEY`. |
| In real use | Client agreement and evidence of use of this revision are pending. |

Use seeded data for the presentation. Both team members should rehearse the individual code questions and the live change.

## Client interview

**Date and participants:** To be supplied by the team.

**Workflow and pain points observed:** To be supplied by the team.

**Agreed requirements and priorities:** To be supplied by the team.

## Client feedback

**Date and participants:** To be supplied by the team.

**What was demonstrated:** To be supplied by the team.

**Feedback and changes made:** To be supplied by the team.

## Suggested demo sequence

1. Browse the public demo catalogue and submit a synthetic visa inquiry.
2. Look up the reference and sign in as the employee to record a follow-up.
3. Sign in as the viewer and show that inquiry follow-up and AI generation are restricted.
4. Sign in as the administrator and open a demo invoice, its payment and the related accounting entry.
5. Open the AI travel checklist as an employee and generate a draft if a demo API key is configured.
