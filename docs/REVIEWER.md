# Reviewer's Walkthrough

A guided tour, created to show the implementation efficiently.

## 1. Spin it up

```bash
git clone <repo>
cd csr-platform
make setup
```

The API runs at `http://localhost:8080`.

**Seeded test user:** `test@acme.com` / `password`.

## 2. Sanity checks

```bash
curl http://localhost:8080/api/health
curl http://localhost:8080/api/ready
```

Both return 200. `/health` is liveness-only (no dependencies); `/ready` checks DB connectivity and returns 503 if the DB is unreachable. The split is intentional - see README "Observability."

## 3. Authenticate

```bash
TOKEN=$(curl -s -X POST http://localhost:8080/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@acme.com","password":"password"}' | jq -r .token)
echo $TOKEN
```

## 4. Create a campaign

```bash
curl -X POST http://localhost:8080/api/v1/campaigns \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"title":"Save the Ocean","description":"Ocean cleanup","goal_amount":500000}'
```

Note the response: `goal_amount` is `500000` (minor units / cents), `goal_amount_formatted` is `"5000.00 EUR"`, `currency` is `EUR`.

## 5. Make a donation + exercise idempotency

```bash
KEY=$(uuidgen)

# First call → 201 Created
curl -X POST http://localhost:8080/api/v1/donations \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: $KEY" \
  -H "Content-Type: application/json" \
  -d '{"campaign_id":1,"amount":10000}'

# Replay the same key → 200 OK with the original donation, not a duplicate
curl -X POST http://localhost:8080/api/v1/donations \
  -H "Authorization: Bearer $TOKEN" \
  -H "Idempotency-Key: $KEY" \
  -H "Content-Type: application/json" \
  -d '{"campaign_id":1,"amount":10000}'
```

The second call returns the same donation `id` with status `200`.

## 6. Try the SSO flow

```bash
# Use the SSO_SHARED_SECRET value from your .env file
curl -X POST http://localhost:8080/api/v1/auth/sso/exchange \
  -H "X-SSO-Secret: <value-from-.env>" \
  -H "Content-Type: application/json" \
  -d '{"email":"newhire@acme.com","name":"New Hire","roles":["admin"]}'
```

New users are provisioned on first call.
Existing users get name and role refreshed from the latest claims. 
`X-SSO-Secret` stands in for real IdP token verification - see README for the explanations.

## 7. Try security boundaries

**Brute-force login → rate-limited.** Six rapid attempts will trigger 429 on the sixth:
```bash
for i in {1..6}; do
  curl -X POST http://localhost:8080/api/v1/auth/login \
    -H "Content-Type: application/json" \
    -d '{"email":"wrong","password":"wrong"}'
  echo
done
```

**Donation visibility unifies 403→404** to avoid existence enumeration. Create donations as two different users and `GET /v1/donations/{id}` for the other user's donation - you'll see `404`, not `403`.

**SSO without secret → 403:**
```bash
curl -X POST http://localhost:8080/api/v1/auth/sso/exchange \
  -H "Content-Type: application/json" \
  -d '{"email":"doe@example.com","name":"Test"}'
```

## 8. Read the documentation

In recommended order:

1. [`README.md`](../README.md) - start with **"Technical Decisions"** (the central artifact of this submission).
2. [`SECURITY.md`](../SECURITY.md) - security overview, OWASP API Top 10 mapping, etc.
3. [`docs/openapi.yaml`](openapi.yaml) - full machine-readable API description. Import into [Swagger Editor](https://editor.swagger.io) for a rendered view, or into Postman or other tool.

## 9. Run the tests 

```bash
# Pest, all green
make test
# PHPStan level 8, clean
make analyse
```

## 10. Read the code

Suggested entry points, in order of architectural interest:
- `app/Services/DonationService.php` - core donation flow - idempotency, transaction safety, atomic state updates
- `app/Contracts/PaymentGatewayInterface.php` - payment contract: int $amount in minor units
- `app/Http/Controllers/Api/AuthController.php::ssoExchange()` - JIT provisioning, role mapping
- `app/Http/Controllers/Api/DonationController.php::show()` - 403→404 to prevent existence enumeration
- `database/migrations/*_create_donations_table.php` + Donation model - money as unsignedBigInteger, cast to integer
