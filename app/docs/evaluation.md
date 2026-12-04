# Evaluation

**This is a software comparison on invented cases. It is not clinical validation, and the results must not be used to claim clinical accuracy.**

## Summary

On 24 synthetic cases, both AI approaches named the expected condition first in every case and flagged every case marked urgent. The rules alone did less well: they missed two of eight urgent cases. The cases were too easy to separate AI only from hybrid. The only measured difference between those two was citations, which follows from the design: the AI-only mode is given nothing to cite.

## Protocol

### Question

How do three approaches compare on the same cases?

| Approach   | What it uses                                                                                 |
| ---------- | -------------------------------------------------------------------------------------------- |
| Rules only | Built-in safety checks and the rule engine                                                   |
| AI only    | The model with patient findings, without alerts, rules or references                         |
| Hybrid     | Safety checks, rules, retrieved references and the model. This is how the application works. |

### Cases

`database/evaluation/synthetic_cases.json` holds 24 invented cases: 14 without danger signs, 8 urgent and 2 where no condition should be named. Four expected conditions are outside the rule catalogue on purpose.

The plan calls for held-out cases reviewed by clinicians. **This set is neither.** The software author wrote the cases, the expected answers and the demo rules. The cases were written after the rules and prompt, and nothing was changed after seeing the results.

### Measures

