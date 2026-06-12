# CSR Donation Platform

A RESTful API for an internal corporate employee donation platform, built as part of a technical assignment.

**Author:** Artem Baida  
**Stack:** Laravel 13, PHP 8.3, MySQL 8.4, Docker

---

## Quick Start

```bash
# Build and start containers
make setup

# Or step by step
make build
make up
make migrate
```

The API will be available at `http://localhost:8080`.

**Seeded test user:** `test@acme.com` / `password` - use this to log in via `POST /api/v1/auth/login` and obtain a bearer token for the protected endpoints.

For a guided walkthrough see [`docs/REVIEWER.md`](docs/REVIEWER.md).

---

## Running Tests & Static Analysis

```bash
make test       # Pest test suite
make analyse    # PHPStan level 8
```

---

## API Overview

All endpoints are prefixed with `/api`. Protected endpoints require a Bearer token.

The OpenAPI scheme is in [`docs/openapi.yaml`](docs/openapi.yaml) - OpenAPI 3.1.

**Conventions**

- All monetary values are in the currency's **minor units** (e.g. `10000` = €100.00). See the [Money handling decision](#technical-decisions) for the rationale.
- Donations inherit currency from the target campaign - `currency`.
- `POST /donations` supports the `Idempotency-Key` header for safe retries. Replays return the original donation with `200 OK`; first calls return `201 Created`.

### Authentication

 - POST `/api/v1/auth/register` - register a new employee account
 - POST `/api/v1/auth/login` - login, returns Bearer token
 - POST `/api/v1/auth/logout` - logout (invalidates token)

### Campaigns
 - GET `/api/v1/campaigns` - list all campaigns
 - POST `/api/v1/campaigns` - create a campaign
 - GET `/api/v1/campaigns/{id}` - get a campaign
 - PUT `/api/v1/campaigns/{id}` - update a campaign (owner only)
 - DELETE `/api/v1/campaigns/{id}` - delete a campaign (owner only)

### Donations
 - GET `/api/v1/donations` - list authenticated user's donations
 - POST `/api/v1/donations` - create a donation
 - GET `/api/v1/donations/{id}` - get a donation

### Example: Create a donation

```bash
curl -X POST http://localhost:8080/api/v1/donations \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer {token}" \
  -H "Idempotency-Key: unique-client-key" \
  -d '{"campaign_id": 1, "amount": 10000}'
```

---

## Architecture

### Layer Structure

The application follows a layered architecture separating HTTP concerns from business logic:

- **Controllers** - handle HTTP input/output only, delegate to services
- **Form Requests** - validation and authorization
- **Services** - business logic (`DonationService`)
- **Models** - Eloquent ORM with explicit casts and relationships
- **Resources** - API response transformation
- **Events/Listeners** - side effects decoupled from core logic

### Payment Gateway Abstraction

The active payment gateway is swappable - a single `PaymentGatewayInterfac`e defines the contract, and concrete adapters (Adyen, Bank Transfer) implement it.

```
PaymentGatewayInterface
  AdyenPaymentGateway (mock)
  BankTransferPaymentGateway (mock)
```

The active gateway is selected via environment variable:

```
PAYMENT_GATEWAY=adyen   # or bank_transfer
```

### Idempotency

Donations support idempotency via the `Idempotency-Key` request header.
If a client sends the same key twice (e.g. after a network timeout), the original donation is returned without creating a duplicate.
The key is stored as a unique index. On each request, the lookup uses a database write lock (`lockForUpdate`) inside the transaction to prevent race conditions under concurrent retries.

### Domain Events

Donation confirmation is handled via a `DonationMade` event dispatched after a successful payment.
The `SendDonationConfirmation` listener handles the notification (currently logs, on live would send email).
The listener implements `ShouldDispatchAfterCommit` to ensure the confirmation only fires after the transaction has successfully committed.

### Database Transactions

The entire donation flow - payment charge, donation record creation, and campaign `collected_amount` increment - runs inside a single database transaction.
If any step fails, the whole operation is rolled back.

### Observability
#### Health endpoints

Two operational endpoints live outside the /v1 prefix - they're for infrastructure (container orchestrators, load balancers), not API clients

