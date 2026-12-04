# KISMEC Certificate Management & Generation System

A production-ready PHP 8.2–8.4 & MySQL 5.7.x+ web application for managing KISMEC training events, participant registrations, attendance, A4 landscape PDF certificate generation, email/WhatsApp notifications, reporting, and secure guest certificate retrieval.

## Advantages of This System

- **Ultra-Fast On-the-Fly PDF Generation**: Uses **FPDF + FPDI** (`~20ms` per certificate) with a full-bleed A4 Landscape background (`csm_kismec_sign.png`), eliminating slow HTML-to-PDF overhead, stale cached PDFs, and disk-permission issues on shared hosting.
- **100% Offline Vector QR Verification**: Generates crisp vector QR codes locally via `chillerlan/php-qrcode`—no external QR API, no outbound cURL dependency, and no `gd`/`mbstring` required.
- **Tamper-Proof & PDPA-Compliant**:
  - QR verification links use `AES-256-CBC` + `HMAC-SHA256` encrypted `ref` tokens (never exposing sequential IDs or IC numbers in URLs).
  - Public verification (`verify.php`) masks IC numbers strictly (`******-**-**39`) and hides personal birth-date digits.
  - Admin tables mask IC numbers, and all public lookups/registrations are protected with CSRF tokens and IP rate limiting.
- **Zero-Friction Guest Workflow**: Two-step IC check on `index.php` automatically detects returning participants (requiring only event selection), marks attendance `Present`, and issues their downloadable PDF certificate immediately.
- **Shared-Hosting & cPanel Ready**: Pure PHP 8.2–8.4 + MySQL 5.7.x+ with built-in `mbstring` polyfills (`Polyfills.php`), requiring no Node.js, Python, or background services.

---

## Features

- **Glassmorphism UI**: Mobile-responsive Bootstrap 5.3 + Bootstrap Icons interface with frosted glass panels, collapsible guest mobile navbar (`<768px`), mobile-optimized IC lookup and registration forms (`inputmode="numeric"`, stacked buttons, iOS zoom prevention), collapsible admin sidebar navigation, and Chart.js analytics.
- **Role-Based Access Control (RBAC)**:
  - **Super Administrator**: Full access including User & Role management, System Settings, Certificate Template customization, and Audit Logs.
  - **Administrator / Staff**: Granular module permissions (`events`, `participants`, `attendance`, `certificates`, `notifications`, `reports`).
  - **Guest / Participant**:
    - `public/index.php`: Two-step IC-check Event Registration (auto-marks `Present` and generates certificate immediately).
    - `public/cert.php`: Secure IC-number lookup portal to retrieve and download all issued certificates.
    - `public/verify.php`: QR-code certificate authenticity verification page.
- **Event, Participant & Attendance Management**:
  - Events support `start_date` and `end_date` (displaying single date when equal, or `start_date - end_date` range across portals, PDFs, and notifications).
  - Many-to-many participant-to-event attendance tracking with unique `(event_id, participant_id)` constraints.
  - Malaysian NRIC validation/normalization (`xxxxxx-xx-xxxx`) and Malaysian phone formatting (`019-4090980`).
  - Participant education status (`Masih Bersekolah`, `Tamat Sekolah`, `Masih belajar Tahap Sijil`, `Lepasan Sijil`, `Lepasan Diploma`, `Lepasan Ijazah`) with conditional field of study (`Engineering` / `Bukan Engineering`).
  - Super Administrators can delete attendance records (including associated certificates) directly from the Attendance List.
  - Events with issued certificates are protected from accidental deletion.
- **Visual Certificate Designer & A4 Landscape PDF (FPDF + FPDI)**:
  - Interactive drag-and-drop designer (`public/settings/designer.php`) for positioning text fields, images, and the QR code on an A4 Landscape canvas, with live PDF preview and image uploads.
  - Full-bleed background (`public/img/csm_kismec_sign.png`), configurable text, `start_date - end_date`, reference number (`KISMEC-2026-000001`), and embedded verification QR code.
