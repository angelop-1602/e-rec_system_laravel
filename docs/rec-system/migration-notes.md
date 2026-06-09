# Migration Notes

## Copied

- REC DOCX templates from `C:\Users\apera\rec\public\rec-forms`.
- Reviewer JSON form definitions from `C:\Users\apera\rec\public\Form*.json`.
- Workflow rules, status names, review routes, review kinds, decision results, and document selection intent.

## Rewritten

- Supabase auth becomes Laravel/Fortify staff auth.
- Supabase public submitter access becomes email verification plus tracking code and PIN.
- Supabase RLS becomes Laravel policies, role checks, and controller authorization.
- Supabase storage metadata becomes Laravel private filesystem metadata.
- Next server actions become Laravel controllers, form requests, services, and mailables.

## Not Ported Directly

- Next App Router files, `next/link`, `next/navigation`, route handlers, and metadata exports.
- Supabase clients, cookies, RLS functions, and storage bucket policies.
- Node-only DOCX generation dependencies.

There are no live Supabase records to import, so the Laravel/MySQL schema starts clean.
