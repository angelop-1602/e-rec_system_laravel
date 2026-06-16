# REC Workflow

## Public Submission

1. Submitter completes `/submit` and uploads required protocol documents.
2. Laravel stores the protocol as `pending_email_verification`.
3. Laravel emails a temporary signed verification link.
4. After verification, the protocol moves to `submitted`, receives tracking credentials, and becomes visible to the chair queue.

## Review Routing

- Exempted: no human participants or animal/experimental study.
- Expedited: chair classifies a human-participant study as minimal risk during screening.
- Full board: chair classifies a human-participant study as more than minimal risk during screening.
- Animal studies remain in the exempted route and use Form 06B IACUC.

## Main Statuses

- `pending_email_verification`
- `submitted`
- `screening_completeness`
- `awaiting_missing_requirements`
- `screening_exemption`
- `qualified_for_exemption`
- `unqualified_for_exemption`
- `queued_expedited_review`
- `queued_full_review`
- `under_review`
- `revisions_required_minor`
- `revisions_required_major`
- `resubmitted`
- `approved`
- `disapproved`
- `post_approval_active`
- `inactive`
- `archived`

## Submitter Tracking

Tracking code and PIN allow status checks, correction uploads, and resubmissions when the current protocol status allows public action. Tracking access does not create a user account.

## Protocol Versioning

- Initial submission creates V1.
- Missing-requirement correction during initial completeness screening keeps the current submission and V1. If a PI replaces an existing document at this stage, the old private file is deleted immediately, the same `protocol_files` row points to the new private file, and the file status becomes `revised`.
- Minor or major revision decisions require the next resubmission to increment the version.
- Approved and qualified-for-exemption decisions approve the current version and do not increment it.
- The latest approved version is copied into `case_files/current_approved_documents/`.

## Review Cycles

- Each protocol submission transaction creates or owns one `protocol_review_cycles` row.
- Initial review, resubmission review, amendment review, progress report review, final report review, early termination, and appeal are separate cycles under the same protocol code.
- Completeness screening, reviewer assignments, reviewer submissions, review issues, decisions, decision documents, released files, workflow events, and important dates are linked to the active cycle.
- When a decision is issued, the current cycle records completion, notification, and closure dates. If the decision requires revisions, the next public resubmission creates the next cycle.

## Transaction Storage

Each new transaction creates a new `SUB_###_{TYPE}_{YYYY-MM-DD}` folder under the same SPUP REC code. The currently supported backend submission kinds are:

- `initial`
- `resubmission`
- `progress_report`
- `amendment`
- `protocol_deviation`
- `protocol_violation`
- `reportable_event`
- `continuing_review`
- `final_report`
- `early_termination`
- `appeal`