- **Email (PHPMailer) & WhatsApp Cloud API (Optional)**:
  - Configurable SMTP (TLS/SSL) with HTML email template and time-limited hashed download tokens (`SHA-256`).
  - Optional WhatsApp Business Cloud API integration using approved templates; degrades gracefully with `unavailable` status when not configured.
- **Reports & Audit Trail**:
  - Event participation, attendance, certificate issuance, email, and WhatsApp reports with CSV export and print-friendly styling.

---

## Project Structure

```text
event_cert/
├── app/
│   ├── Controllers/
│   │   ├── AttendanceController.php
│   │   ├── AuditLogController.php
│   │   ├── AuthController.php
│   │   ├── CertificateController.php
│   │   ├── DashboardController.php
│   │   ├── DesignerController.php
│   │   ├── EventController.php
│   │   ├── GuestController.php
│   │   ├── ParticipantController.php
│   │   ├── ReportController.php
│   │   ├── SettingController.php
│   │   └── UserController.php
│   ├── Helpers/
│   │   ├── Bootstrap.php
│   │   ├── Database.php
│   │   ├── Env.php
│   │   ├── Polyfills.php      # Pure-PHP mbstring fallbacks for shared hosting
│   │   ├── RateLimiter.php
│   │   ├── Security.php       # CSRF, IC/phone formatting, AES/HMAC QR tokens
│   │   ├── Session.php
│   │   └── View.php
│   ├── Libraries/
│   │   ├── fpdf/              # FPDF core library
│   │   └── fpdi/              # FPDI PDF library
│   ├── Middleware/
│   │   └── AuthMiddleware.php
│   ├── Models/
│   │   ├── AttendanceModel.php
│   │   ├── AuditLogModel.php
│   │   ├── CertificateModel.php
│   │   ├── CertTemplateModel.php
│   │   ├── EventModel.php
│   │   ├── ParticipantModel.php
│   │   ├── SettingModel.php
│   │   └── UserModel.php
│   ├── Services/
│   │   ├── CertificateService.php
│   │   ├── PdfService.php     # On-the-fly FPDF/FPDI + local vector QR generator
│   │   ├── EmailService.php
│   │   └── WhatsAppService.php
│   └── Views/
│       ├── attendance/
│       ├── auth/
│       ├── certificates/
│       ├── dashboard/
│       ├── errors/
│       ├── events/
│       ├── guest/
│       ├── layouts/
│       ├── logs/
│       ├── participants/
│       ├── reports/
│       ├── settings/
│       └── users/
├── config/
│   ├── app.php
│   ├── database.php
│   └── services.php
├── database/
│   ├── database.sql           # Full MySQL 5.7.x+ schema & seed data
│   ├── migrate_event_dates.sql
│   └── migrate_participant_education.sql
├── public/
│   ├── index.php              # Guest Event Registration (2-step IC check)
│   ├── cert.php               # Guest Certificate Retrieval Portal
│   ├── verify.php             # Public QR Certificate Verification
│   ├── register.php           # Legacy registration alias
│   ├── login.php              # Admin Login
│   ├── logout.php
│   ├── dashboard.php          # Admin Dashboard with Chart.js
│   ├── download.php           # Controlled PDF Download Endpoint
│   ├── events/
│   ├── participants/
│   ├── attendance/
│   ├── certificates/
│   ├── reports/
│   ├── guest/
│   ├── users/
│   ├── settings/
│   │   ├── index.php          # System Settings
│   │   └── designer.php       # Visual Certificate Template Designer
│   ├── logs/
│   ├── assets/
│   │   ├── css/glass.css
│   │   └── js/app.js
│   └── img/
│       ├── templates/         # Uploaded certificate template backgrounds
│       ├── cert_kismec_01.png
│       ├── cert_kismec_02.png
│       ├── cert_kismec_03.png
│       ├── cert_kismec_templete.png
│       ├── csm_kismec_sign.png
│       ├── kismec.png
│       └── signature.png
├── storage/
│   ├── certificates/
│   ├── logs/
│   └── cache/
├── vendor/                    # Composer dependencies (chillerlan/php-qrcode, phpmailer, dompdf)
├── .env.example
├── .htaccess
├── composer.json
├── composer.lock
└── README.md
```