- **`GET /api/health`** - liveness probe. Returns 200 if the application process is alive. The orchestrator uses it to decide to start/restart the container. 
- **`GET /api/ready`** - readiness probe. Returns 200 if the application can serve traffic right now (DB connectivity verified) and returns 503 if a critical dependency (db) is down. The orchestrator uses it to decide whether to include the container in request routing

#### Request correlation ID
Header with request correlation IDs (`X-Request-Id` + `Log::withContext`) is not implemented at this scope.
See "Technical Decisions" below.

### Security

See [`SECURITY.md`](SECURITY.md) for the full security overview. OWASP API Security Top 10 (2023) is the design checklist.

---

## Assumptions

- **One employee = one user account.** Sanctum auth handles authentication. A mock SSO endpoint (POST /v1/auth/sso/exchange) shows how real SSO would plug in - JIT provisioning, claim-to-role mapping, Sanctum token issue.
- **Currency is EUR by default.** Multiple currencies are supported at the data model level (`currency` field). 
- **`Idempotency-Key` is optional.** If omitted, a UUID is generated server-side. In production this header would be required, enforced via middleware, to guarantee safe client-side retries.
- **Payment gateways are mocked.** Both Adyen and Bank Transfer adapters are mock to emulate responses.
- **Donations are immutable.** Once created, a donation cannot be edited or deleted
- **Donor data is snapshotted at donation time.** `donor_name` and `donor_email` are stored directly on the donation record. If a user is later deleted, `user_id` is set to `null` but the donor identity is preserved for audit purposes
- **Campaign ownership.** Only the campaign creator can update or delete their campaign. Any authenticated employee can donate to any campaign.

---

## Technical Decisions

 - Laravel Sanctum - token-based auth suitable for B2B API and simpler than Passport
 - PHPStan level 8 - strict type safety
 - `bigint` minor units for money - integer cents - no floats, no rounding bugs. The only math is addition and comparison.
 - Enums for statuses - PHP 8.1+ native, type-safe
 - Pest for testing - required in the task specs
 - API error responses - Laravel's default `{message, errors}` is sufficient for a single internal client. Richer error responses (code, detail, field) become valuable when external clients need to handle errors programmatically.

---

## Intentional omissions
**Audit log** - immutable donation records + auth logs partially compensate. Worth adding when compliance or admin accountability is required

**Request correlation IDs** - useful once logs need to be traced across multiple requests or handed off to support.

**Formal state machine** - enums + listener handle it fine at this scale. Library makes sense when flows get complex - refunds, disputes, multi-step approvals.

**Real SSO** - mock covers JIT provisioning and role mapping. Real IdP replaces the secret check with token verification.

**Multi-tenancy** - single-tenant by requirements.

**Multi-currency / Foreign exchange** - EUR-default and `currency` columns exist on both tables. Exchange and multi-currency support can be added later when needed

**Campaign approval workflow** - all campaigns publish immediately. Foundation is in place (role column, CampaignPolicy). Missing: pending status + approve action

**Payment webhook signature verification** - mocked payment gateways have no external callers. Real PSP integration would verify HMAC signatures on incoming webhook calls


**Real email notifications** - listener logs instead of sending - one line to swap once an SMTP integration is added

**Async queue workers** - listeners run synchronously - fine for current scope. Queues to use when throughput grows and async processing is needed to keep response times low

**Separate `Transaction` entity** - donation and payment are one record now. Retries or async settlement would need a separate Transaction entity.

---

## Next steps

- Real email notifications
- Queue workers for async listener processing
- SSO for enterprise employee authentication
- Admin panel for campaign moderation
- Separate `Transaction` entity to track payment lifecycle independently
- Webhook support for async payment confirmation (relevant for Bank Transfer)
- **GDPR** - Personal data fields: `users.email`, `users.name`, `donations.donor_name`, `donations.donor_email`.
    - *Deactivation* - soft delete, reversible. Managed by HR/IT.
    - *Right to be forgotten* - anonymizes donor fields, nulls campaign ownership, hard-deletes the user. Totals preserved.
