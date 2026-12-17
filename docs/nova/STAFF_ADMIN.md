# NOVA staff administration

## First administrator

The first NOVA administrator is created from an existing `users` account through an interactive CLI command. This avoids adding a bootstrap endpoint to the phone-only website login.

After confirming the target database and applying the additive NOVA migration in that environment, run:

```powershell
php artisan nova:bootstrap-admin <users-id> <employee-code>
```

The command asks for a password twice without echoing it, requires at least 12 characters, shows the selected account for confirmation, and records a bootstrap audit event. It **replaces the selected existing account's shared `users.password`**. Use the employee code currently approved by the business; the system does not generate an `NS` or `NV` prefix while that decision remains open.

Use the PHP 8.2+ runtime required by this repository. Do not run the command until the DB target and account ID have been checked.

## Add staff

An active NOVA Admin opens **Nhân sự → Thêm nhân sự mới** and completes:

1. Basic details. A matching existing phone links the existing account and leaves its current password unchanged; otherwise the form creates a new shared `users` account with a password entered once.
2. Role. Nova Admin is not assignable from this form.
3. Management relationship and stable recruiter origin. CTV and CG stay in separate branches. A staff member may remain in training before assignment.
4. Employee code, training/active status, and final confirmation.

Active CTV/CG staff need the appropriate active team lead before sign-in is enabled. Management transfers are Admin-approved, require a reason, close the previous effective-dated relationship, create a new relationship, and write an audit event. Recruiter origin never changes during a management transfer.

To set the shared password for a linked staff account that still uses the legacy default, keep the profile in training and run `php artisan nova:staff:set-password <users-id>` from the confirmed target environment. The command hides both password entries and clears the remember token; it changes the shared `users.password` used by account flows that check that password.

Suspended staff cannot access Nova routes. Before suspending or ending a profile, an Admin hands customers, current listing-workflow ownership, unfinished tasks, and unread reminders for transferred tasks to an active colleague with a reason. Changes and audit entries run in one transaction. Source attribution and authored/history records remain unchanged. Direct reports must still be reassigned first. Ending a profile is terminal; records are retained.

## Local demo data

The confirmed local database has a synthetic staff directory created by `Database\Seeders\NovaDemoSeeder`: one NOVA Admin, two CTV team leads, three CTV profiles across active/training/suspended states, one expert team lead, one active expert, and one consultant. It includes separate recruitment and management relationships, plus an old manager assignment for the active CTV. All names, phone numbers, emails, and employee codes are marked as demo data.

The demo admin employee code is `NOVA-DEMO-ADMIN`. The seeder assigns random passwords and never prints them; to sign in locally, obtain that profile's `users.id` and set a local demo password with `php artisan nova:staff:set-password <users-id>`. Run the seeder again safely with `php artisan db:seed --class="Database\Seeders\NovaDemoSeeder"`.
