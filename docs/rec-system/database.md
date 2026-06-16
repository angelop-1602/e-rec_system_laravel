# REC Database

The MySQL schema starts fresh and recreates the REC domain previously described by Supabase migrations.

## Core Tables

- `rec_submitters`: public PI contact, verification state, tracking code, and hashed PIN.
- `protocols`: protocol code, title, submitter, status, route, current submission, current review cycle, key dates, and study flags.
- `protocol_submissions`: versioned JSON payload for initial submissions, corrections, resubmissions, and post-approval reports. Each row stores submission number, submission kind, open/closed status, protocol version number, optional previous submission, and closed timestamp.
- `protocol_versions`: protocol version history. Each version stores its version number, status, source submission, previous/next version links, and approval timestamp.
- `protocol_review_cycles`: one review process for one protocol submission transaction. Each cycle stores submission kind, cycle number, route, process status, due date, meeting date, decision due date, notification date, closure date, and metadata.
- `protocol_files`: private file metadata linked to a protocol, optional submission, optional protocol version, and optional review cycle. The `status` marks whether the current stored file is `active` or an initial-check `revised` replacement. The `disk` is `rec`, and `path` is relative to `storage/app/private`.
- `workflow_events`: append-only status and activity log.

## Staff Workflow Tables

- `user_roles`: Laravel users mapped to `chair`, `reviewer`, or `admin`.
- `review_assignments`: chair-created reviewer slots linked to the specific review cycle being reviewed.
- `review_submissions`: reviewer JSON payloads and recommendations linked to the same review cycle as the assignment.
- `review_issues`: structured reviewer findings.
- `completeness_screening_sessions`, `completeness_screening_items`, `completeness_screening_item_responses`: chair screening and public correction records.
- `decisions`, `decision_documents`: final REC decisions and generated document metadata linked to the exact review cycle that produced them.

## Data Preservation

Protocol and reviewer forms keep JSON payload columns so all old Next/Supabase form information can be transferred into Laravel without losing fields while the UI is rebuilt.

Protocol version history is stored in MySQL, not inferred from folders. `protocols.current_protocol_version_id` identifies the latest working version. `protocols.current_approved_protocol_version_id` identifies the latest approved or exempted version.

Review process history is stored in `protocol_review_cycles`, not inferred from folders. `protocols.current_review_cycle_id` identifies the active process. The key rule is: one REC code can have many submissions, and each submission has one review cycle with its own screening, assignments, reviews, decision, notifications, documents, and dates.

## File Metadata Rule

The database stores file ownership, original filename, MIME type, size, category, folder type, slot key, document type, version label, status, disk, private relative path, submission relationship, version relationship, and review cycle relationship. The database is the official workflow source; the filesystem contains only the actual uploaded or generated files.
