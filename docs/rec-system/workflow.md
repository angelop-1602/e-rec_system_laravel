# REC Workflow

## Public Submission

1. Submitter completes `/submit` and uploads required protocol documents.
2. Laravel stores the protocol as `pending_email_verification`.
3. Laravel emails a temporary signed verification link.
4. After verification, the protocol moves to `submitted`, receives tracking credentials, and becomes visible to the chair queue.

## Review Routing

- Exempted: no human participants or animal/experimental study.
- Expedited: human participants with minimal risk.
- Full board: human participants with more than minimal risk.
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
- Missing-requirement correction keeps the current version.
- Minor or major revision decisions require the next resubmission to increment the version.
- Approved and qualified-for-exemption decisions approve the current version and do not increment it.
- The latest approved version is copied into `case_files/current_approved_documents/`.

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
