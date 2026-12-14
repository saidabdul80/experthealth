# Privacy and data handling

This describes what the software does. It is not a statement of legal or regulatory compliance. Use synthetic data only. Real patient data would need institutional approval, compliance with applicable Nigerian data protection law, suitable provider terms and clinical governance.

## What is sent to OpenAI

Only when staff ask the assistant or request a reassessment, and only these items:

- Age in whole years (months under two years, and "90 years or older" above that) and sex
- Chief complaint, history, examination notes and staff questions, after sanitising
- Symptoms, vital signs, test results and recorded medical history
- Titles of safety alerts and names of matched rules
- Passages from published reference documents
- Recent messages from the same consultation
- The consultation's status, which kinds of finding are not recorded yet, and which actions on the page the person may take
- A one-way hash that identifies the staff account to the provider for abuse monitoring

The code builds this from allowlists in `ClinicalContextBuilder` and `ConsultationGuide`. A field that is not named there is not sent.

## What is never selected for sending

Patient name, patient number, phone, address, exact date of birth, facility, staff name and staff email.

Staff can still type identifiers into free text. `FreeTextSanitizer` removes the patient's known name, number, phone, address and date of birth, staff names, email addresses and phone-like numbers. **Automatic removal is not perfect.** It can miss nicknames, relatives, misspellings and unusual formats. The interface asks staff not to type identifiers.

## Third-party processing

Requests use `store: false`. That stops OpenAI keeping the response for later retrieval through its API. It is not a promise that nothing is retained: the provider may keep data for abuse monitoring under its own terms. Check the terms of your account before any real use.

## What is stored locally

| Data               | Where                            | Notes                                                                                                      |
| ------------------ | -------------------------------- | ---------------------------------------------------------------------------------------------------------- |
| Clinical records   | Consultation tables              | Limited to staff of the same facility. Completed visits are read-only except through an audited amendment. |
| AI assessments     | `ai_assessments`, `ai_messages`  | Follow the consultation's access rules. Keep the model, prompt version, rule versions and cited passages.  |
| Audit log          | `audit_logs`                     | Who did what and when. No clinical text, prompts or keys.                                                  |
| Operational logs   | `storage/logs`                   | Status, latency and token counts. No clinical text, prompts or keys.                                       |
| Evaluation reports | `storage/app/private/evaluation` | Synthetic cases only.                                                                                      |

## Retention and deletion

There is no automatic deletion. A deployment must set its own retention periods.

- Staff with sign-off can delete a patient only while that patient has no consultations.
- Deleting a patient record writes an audit entry without the patient's details.
- Accounts are deactivated rather than removed, so the history keeps its authors.
- The audit log has no delete function in the application.
- Backups are not created by the application. Encrypt them, restrict access and test restoring them.

## Controls in place

- Passwords are hashed. Sessions use Sanctum cookies with CSRF protection. Login is limited to five attempts a minute.
- New and reset accounts must change their temporary password. Email reset links expire after 60 minutes, work once and are built from `APP_URL`. The reset form gives the same answer whether or not an address has an account. A reset signs the person out everywhere.
- Server-side policies check every record. A record in another facility returns the same "not found" as one that does not exist.
- AI output is shown as text, never as HTML. Structure, length, citations and dose wording are checked before it is saved.
- Rule conditions come from a fixed list of fields and operators. No PHP or SQL from the interface is ever run.
- HTTPS links are enforced when `APP_ENV=production`. The server still needs a valid certificate.