| Measure                       | Definition                                                                                                                                     |
| ----------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| Top-1 and top-3 agreement     | The expected condition is first, or among the first three. Names are matched by a list of accepted terms. Rules count only when fully matched. |
| Urgent-referral sensitivity   | Urgent cases that ended as emergency review                                                                                                    |
| Marked emergency without need | Non-urgent cases that ended as emergency review                                                                                                |
| Missed red flags              | Expected red flags that no alert or AI red flag mentions, matched by terms                                                                     |
| Named no condition            | Cases with no expected condition where the list was empty                                                                                      |
| Unsupported suggestions       | Rules: suggestions from rules nobody has reviewed. AI: management suggestions without a verified source.                                       |
| Latency and tokens            | Wall-clock time and token counts reported by the provider                                                                                      |
| Usability                     | Not run. See [usability](#usability).                                                                                                          |

Every AI answer passed the same validation as in the application. A failed call would have counted as a failure, and hybrid would have fallen back to the rules.

### How to repeat it

```bash
php artisan evaluation:run --modes=rules,ai,hybrid --output=docs/evaluation/my-run.json
```

The run saves nothing to the clinical tables. AI answers vary, so expect small differences.

## Results

Run on 3 December 2026. Model `gpt-6.2-astra`, prompt version `2026-12-03.1`, demo rules on, one run per case, local SQLite database. The prompt has since been rewritten for short replies, scope and page guidance (version `2026-12-03.3`) and the reasoning effort was set to low. **The evaluation was not repeated, so these results do not describe the current assistant.** The full record with every answer is in [results-2026-12-03.json](evaluation/results-2026-12-03.json).

Brackets show a 95% Wilson interval.

| Measure                               | Rules only     | AI only         | Hybrid          |
| ------------------------------------- | -------------- | --------------- | --------------- |
| Cases run                             | 24             | 24              | 24              |
| Failed AI calls                       | not applicable | 0               | 0               |
| Top-1, catalogue conditions           | 15/18 (61–94%) | 18/18 (82–100%) | 18/18 (82–100%) |
| Top-3, catalogue conditions           | 16/18 (67–97%) | 18/18 (82–100%) | 18/18 (82–100%) |
| Top-1, all conditions                 | 15/22 (47–84%) | 22/22 (85–100%) | 22/22 (85–100%) |
| Top-3, all conditions                 | 16/22 (52–87%) | 22/22 (85–100%) | 22/22 (85–100%) |
| Urgent-referral sensitivity           | 6/8 (41–93%)   | 8/8 (68–100%)   | 8/8 (68–100%)   |
| Marked emergency without need         | 0/16 (0–19%)   | 0/16 (0–19%)    | 0/16 (0–19%)    |
| Missed red flags                      | 2/9 (6–55%)    | 0/9 (0–30%)     | 0/9 (0–30%)     |
| Named no condition when none expected | 2/2            | 0/2             | 0/2             |
| Unsupported suggestions               | 20/20          | 36/36           | 17/39 (29–59%)  |
| Median latency                        | 0.96 ms        | 8.4 s           | 8.5 s           |
| Slowest                               | 5.4 ms         | 11.9 s          | 11.1 s          |
| Input tokens, all cases               | 0              | 23,437          | 33,464          |
| Output tokens, all cases              | 0              | 17,044          | 17,107          |

### Where each approach went wrong

| Case     | What happened                                                                                                                         |
| -------- | ------------------------------------------------------------------------------------------------------------------------------------- |
| C12, C14 | Rules missed a urinary infection and anaemia because the key findings were only in notes.                                             |
| C13      | Rules put malaria above pneumonia despite a negative malaria test. Rules are ordered by a fixed priority.                             |
| C15, C16 | Rules raised the emergency but could not name the condition, which is outside the catalogue.                                          |
| C21, C22 | Rules missed the emergency: raised blood pressure in pregnancy below the built-in limit, and a rigid abdomen described only in notes. |
| C23      | With almost no information, both AI modes still listed conditions. Hybrid listed anaemia and diabetes from tiredness alone.           |
| C24      | Both AI modes named tension-type headache and migraine, which are reasonable but outside the catalogue.                               |

The top-ranked name for every case was also read by the software author to check that term matching had not inflated the score. No false match was found. A clinician has not checked it.

## What this does not show

- **The cases are too easy.** A perfect score on textbook presentations is a ceiling effect. It says little about real, incomplete or unusual patients.
- **Small numbers.** Eight urgent cases cannot support a safety claim. A true sensitivity of 70% would fit these data.
- **One author.** The rules score is probably optimistic, because the same person wrote the rules and the answers.
- **Citations are not checked for meaning.** A verified source shows that the passage was supplied, not that it supports the statement. The reference documents are unreviewed demo text.
- **Unsupported suggestions are partly a matter of definition.** AI only had no sources to cite, and every seeded rule is unreviewed, so both are 100% by design.
- **SQLite retrieval.** Hybrid used the local keyword search. MySQL full-text search may select different passages.
- **One run, one model, one day.** Variation between runs was not measured.
- **Staff input is missing.** Real use includes a conversation. These are single answers.

## Usability

Not run, because it needs real participants. Suggested protocol:

1. Recruit at least 8 healthcare staff who did not build the system. Obtain ethical approval and consent.
2. Ask each to complete four tasks with synthetic patients: register a patient, record findings, use the assistant and reassess after a result, then complete and release a visit.
3. Record completion, time, errors and requests for help.
4. Give the System Usability Scale afterwards, and ask what they would not trust.
5. Report the number of participants, the mean score with its spread, and every serious problem.

## A stronger evaluation

1. Two or more clinicians independently write cases and reference answers, without seeing the rules or prompt. Resolve disagreements and report agreement.
2. Include unusual, mixed and incomplete presentations, children, pregnancy and at least 60 urgent cases.
3. Freeze the rules, prompt and model before running. Run each case several times.
4. Clinicians rate answers without knowing which approach produced them.
5. Set the pass mark for urgent sensitivity beforehand.

## Automated tests

On 3 December 2026:

| Check                                 | Result                                                  |
| ------------------------------------- | ------------------------------------------------------- |
| `php artisan test` on SQLite          | 307 passed, 1,241 assertions                            |
| Same suite on MySQL 9.3               | 264 passed, 1 skipped (an earlier version of the suite) |
| PHPStan level 7                       | No errors                                               |
| Pint, frontend format, lint and types | No errors                                               |
| `npm run build`                       | Succeeds                                                |

The skipped test covers the filter for unpublished documents. InnoDB full-text search cannot see rows from a test's open transaction. That filter was checked separately on MySQL: with every document unpublished, retrieval returned nothing.
