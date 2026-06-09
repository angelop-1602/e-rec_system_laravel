# REC Database

The MySQL schema starts fresh and recreates the REC domain previously described by Supabase migrations.

## Core Tables

- `rec_submitters`: public PI contact, verification state, tracking code, and hashed PIN.
- `protocols`: protocol code, title, submitter, status, route, current submission, key dates, and study flags.
- `protocol_submissions`: versioned JSON payload for initial submissions, corrections, resubmissions, and post-approval reports. Each row stores submission number, submission kind, open/closed status, protocol version number, optional previous submission, and closed timestamp.
- `protocol_versions`: protocol version history. Each version stores its version number, status, source submission, previous/next version links, and approval timestamp.
- `protocol_files`: private file metadata linked to a protocol, optional submission, and optional protocol version. The `disk` is `rec`, and `path` is relative to `storage/app/private`.
- `workflow_events`: append-only status and activity log.

## Staff Workflow Tables

- `user_roles`: Laravel users mapped to `chair`, `reviewer`, or `admin`.
- `review_assignments`: chair-created reviewer slots.
- `review_submissions`: reviewer JSON payloads and recommendations.
- `review_issues`: structured reviewer findings.
- `completeness_screening_sessions`, `completeness_screening_items`, `completeness_screening_item_responses`: chair screening and public correction records.
- `decisions`, `decision_documents`: final REC decisions and generated document metadata.

## Data Preservation

Protocol and reviewer forms keep JSON payload columns so all old Next/Supabase form information can be transferred into Laravel without losing fields while the UI is rebuilt.

Protocol version history is stored in MySQL, not inferred from folders. `protocols.current_protocol_version_id` identifies the latest working version. `protocols.current_approved_protocol_version_id` identifies the latest approved or exempted version.

## File Metadata Rule

The database stores file ownership, original filename, MIME type, size, category, folder type, slot key, document type, version label, disk, private relative path, submission relationship, and version relationship. The database is the official workflow source; the filesystem contains only the actual uploaded or generated files.
