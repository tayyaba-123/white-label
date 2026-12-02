# Pull requests

One feature per PR, stacked in the suggested order. Each PR targets the branch
before it (PR 1 targets `main`), uses Conventional Commits, must pass CI
(Pint, tests, asset build) and is merged by a reviewer — never by its author.
After a PR is merged, the next one is retargeted to `main`.

---

## 1. `feat/tenancy-setup` → `main`

**feat(tenancy): stancl/tenancy setup with a database per tenant**

- Installs stancl/tenancy ^3.8 with one SQLite database per tenant (`database/tenant_{id}.sqlite`), tenant migrations in `database/migrations/tenant`.
- Tenants identified by domain; central routes (`/admin`) only answer on central domains, tenant routes only on tenant domains.
- Separate guards and logins: `central` (central admins) and `web` (tenant users); the tenant session is bound to the tenant it was created on.
- Central, tenant and auth layouts with a brandable Tailwind theme.
- CI workflow: Pint, PHPUnit, Vite build.

**Testing:** `AuthenticationTest` — logins are separate, credentials don't cross over, routes 404 on the wrong kind of domain.

## 2. `feat/tenant-lifecycle` → `feat/tenancy-setup`

**feat(tenants): tenant lifecycle and domains**

- Guided creation: details → domains → (branding, PR 3) → first tenant admin. Creating a tenant creates and migrates its database.
- Tenant list with search, status filter, sort, user counts, domains and created date; edit, suspend, reactivate, delete with typed confirmation.
- Suspended tenants show a "suspended" page on all their domains and their users can't log in.
- Domains: subdomain + custom domains, one primary, add/remove, format + uniqueness validation, the last (and the primary) domain can't be removed.
- Central team: super admin (full access) and support (view + impersonate). All checks via `TenantPolicy` / `CentralAdminPolicy`.

**Testing:** `TenantLifecycleTest`, `DomainManagementTest`, `CentralTeamTest`.

## 3. `feat/white-label-settings` → `feat/tenant-lifecycle`

**feat(branding): white-label settings**

- App name, logo, favicon, primary/accent colors, support email; sidebar links (label, URL, icon, order) and footer links.
- Stored centrally (`tenant_brandings`, `tenant_links`), applied to the tenant layout, login and suspended pages.
- Cached per tenant (`tenant:{id}:branding`), cleared on save by model events.
- Branding step added to the creation wizard.

**Testing:** `BrandingTest`.

## 4. `feat/tenant-roles` → `feat/white-label-settings`

**feat(tenant): tenant roles and user management**

- Tenant admin / tenant user roles; admins manage users (create, edit, role, delete) with guards against removing the last admin or demoting yourself.
- Profile page for name, email and password (current password required).
- `UserPolicy` for every check.

**Testing:** `UserManagementTest`.

## 5. `feat/contacts-crm` → `feat/tenant-roles`

**feat(crm): contacts, tags, notes and CSV import**

- Contacts (name, email, phone, company), shared flag, tags and notes; search and tag filter.
- Admins see all contacts; users see their own and shared ones (`ContactPolicy`, `Contact::visibleTo`).
- CSV import as a queued job, validating every row and reporting skipped rows with row number and reason.

**Testing:** `ContactsTest`, `CsvImportTest`.

## 6. `feat/central-impersonation` → `feat/contacts-crm`

**feat(impersonation): central → tenant impersonation**

- Uses stancl's `UserImpersonation` feature: short-lived (60 s), single-use tokens bound to tenant + user.
- Persistent "You are impersonating X" banner with Stop, which returns to the central admin page you started from.
- The impersonated user's email and password can't be changed; can't start a new impersonation while impersonating.
- Every link issue, start and end is written to `impersonation_logs` (central DB).

**Testing:** `CentralImpersonationTest`.

## 7. `feat/tenant-impersonation-audit` → `feat/central-impersonation`

**feat(impersonation): tenant impersonation and audit log**

- Tenant admins can log in as their own users with a lower role; never as admins, never themselves, never while impersonating.
- Stop returns to the tenant's user list as the original admin.
- Audit log: central page with tenant/context/active/search filters, per-tenant tab, dashboard widget, and a tenant-admin page limited to their tenant (`ImpersonationLogPolicy`).

**Testing:** `TenantImpersonationTest`.

## 8. `feat/isolation-seeders-readme` → `feat/tenant-impersonation-audit`

**test: isolation suite, demo seeders and README**

- Isolation tests for data, sessions, branding cache, CSV imports (including a real queue worker processing jobs from two tenants) and impersonation links.
- Seeders: two fully branded demo tenants (Acme, Globex) with domains, logos, links, an admin, users, contacts, tags and notes; central super admin and support user.
- README with setup (Herd or `artisan serve`), demo logins, architecture notes and "What I learned".
- Tests never touch the real public disk; Laravel's local-disk file route is disabled.

**Testing:** `tests/Feature/Isolation/*`, `SeederTest`.
