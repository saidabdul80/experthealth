# Limitations, deviations and remaining work

## Known limitations

**Clinical**

- Nothing here has been clinically reviewed: not the safety thresholds, demo rules, demo reference documents, AI prompt or evaluation cases.
- The safety checks cover 15 common danger signs. They do not cover pregnancy, newborn care, trauma, surgery or poisoning. Passing every check does not mean a patient is safe.
- Vital-sign thresholds for children are limited. Several checks apply only from age 12.
- Rules read structured findings only. They cannot see what is written in notes.
- The repeated blood pressure rule counts readings in one visit. It cannot tell whether they were taken on separate occasions.
- The assistant can be wrong, incomplete or inconsistent between runs. A citation proves that the passage exists and was supplied. It does not prove that the passage supports the statement.

- The assistant itself decides whether a message is in scope. The server keeps an off-topic reply to two sentences and stores no findings from it, but it cannot recognise every off-topic sentence.
- Dose wording is found by pattern, one sentence at a time. A dose written in words or in an unusual form can be missed, and a sentence that only mentions an amount can be withheld.
- Short replies leave out detail. The suggestions panel holds the full assessment.

**Technical**

- The AI request runs inside the web request, so a slow answer holds that request for up to `OPENAI_TIMEOUT` seconds. The reply is shown while it is written, so PHP and any proxy must not buffer the response.
- Full-text search matches words, not meaning. Synonyms and Hausa terms are not understood.
- SQLite uses a simple keyword search instead of MySQL full-text search, so retrieved passages can differ.
- Free-text sanitising is not perfect. See [privacy](privacy.md).
- The interface is in English only, and needs a network connection.
- Password reset by email needs working mail settings. Without them, administrators reset passwords and hand over the temporary password in person.
- Multi-factor authentication is not included.

## Deviations from the plan

| Plan                               | What was built                                                                                                    | Why                                                           |
| ---------------------------------- | ----------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| Vue frontend                       | Vue pages loaded through Inertia. Each page receives only identifiers and reads its data from `/api`.             | The existing Laravel project already used Inertia.            |
| MySQL                              | MySQL is the documented database. SQLite works for local use and runs the test suite.                             | Quick local start and fast, isolated tests. Both were tested. |
| Held-out, clinician-reviewed cases | The case set was written by the software author and is labelled as neither.                                       | No clinician took part. The protocol says how to replace it.  |
| Staff-rated usability              | Protocol only, not run.                                                                                           | It needs real participants.                                   |
| `consultation_symptoms.duration`   | `duration_days` was added beside the free-text duration.                                                          | Rules need a number to compare.                               |
| `investigations`                   | `code`, `default_reference_range` and, on results, `result_value` were added.                                     | Rules need a stable name and a number.                        |
| `diagnosis_rules`                  | `category`, `created_by` and `review_notes` were added, and an `in_review` state.                                 | Safety rules, and review by someone other than the author.    |
| `clinical_diagnoses`               | `released_by`, `amends_id` and `amendment_reason` were added.                                                     | Audited amendments that keep the original.                    |
| `ai_assessments`                   | `idempotency_key`, `failure_code`, `urgency`, `safety_alerts` and `scope` were added.                             | Duplicate protection, visible failures and chat turns.        |
| `users`                            | `password_change_required` was added.                                                                             | Temporary passwords.                                          |
| REST API                           | Extra endpoints for the dashboard, reference data, password change, rule testing, amendments and portal accounts. | Needed by the pages.                                          |

## Remaining work before any real use

1. Clinical review of every threshold, rule, document and prompt.
2. An evaluation on held-out cases written and reviewed by clinicians, followed by a usability study.
3. Institutional approval, a data protection assessment and a provider agreement.
4. Retention periods, encrypted backups, monitoring and an incident process.
5. An independent security review.
