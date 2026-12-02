# EventHub – Event Management System (Core PHP 8, custom MVC, MySQL)

## 1. Install on Windows / XAMPP
1. Copy the `ems` folder to `C:\xampp\htdocs\ems`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel (enable `mod_rewrite`, on by default).
3. Open **phpMyAdmin → Import** and import `database/schema.sql` (creates `ems_db` + demo data).
4. If your MySQL root has a password, edit `app/config/config.php`.
5. Browse to **http://localhost/ems/** (the root `.htaccess` forwards to `public/`).

| Role | Email | Password |
|---|---|---|
| Admin | admin@ems.local | Admin@123 |
| Organizer | organizer@ems.local / organizer2@ems.local | Admin@123 |
| Participant | participant@ems.local / participant2@ems.local | Admin@123 |

Change these after first login. Emails (password reset, etc.) are written to `storage/mail.log` because XAMPP has no mail server.

## 2. Architecture
```
public/index.php      front controller (sessions, autoload, error handling)
app/config/           config.php, routes.php  (method + pattern + controller@action + allowed roles)
app/core/             App (router + RBAC + CSRF), Controller, Database (PDO), Auth, Validator, Mailer, helpers
app/models/           User, Event, Category, Registration, Feedback, Notification, Audit
app/controllers/      Auth, Password, Profile, Event (public), Registration, Manage (organizer+admin), Admin, Notification
app/views/            layouts + one folder per area
database/schema.sql   tables, constraints, indexes, seed data
```
Every request: `index.php → App::run → route match → role check → CSRF check (all POST) → Controller → Model (PDO prepared statements) → View`.

## 3. Feature checklist
**Visitors**: browse/search/filter published events (text, category, dates, open/upcoming/past), event details, reviews, “Add to calendar” (.ics).
**Participant**: register/login, profile, change password, forgot/reset password, register for events, **waiting list with automatic promotion**, cancel (rule: ≥ 24 h before start; waitlist anytime before start), registration history/status, printable **ticket with unique code**, attendance status, **reviews (1–5★) after attending**, in-app **notifications**.
**Organizer**: dashboard, create/edit/publish/unpublish/cancel **own** events, image upload, capacity monitoring, participant list (registered/waitlist/cancelled), mark attendance (single, bulk, **ticket-code check-in**), event report + CSV export, profile.
**Admin**: dashboard statistics (DB-driven), user CRUD / activate / deactivate / unlock, create organizers, all events, categories CRUD, all registrations (cancel), attendance monitor, summary reports + CSV, **audit log** with filters.

## 4. Business rules enforced on the server
- Event: title/description/venue required; capacity 1–100 000 (and ≥ already-registered); end > start; registration closes > opens and ≤ event start; start not in the past; DB `CHECK` constraints repeat these rules.
- Registration blocked when: unpublished, cancelled, completed/finished, already started, before opening, after deadline.
- Full event → waitlist; a cancellation or capacity increase promotes the oldest waitlisted participant.
- Organizers can only touch their own events (403 + audit entry otherwise).
- Attendance can be marked only for confirmed registrations after the event starts.
- Cancelled events cannot be edited; events with registrations cannot be unpublished.

## 5. Concurrency / data integrity
- `registrations` has `UNIQUE(event_id, user_id)` → duplicates impossible; re-registering reactivates the row, and every state change is stored in `registration_history`.
- `register()` and `cancel()` run in a transaction that locks the event row with `SELECT … FOR UPDATE`, so capacity check + insert are atomic (tested: 10 simultaneous requests for 3 seats → exactly 3 registered, 7 waitlisted).

## 6. Security / authentication
Password hashing (`password_hash`), strength policy, login lockout (5 failures → 15 min, admin can unlock), session ID regeneration on login, idle timeout (30 min), inactive accounts blocked, CSRF tokens on all POSTs, prepared statements everywhere, output escaping, RBAC on every route, secure file uploads (MIME + size + random names, scripts denied in `/uploads`), CSV-injection guard, security headers, full audit trail, hashed one-time password-reset tokens with expiry.

## 7. Suggested test plan (for your report)
| # | Case | Expected |
|---|---|---|
| 1 | Visitor opens `/admin/dashboard` | redirect to login |
| 2 | Participant opens `/manage/events` | 403 |
| 3 | Organizer opens another organizer’s event edit URL | 403 + audit log |
| 4 | Register twice for same event | second attempt rejected |
| 5 | Register for full event | added to waiting list |
| 6 | Cancel a confirmed seat | next waitlisted promoted + notified |
| 7 | Create event with end < start / capacity −5 | rejected with messages |
| 8 | Register after deadline / cancelled / finished event | rejected |
| 9 | 5 wrong passwords | account locked 15 min |
| 10 | POST without CSRF token | HTTP 419 |
| 11 | Mark attendance before start | rejected |
| 12 | Upload `.php` renamed to `.jpg` | rejected |

## 8. Ideas for future work
Email delivery via SMTP, QR-code tickets, paid events, recurring events, REST API, 2-factor authentication.
