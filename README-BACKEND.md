# VEYGO Backend Phase 1
1. Commit first. Extract into the folder containing `artisan`, accept replacements.
2. Delete old demo files (PowerShell, from the project folder):
   Remove-Item -ErrorAction Ignore app/Support/Demo.php, config/demo.php, routes/demo-admin.php, resources/views/admin/crud.blade.php, resources/views/admin/handover.blade.php, resources/views/components/actions.blade.php, resources/views/components/record-form.blade.php, download-images.ps1, README-VEYGO.md
3. `php artisan optimize:clear` then `composer run dev`. Do NOT run migrate:fresh (no new migrations).

Test logins (seeded password for all: `password`; change before any real deployment)
- Admin admin@veygo.test, Manager manager1@veygo.test, Agent agent1.1@veygo.test -> /staff/login
- Customer sara@example.com -> /login
