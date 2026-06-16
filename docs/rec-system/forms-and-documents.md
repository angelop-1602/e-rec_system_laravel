# REC Forms and Documents

## Transferred Assets

DOCX templates are copied from the old Next project into `public/rec-forms`.

Reviewer JSON form definitions are copied into `resources/js/rec/reviewer-forms`:

- `Form04aCERF.json`
- `Form06bIACUC.json`
- `Form06bPRA.json`
- `Form06cICF.json`

## Review Forms

- Form 04A: exempted no-human review.
- Form 06B Human: expedited or full-board protocol review.
- Form 06B IACUC: animal/experimental exempted review.
- Form 06C: informed consent review.

## Public Submission Field Flow

Laravel `/submit` follows the old Next REC protocol flow:

1. Details: protocol title, short title, dates, nature/type/site/funding, brief description, PI information, adviser, co-researchers, participant basis, non-human study kind, risk level, technical review, and other-REC details.
2. Documents: the full old document checklist slots, primary/additional informed consent forms, assent forms, parent/guardian consent forms, special-population permit text, other supporting document text, and custom supporting documents.
3. Review: final PI confirmation before email verification.

The stored `protocol_submissions.payload` keeps the old camelCase keys, including `coResearchers`, `advisers`, `documentChecklist`, `otherRecName`, `otherRecStatusOrDetails`, and `otherRecReasonForSpupApproval`.

## Decision Documents

- Form 04B Certificate of Exemption
- Form 08A Protocol Resubmission Form
- Form 08B Notification of SPUP REC Decision
- Form 08C Certificate of Approval
- Form 09B Progress Report Application Form
- Form 14A Final Report Form

## Generated Initial Submission Documents

- Form 07A Protocol Review Application Form is generated automatically from the public submission Protocol Information step.
- The generated DOCX is stored on the private `rec` disk under the active initial submission's `submitted_files/` folder.
- The generated file uses slot key `protocolReviewApplicationForm` and document type `form07aProtocolReviewApplication`.

Other DOCX generation remains registered as metadata first. Any library needed for future templates must be approved before adding dependencies.

## Private REC Storage Layout

Uploaded REC case documents are stored on the private Laravel `rec` disk. The physical root is `storage/app/private`, and the stored paths begin with `rec_storage/`. These files are not stored under `public/`, are not exposed through `public/storage`, and are not returned as direct URLs.

```text
rec_storage/
└── rec_submissions/
    └── {YEAR}/
        └── {MONTH}/
            └── {SPUP_REC_CODE}/
                ├── case_files/
                │   ├── registration/
                │   ├── payment/
                │   └── current_approved_documents/
                ├── submissions/
                │   └── SUB_001_INITIAL_YYYY-MM-DD/
                │       ├── submitted_files/
                │       ├── review_files/
                │       ├── decision_files/
                │       ├── released_files/
                │       └── closed_snapshot/
                └── archive/
```

Example:

```text
storage/app/private/rec_storage/rec_submissions/2026/06_June/SPUP_2026_0251_SR_NC/
├── case_files/
├── submissions/
└── archive/
```

## Folder Rules

- One REC code equals one case folder.
- One system transaction equals one submission folder.
- One submission folder equals one review cycle and one decision.
- The database is the official metadata and workflow status source.
- The folder structure stores actual files only.

## Case Files

`case_files/` is reserved for files that belong to the whole case rather than a specific submission:

- `registration/`: registration record or generated registration file.
- `payment/`: payment proof, official receipt, or transaction slip.
- `current_approved_documents/`: latest approved protocol, ICF, tools, and certificate.

## Submission Files

Every submission folder uses the same structure:

- `submitted_files/`: files uploaded by the proponent.
- `review_files/`: reviewer forms, assessment files, and consolidated review.
- `decision_files/`: internal decision record and signed decision or notification.
- `released_files/`: files released to the proponent through the system.
- `closed_snapshot/`: locked copy of the submission after the decision is released.

Current upload behavior writes public proponent submission uploads to:

```text
rec_storage/rec_submissions/{YEAR}/{MONTH}/{SPUP_REC_CODE}/submissions/SUB_###_{KIND}_YYYY-MM-DD/submitted_files/
```

Payment proof uploads use the case-level folder:

```text
rec_storage/rec_submissions/{YEAR}/{MONTH}/{SPUP_REC_CODE}/case_files/payment/
```

The system provisions the standard sibling folders at the same time, even before reviewer or decision files exist.

## File Naming

Files stored through the REC storage service use this pattern where a submission and protocol version apply:

```text
{SPUP_REC_CODE}_SUB{###}_{DOCUMENT_TYPE}_{VERSION}.{ext}
```

Examples:

```text
SPUP_2026_0001_SR_NC_SUB001_STUDY_PROTOCOL_V1.pdf
SPUP_2026_0001_SR_NC_SUB002_STUDY_PROTOCOL_V2.pdf
```

Case-level files use `CASE` in place of the submission number, for example:

```text
SPUP_2026_0001_SR_NC_CASE_PAYMENT.pdf
```

## Protocol Versioning

Initial submissions create Protocol Version V1. Missing-requirement corrections create a new submission folder but keep the same protocol version. Minor or major revision decisions cause the next resubmission to create the next protocol version.

Approved or exempted decisions mark the current protocol version as approved and copy the approved protocol/consent documents into:

```text
rec_storage/rec_submissions/{YEAR}/{MONTH}/{SPUP_REC_CODE}/case_files/current_approved_documents/
```

## Security Rule

REC submitted documents must only be accessed through authenticated/authorized Laravel controller actions. Public tracking pages and staff pages may show file metadata, but must not expose private storage paths or direct filesystem URLs.
