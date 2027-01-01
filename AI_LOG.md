# AI use log

## Tool and contribution

OpenAI Codex reviewed the supplied snapshot and prepared the coursework changes in this archive. The original code predates this session. The team should add its earlier tools, prompts, manual contributions, and review decisions from records it actually has. The in-app OpenAI feature is separate from the development assistance logged here.

## Planning and ERD critique

- The existing workspace combined legacy travel tables with an accounting schema. Representing each as one system of Eloquent relationships would imply links the schema does not enforce. The ERD separates the visa and accounting domains.
- The inquiry follow-up column links a staff member to each inquiry they own. It is nullable and the existing schema does not enforce a database foreign key. The diagram labels it as an application relationship.
- The accounting document line is an entity with its own ID, quantity, historical description, and price. A document may repeat an item and may contain a free-text line. The existing line table was reused for the many-to-many relationship rather than introducing a second pivot.

## Code review 1 — supplied project

| Finding | Disposition | Reason |
| --- | --- | --- |
| Eloquent coverage and relationships did not meet the assignment | Accepted | Added the inquiry, document and item models, relations, diagram and relationship fixtures. |
| Existing inline Laravel validation did not meet the Form Request criterion | Accepted in part | Moved public request, login, inquiry follow-up, site editing, banner create/update, catalogue and several accounting forms to Form Requests. Remaining legacy forms and some accounting transitions retain their existing validation. |
| Removing old banner routes would simplify resource routing | Rejected | Retained the POST edit URL used by existing browsers, and registered the named resource routes. |
| The input ZIP included local configuration and a database file | Accepted | Used a source allowlist and synthetic catalogue and seed data. |

## Code review 2 — coursework changes

| Finding | Disposition | Reason |
| --- | --- | --- |
| Free-form AI prompts could contain customer identifiers | Accepted | The form uses fixed destination and trip-purpose options. The provider request only includes those validated fields. |
| Model output could contain markup or unreliable travel guidance | Accepted | Blade escapes output and the page labels it as a draft that staff must verify. |
| Live credentials would make the automated tests depend on provider access | Rejected | Tests fake the provider and check access, validation, outbound fields, escaping, and outage handling. A live smoke test still needs a valid local key. |
| Authorization should remain ahead of validation for migrated role-restricted forms | Accepted | Form Requests use the workspace permission check before running validation rules. |

## Two observed automation mistakes

1. Codex first retried the suite with a per-command PHP flag for GD. Artisan launched a child PHP process without it, so the image tests still failed. Codex enabled GD using an inherited, workspace-only PHP configuration and verified that the full suite ran.
2. Codex's initial script for moving rules rejected a literal dollar sign inside the visa catalogue validation regex as though it were a PHP variable. The script stopped before migrating that request. Codex preserved the end-of-string anchor in the request class and reran the catalogue tests.

## Team confirmation

Add your own review decisions, what each member wrote by hand, and two mistakes your team personally identified if your instructor requires student-observed examples. This log records the session's changes and observations without asserting student sign-off.

## Coursework follow-up review

| Finding | Disposition | Reason |
| --- | --- | --- |
| Several accounting actions and legacy staff forms still validated inline or used field casts alone. | Accepted | Added Laravel Form Requests and tests for invalid legacy fields, conditional accounting actions, and password confirmation. Also moved the remaining controller-level filter rules into Form Requests. |
| The archive included an obsolete shared password in visa scripts and a diagnostic page. | Accepted | Removed the unused template and diagnostic page. The remaining admin editor confirms the signed-in administrator's password. Previous public Git history still contains the old value. |
| Publish the real-use bonus based on the business homepage. | Rejected | The homepage does not establish deployment or client use of the coursework revision. |

Codex implemented this follow-up. The team should record what it wrote, verified, and accepted or rejected after reviewing the changes.

## Follow-up fixes — 1 January 2027

| Finding | Disposition | Reason |
| --- | --- | --- |
| The Visa applications list returned a 500 error on the SQLite demo database. | Accepted | The query used MySQL-only `GROUP_CONCAT` syntax. The service summary is now built in PHP, which works with both databases. Three tests cover the list. |
| The invoice page was wider than the screen on phones. | Accepted | Columns in the accounting grid can now shrink, so wide tables scroll inside their card. |

Claude Code found and implemented these two fixes at the team's request. The team should review the changes and record its own decision.