---

## Local Development Setup (XAMPP — Windows / macOS)

1. **Install XAMPP** (PHP 8.2+ / 8.4) and place the project in `C:\xampp\htdocs\event_cert` (Windows) or `/Applications/XAMPP/xamppfiles/htdocs/event_cert` (macOS).
2. **Start Apache and MySQL** from the XAMPP Control Panel.
3. **Create & Import Database**:
   - Open `http://localhost/phpmyadmin`
   - Import `database/database.sql` (this creates the `kismec_cert` database, all 10 tables, default settings, and default admin accounts).
4. **Configure Environment**:
   - Copy `.env.example` to `.env`.
   - Update `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and `APP_URL` (or leave `APP_URL` blank for automatic URL detection).
5. **Install Composer Dependencies** (if `vendor/` is not already present):
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
6. **Verify Assets**:
   - Ensure `public/img/kismec.png` and `public/img/signature.png` exist.
7. **Run the Application**:
   - Guest Portal: `http://localhost/event_cert/public/`
   - Admin Login: `http://localhost/event_cert/public/login.php`

### Default Login Credentials

| Role | Username | Default Password |
|---|---|---|
| Super Administrator | `superadmin` | `Admin@1234` |
| Staff Administrator | `staff` | `Staff@1234` |

> **IMPORTANT**: Change both default passwords immediately after your first login via **Users & Roles**.

---

## Production Deployment (cPanel with PHP 8.4 & MySQL 5.7.x)

### Option A: Domain Document Root Points to `public/` (Recommended)
1. Upload the project to `/home/<cpanel_user>/certificate-system/`.
2. In cPanel **Domains**, set the domain/subdomain Document Root to `/home/<cpanel_user>/certificate-system/public`.
3. Create a MySQL database and user in cPanel **MySQL Databases**, then import `database/database.sql` via phpMyAdmin.
4. Copy `.env.example` to `.env` inside `/home/<cpanel_user>/certificate-system/.env` and set:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://certificates.yourdomain.com`
   - Database credentials (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`)
5. Run `composer install --no-dev --optimize-autoloader` via cPanel Terminal (or upload `vendor/`).
6. Set writable permissions on `storage/certificates`, `storage/logs`, and `storage/cache` (`755`).
7. Enable **AutoSSL / Let's Encrypt** so HTTPS is enforced.

### Option B: Shared cPanel Without Changing `public_html` Document Root
If you cannot change the document root away from `public_html`:
1. Place `app/`, `config/`, `database/`, `storage/`, `vendor/`, and `.env` **outside** `public_html`, e.g. in `/home/<cpanel_user>/kismec_core/`.
2. Copy the contents of `public/` into `/home/<cpanel_user>/public_html/certificates/` (or `public_html/`).
3. Update the `require_once` path to `Bootstrap.php` in the public `.php` entrypoints to point to `/home/<cpanel_user>/kismec_core/app/Helpers/Bootstrap.php`.

### Production Checklist
- [ ] `APP_DEBUG=false` and `APP_ENV=production` in `.env`
- [ ] Default `superadmin` and `staff` passwords changed
- [ ] HTTPS / SSL active (cookies automatically set `Secure` flag)
- [ ] `storage/`, `config/`, `database/`, `vendor/`, `.env` inaccessible via HTTP
- [ ] SMTP host, port, credentials, and sender email configured in **System Settings**
- [ ] WhatsApp Cloud API credentials configured (if using WhatsApp notifications)
- [ ] Automated daily MySQL & `storage/certificates/` backup configured in cPanel

---

## Troubleshooting

- **PDF images missing**: Confirm `public/img/kismec.png` and `public/img/signature.png` exist and are readable by Apache/PHP.
- **Database connection error**: Verify `DB_HOST` (`127.0.0.1` vs `localhost`), `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.
- **Emails not sending**: Check SMTP credentials in **System Settings** and inspect `storage/logs/app.log` or **Notifications** logs.
- **WhatsApp shows "Unavailable"**: WhatsApp Cloud API is optional; enable it and enter your Phone Number ID, Access Token, and approved template name in **System Settings**.
