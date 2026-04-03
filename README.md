# Notification Service Control Panel

A CodeIgniter 3 admin panel for managing SMS and email notification provider configurations, usage monitoring, and cost controls. Built for operations teams that need centralized oversight of Twilio SMS and SendGrid email delivery pipelines.

## Features

- **Encrypted API Key Storage** — Provider credentials (Twilio SID/Auth Token, SendGrid API keys) are stored with AES-256 encryption and never exposed in plain text after initial entry. Keys are masked in the UI and audit logs.
- **Feature Toggles** — Global kill switch and per-provider toggles for SMS and email channels. Changes take effect immediately and are recorded in the audit log.
- **Rate Limits & Cost Controls** — Configurable monthly message caps, per-user rate limits (requests/minute), and alert thresholds that trigger warnings before limits are reached.
- **Usage Metrics Dashboard** — Real-time view of messages sent (today/month), failure rates, average response times, and per-provider breakdowns.
- **Audit Logging** — Every configuration change is recorded with the admin user, previous value, new value, and timestamp.
- **Connection Testing** — One-click connectivity verification for each provider without exposing credentials in the response.

## Requirements

- PHP 7.4+
- MySQL 5.7+ or MariaDB 10.3+
- CodeIgniter 3.1.x
- OpenSSL extension (for key encryption)

## Installation

1. Clone this repository into your web server's document root.
2. Import `sql/schema.sql` into your MySQL database.
3. Configure `application/config/database.php` with your database credentials.
4. Configure `application/config/notification.php` with your encryption key.
5. Set the `base_url` in `application/config/config.php`.
6. Ensure `application/logs/` and `application/cache/` are writable by the web server.

## Configuration

Edit `application/config/notification.php` to set:

- Encryption key and cipher for API key storage
- Default monthly message caps
- Default per-user rate limits
- Alert threshold percentages

## Database Schema

The schema consists of four tables:

- `notification_settings` — Key-value store for provider credentials and configuration, with an encrypted flag indicating which values require decryption.
- `notification_usage_logs` — Per-message delivery log with provider, user, token count, response time, and success status.
- `settings_audit_log` — Immutable record of every configuration change made through the admin panel.
- `users` — Admin user accounts with bcrypt-hashed passwords and role assignments.

## Security

- All forms include CSRF tokens (CodeIgniter CSRF protection enabled).
- API keys are encrypted at rest using AES-256-CBC via CodeIgniter's encryption library.
- Passwords are hashed with `password_hash()` (bcrypt) and verified with `password_verify()`.
- All user input is validated server-side and escaped with `htmlspecialchars()` in views.
- Admin sessions use secure, HTTP-only cookies with configurable expiration.
- Connection test endpoints return only success/failure status, never raw API responses or credentials.

## License

MIT
