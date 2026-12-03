GTMS - complete site package (2026-11-18)
=========================================

Full replacement of the live files: code + vendor + all uploaded documents
(public/uploads, as downloaded from live on 17-Nov-2026). The live database
is already updated, so no SQL step.

NOT in the zip: .env  (live settings, database password, APP_KEY)

Steps
1. Download the live .env (and, if anyone uploaded files after the download,
   the live public/uploads folder) BEFORE deleting anything.
2. Delete the old site files, upload this zip and extract it.
3. Put the live .env back in the site root.
4. Clear the caches (SSH):
     php artisan route:clear
     php artisan view:clear
     php artisan config:clear
   Without SSH: delete the files inside storage/framework/views/ and
   bootstrap/cache/ (keep the folders and .gitignore).
5. Folders storage/, bootstrap/cache/ and public/uploads/ must stay writable (775).

What changed in this release
- PPT stage validation gate (6.2 / 6.3), PPT -> Mining / EC revision loop
  with Stay / Go popup; reopened Mining / EC go through 6.2 - 6.4 again.
- EC "Edit Details"; EC -> DGPS only from the EC Certificate.
- EC Certificate: password prefill, resume at last step, Add Document.
- Approved applications list only uploaded documents; no Flag after approval.
- EC Compliance "Others" mineral name; Mining checklist follows the chosen
  Nature of Work; B1 sub category EIA.
- Customer ledger / financial reports: all applications listed, payments
  recorded in applications counted, real bank details on the statement.
- Email keeps capital letters; EC wizard blocks missing mandatory documents.
