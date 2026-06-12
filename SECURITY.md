# Security overview

Security controls and design decisions, mapped against OWASP API Security Top 10 (2023)

## Authentication

- **Bearer tokens** via Laravel Sanctum. Issued by `POST /v1/auth/login`, revoked by `POST /v1/auth/logout`.
- **Password hashing** uses Laravel's default `bcrypt` (cost 10)
- **Brute-force protection:** `POST /v1/auth/login` is rate-limited to **5 attempts per minute**. `POST /v1/auth/register` is rate-limited to **10 per hour**.

## Authorization

- **Laravel policies** (`CampaignPolicy`, `DonationPolicy`) gate every state-changing operation. Controllers call `$this->authorize(...)` or equivalent before mutating resources.
- **Resource visibility:** `GET /v1/donations/{id}` returns **404 in both not-found and not-authorized cases** to prevent existence enumeration.
- **Campaign ownership** is enforced for update and delete. Any authenticated employee may view and donate.

## Input Validation

- Every endpoint uses a dedicated FormRequest with explicit validation rules. No raw input reaches services or models.
- Mass-assignment is controlled via $fillable, computed fields like collected_amount are excluded.

## Rate Limiting

- `POST /v1/auth/login` - 5/min with `email | ip` values paired
- `POST /v1/auth/register` - 10/hour with `email \| ip` values paired
- `POST /v1/auth/sso/exchange` - 10/min with `email \| ip` values paired
- `POST /v1/donations` - 10/min with authenticated `user id` value

## CORS

Default `config/cors.php` allows any origin for `api/*`. Production deploys must tighten `allowed_origins` to the corporate frontend domains.

## Money Handling

- Currency conversion at the payment-gateway boundary uses `bcdiv` / `bcmul` rounding errors.
- Donations inherit currency from the target campaign.

## Information Disclosure

- **Login failure** returns a generic `"Invalid credentials"` regardless of whether the email exists.
- **Registration with an existing email** does still return a validation error (`unique:users,email`).

## Dependencies

- PHPStan level 8 as a part of technical assignment.

## Reference

- [OWASP API Security Top 10 (2023)](https://owasp.org/API-Security/editions/2023/en/0x11-t10/) - design checklist.
- [Laravel Security best practices](https://laravel.com/docs/security).
