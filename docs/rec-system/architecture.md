# REC System Architecture

The Laravel application is the source of truth for the REC workflow. The old Next/Supabase project is treated as an in-progress reference for form fields, route intent, review logic, and document templates.

## Stack

- Laravel 13, PHP 8.4, MySQL
- Inertia v3 with React 19
- Fortify for staff authentication
- Laravel mail and signed URLs for public submitter verification
- Laravel private `rec` filesystem disk for protocol and decision files

## Actors

- Public submitter: no account, submits by email, then uses tracking code and PIN.
- Chair: authenticated staff user with the `chair` role.
- Reviewer: authenticated staff user with the `reviewer` role.
- Admin: reserved role for future staff management.

## Module Ownership

- Public submission and tracking live in REC public controllers and Inertia pages.
- Chair workflow owns queue, completeness screening, routing, assignments, decisions, and archive.
- Reviewer workflow owns assigned reviews and reviewer assessment payloads.
- REC domain tables store JSON payloads to preserve old form data while Laravel-specific screens evolve.

## Security

- Public submitter records are separate from `users`.
- Chair queue hides records until PI email verification succeeds.
- Tracking PINs are hashed.
- Staff access uses Laravel authentication, role middleware, and controller authorization.
- REC uploaded documents live under `storage/app/private/rec_storage` and are never exposed through public storage links.
