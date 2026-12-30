# FawryPay Pay-at-Fawry reference

Portable implementation reference for **Pay at Fawry only**: the backend creates a FawryPay charge, the student receives a **payment reference number**, pays that number at any Fawry retail POS, and the merchant backend marks the invoice paid.

This file is meant to be copied into another project workspace and handed to the implementing agent. It covers the Fawry payment slice only. Subscription rules (month window, access grants, invoices) belong to that project.

Sources:

- Live FawryPay behavior proven in this POS/storefront: webhook signature verification, 2-decimal amounts, Get Payment Status V2 confirmation before fulfilment, pending `NEW`/`UNPAID` handling, encrypted merchant secret.
- Official FawryPay docs (2026): [Payment Request Using Reference Number](https://developers.fawrystaging.com/fawrypay/serverSideApis/paymentRequestUsingReferenceNumber), [Server Notification V2](https://developers.fawrystaging.com/fawrypay/checkingPaymentStatus/serverNotificationV2), [Get Payment Status V2](https://developers.fawrystaging.com/fawrypay/checkingPaymentStatus/getPaymentStatusV2), [Cancel Unpaid Order](https://developers.fawrystaging.com/fawrypay/serverSideApis/cancelUnpaidOrder), [Integration POS Emulator](https://developers.fawrystaging.com/fawrypay/integrationPosEmulator).

If this file and a later official Fawry page disagree, follow Fawry, then update this file.

---

## 1. What to build

Use **server-to-server Pay at Fawry**. Do not start from hosted checkout / the Fawry JS plugin unless the product later needs card payments on the website.

End-to-end flow:

1. Student requests this month’s payment.
2. Backend creates a local payment row in `pending` with a unique `merchantRefNum`.
3. Backend calls Fawry `POST /ECommerceWeb/Fawry/payments/charge` with `paymentMethod = PayAtFawry`.
4. Fawry returns `referenceNumber` (the code the student pays with) and usually `orderStatus = NEW`.
5. UI / email / SMS shows the code, amount, and expiry. Subscription stays inactive.
6. Student pays the code at a Fawry POS (staging: POS emulator).
7. Fawry POSTs Server Notification V2 to the merchant callback URL.
8. Backend verifies the signature, confirms `PAID` with Get Payment Status V2, then activates the subscription **once**.
9. If the webhook is late, the pending page and a scheduler poll Get Payment Status V2.

Never activate a subscription because the student “says they paid”, because the charge API returned a reference number, or because a client posted `orderStatus=PAID`.

---

## 2. Credentials and environments

Fawry issues:

| Secret | Use |
|---|---|
| `merchantCode` | Public merchant id. Sent on every Fawry API call. Safe to send to the browser only if a later card/plugin flow needs it. |
| `secureKey` / security key | Shared secret for SHA-256 signatures. **Server only.** Never put it in frontend code, mobile apps, logs, or API responses. |

| Environment | API host |
|---|---|
| Staging | `https://atfawry.fawrystaging.com` |
| Production | `https://www.atfawry.com` |

Store credentials in env → `config/*.php`. Application code reads `config()`, never `env()`. Encrypt the security key at rest if it lives in the database.

Required config keys for the other project:

```
FAWRY_MERCHANT_CODE=
FAWRY_SECURITY_KEY=
FAWRY_STAGING=true
FAWRY_CALLBACK_URL=https://example.com/api/payments/fawry/webhook
```

Register **both** staging and production callback URLs with Fawry during merchant setup. Fawry’s docs say the callback URL is configured on the merchant account and is not taken from each order. `orderWebHookUrl` exists on the charge API as an optional extra; still register the account-level URL.

The callback must be a public HTTPS URL. Exclude it from CSRF. Do not require the student’s session cookie.

---

## 3. Identifiers

Keep these separate:

| Name | Owner | Meaning |
|---|---|---|
| `merchantRefNum` / `merchantRefNumber` | Merchant | Unique id of **this charge attempt** in our system. Used for status lookup and webhook matching. |
| `referenceNumber` / `fawryRefNumber` | Fawry | Code shown to the student and typed at the Fawry POS. Official samples often include a leading slash, e.g. `/850090916`. Store the exact string Fawry returned. |
| `paymentRefrenceNumber` | Fawry | Fawry’s internal payment tracking id. Note the official spelling: **Refrence**, not Reference. Empty on the creation (`NEW`) notification. |

`merchantRefNum` rules:

- Unique for every charge request. Reusing a paid or cancelled ref fails or collides.
- Prefer a string that survives JSON: `SUB-{studentId}-{YYYYMM}-{attempt}` or a ULID.
- Official tables sometimes say “Integer”; official samples send strings. Strings are fine.
- Persist it before calling Fawry so a timeout can be recovered with Get Payment Status V2.

If the student already has an unpaid, unexpired code for the same month, **reuse that row**. Do not mint a second live code for the same invoice.

---

## 4. Charge API — create the payment code

**POST** `{host}/ECommerceWeb/Fawry/payments/charge`  
`Content-Type: application/json`

Official PHP sample uses `paymentMethod = PayAtFawry`. Webhook and status payloads echo `PAYATFAWRY`. Send `PayAtFawry` on the charge request. When reading later payloads, compare case-insensitively.

### Request

```json
{
  "merchantCode": "MERCHANT_CODE",
  "merchantRefNum": "SUB-42-202612-1",
  "customerName": "Student Name",
  "customerMobile": "01000000000",
  "customerEmail": "student@example.com",
  "customerProfileId": "42",
  "amount": "150.00",
  "paymentExpiry": 1767225600000,
  "currencyCode": "EGP",
  "language": "en-gb",
  "chargeItems": [
    {
      "itemId": "monthly-subscription",
      "description": "Monthly subscription 2026-12",
      "price": "150.00",
      "quantity": "1"
    }
  ],
  "signature": "sha256-hex",
  "paymentMethod": "PayAtFawry",
  "description": "Monthly subscription"
}
```

| Field | Required | Notes |
|---|---|---|
| `merchantCode` | yes | From Fawry. |
| `merchantRefNum` | yes | Our unique charge id. |
| `paymentMethod` | yes | `PayAtFawry`. |
| `customerMobile` | yes | Egyptian mobile `01xxxxxxxxx`. Fawry may SMS the code. |
| `customerEmail` | yes | |
| `amount` | yes | Invoice total, **two decimals**, e.g. `150.00`. Must equal the sum of `price * quantity` across `chargeItems`. |
| `description` | yes | |
| `language` | yes | `en-gb` or `ar-eg`. Controls Fawry’s customer notification language. |
| `chargeItems` | yes | At least one item. `itemId`, `description`, `price`, `quantity`. |
| `signature` | yes | See below. |
| `customerProfileId` | no | Student id. If omitted, concatenate `""` in the signature. Always send it. |
| `customerName` | no | |
| `paymentExpiry` | no | Epoch **milliseconds**. After this, the code cannot be paid. Set it (for example 48 hours, or the month’s due date). |
| `currencyCode` | no | `EGP`. |
| `orderWebHookUrl` | no | Optional per-order webhook. Still register the account callback. |

### Charge request signature

Plain SHA-256 hex, **not HMAC**. No separators. Amount must be two decimals.

```
merchantCode + merchantRefNum + customerProfileId + paymentMethod + amount + secureKey
```

PHP:

```php
$amount = number_format((float) $amount, 2, '.', '');
$paymentMethod = 'PayAtFawry';
$customerProfileId = (string) $studentId; // or '' if omitted

$signature = hash(
    'sha256',
    $merchantCode
    . $merchantRefNum
    . $customerProfileId
    . $paymentMethod
    . $amount
    . $secureKey
);
```

The `paymentMethod` string in the hash must be **exactly** the string sent in JSON (`PayAtFawry`).

### Successful response

```json
{
  "type": "ChargeResponse",
  "referenceNumber": "/850090916",
  "merchantRefNumber": "SUB-42-202612-1",
  "orderAmount": 20.00,
  "paymentAmount": 20.00,
  "fawryFees": 1.00,
  "paymentMethod": "PayAtFawry",
  "orderStatus": "NEW",
  "statusCode": 200,
  "statusDescription": "Operation done successfully"
}
```

Treat `statusCode == 200` and a non-empty `referenceNumber` as “code issued”. Persist:

- `fawry_reference_number`
- `order_status` (`NEW`)
- `order_amount`, `fawry_fees`, `payment_expiry`
- raw response (without secrets)

Official sample pages sometimes show `orderStatus: PAID` on this response. For Pay at Fawry the student has not paid yet. Keep the local payment `pending` until webhook or status API says `PAID`.

If the HTTP call times out after Fawry may have created the order, call Get Payment Status V2 with the same `merchantRefNum` before retrying the charge. Retrying with the same `merchantRefNum` can fail because the ref already exists.

### Charge error examples

| Code | Meaning |
|---|---|
| 200 | Success |
| 9901 | Merchant code blank or invalid |
| 9938 | Order not found |
| 9946 | Blank or invalid signature |
| 9954 | Order is not paid |

On 9946, the usual causes are wrong key, wrong `paymentMethod` spelling in the hash, amount not `xx.xx`, or `customerProfileId` included in JSON but omitted from the hash (or the reverse).

---

## 5. What the student sees

While status is `NEW` / pending:

- Show the Fawry reference number in a large LTR block, with a copy button.
- Show amount due. Fawry may add `fawryFees` on top of `orderAmount`. The student pays `paymentAmount` at the POS; we still match **`orderAmount`** to our invoice.
- Show expiry in the student’s timezone.
- Short instructions: pay this number at any Fawry outlet / kiosk; the subscription activates after Fawry confirms payment.
- Poll our backend every few seconds, or offer “I’ve paid — refresh status”. The refresh endpoint must call Fawry, not trust the client.

Do not show the security key, full webhook payloads, or other students’ codes.

---

## 6. Server Notification V2 (webhook)

Fawry POSTs JSON to the registered callback whenever order status changes (`NEW`, `PAID`, `CANCELED`, `EXPIRED`, `REFUNDED`, `FAILED`, `PARTIAL_REFUNDED`, …).

The student may never return to the website. **The webhook is the primary completion path.**

### Example payload

```json
{
  "requestId": "c72827d084ea4b88949d91dd2db4996e",
  "fawryRefNumber": "/850090916",
  "merchantRefNumber": "SUB-42-202612-1",
  "customerMobile": "01004545545",
  "customerMail": "student@example.com",
  "paymentAmount": 152.00,
  "orderAmount": 150.00,
  "fawryFees": 2.00,
  "shippingFees": null,
  "orderStatus": "NEW",
  "paymentMethod": "PAYATFAWRY",
  "paymentRefrenceNumber": "",
  "messageSignature": "sha256-hex",
  "orderExpiryDate": 1533554719314
}
```

JSON numbers drop trailing zeros (`150.00` becomes `150`). Reformat amounts to two decimals **before** hashing.

### Webhook signature

```
fawryRefNumber
+ merchantRefNumber
+ paymentAmount (2 decimals)
+ orderAmount (2 decimals)
+ orderStatus
+ paymentMethod
+ paymentRefrenceNumber (empty string if missing)
+ secureKey
```

PHP (same recipe used in this POS):

```php
function formatAmount(mixed $amount): string
{
    if ($amount === null || $amount === '') {
        return '';
    }

    return number_format((float) $amount, 2, '.', '');
}

$refNumber = (string) ($payload['fawryRefNumber'] ?? $payload['referenceNumber'] ?? '');
$paymentRef = (string) ($payload['paymentRefrenceNumber'] ?? $payload['paymentReferenceNumber'] ?? '');

$signatureString = $refNumber
    . ($payload['merchantRefNumber'] ?? '')
    . formatAmount($payload['paymentAmount'] ?? null)
    . formatAmount($payload['orderAmount'] ?? null)
    . ($payload['orderStatus'] ?? '')
    . ($payload['paymentMethod'] ?? '')
    . $paymentRef
    . $secureKey;

$ok = hash_equals(hash('sha256', $signatureString), (string) ($payload['messageSignature'] ?? $payload['signature'] ?? ''));
```

Use `hash_equals`. Reject and log invalid signatures. Do not update payment state.

### Webhook handler steps

1. Read JSON body (and form fields if a proxy rewrites the request).
2. Extract `merchantRefNumber`. Missing → reject.
3. Load the local payment by `merchantRefNum`. Unknown → reject.
4. Verify `messageSignature`. Invalid → reject.
5. Compare `orderAmount` to the local invoice total with a 0.01 tolerance. Mismatch → reject and do not fulfil. (This POS rejects amount mismatches the same way.)
6. Branch on `orderStatus` (uppercase):
   - `NEW` or `UNPAID`: keep `pending`, store reference + expiry.
   - `PAID`: go to fulfilment (section 8).
   - `CANCELED`, `EXPIRED`, `FAILED`: mark failed/expired; leave subscription inactive.
   - `REFUNDED`, `PARTIAL_REFUNDED`: do not treat as a new payment; follow the other project’s refund policy.
7. Acknowledge Fawry.

### Webhook HTTP response

Official Fawry docs: return **HTTP 200** with an **empty body** so the callback is marked delivered. Any other status causes retries.

This POS currently returns JSON (`{"status":"200","message":"SUCCESS"}`) and uses HTTP 300 for invalid signatures. For a new project, follow Fawry:

- Processed or already-processed valid notification → `200` empty.
- Invalid signature / unknown order → still do not fulfil; return a non-2xx if you want Fawry to retry only for transient errors. Prefer logging and `200` for permanently invalid payloads so Fawry does not hammer the endpoint, **after** you have recorded the rejection.

Make the handler idempotent. Fawry retries. Webhook, status poll, and “refresh” can arrive together.

---

## 7. Get Payment Status V2

Use this to confirm `PAID`, to recover from missed webhooks, and to power the pending-page refresh.

**GET** `{host}/ECommerceWeb/Fawry/payments/status/v2`

Query:

| Param | Value |
|---|---|
| `merchantCode` | Merchant code |
| `merchantRefNumber` | Our `merchantRefNum` |
| `signature` | `sha256(merchantCode + merchantRefNumber + secureKey)` |

```php
$signature = hash('sha256', $merchantCode . $merchantRefNum . $secureKey);

$response = Http::timeout(15)->get($host . '/ECommerceWeb/Fawry/payments/status/v2', [
    'merchantCode' => $merchantCode,
    'merchantRefNumber' => $merchantRefNum,
    'signature' => $signature,
]);
```

The status payload looks like the webhook: `fawryRefNumber`, `merchantRefNumber`, `orderStatus`, `orderAmount`, `paymentAmount`, `paymentMethod`, `messageSignature`, `orderExpiryDate`.

This POS **re-confirms with this API before marking paid**. Keep that rule: a webhook that says `PAID` is not enough until status V2 also says `PAID`. If the status call fails, leave the payment pending and let the scheduler retry. Do not fulfil on a failed status lookup.

Also verify `orderAmount` on the status response against the invoice.

Suggested polling:

- Pending page: every 5–10 seconds while the tab is open, via **our** backend.
- Scheduler: every few minutes for `pending` rows that are not expired.
- Stop polling after `PAID`, `EXPIRED`, `CANCELED`, or local expiry.

---

## 8. Mark paid and complete the subscription

Fulfilment must be atomic and idempotent. Copy the locking pattern from this POS `StorefrontPaymentRecorder`:

1. Open a DB transaction.
2. `SELECT … FOR UPDATE` the payment (or invoice) row.
3. If already `paid`, store any new Fawry meta and return success. Do **not** extend the subscription again.
4. If not paid:
   - set payment `paid`
   - store `fawry_ref_number`, `payment_method`, `order_status=PAID`, `paid_at`
   - activate / extend the student’s subscription for that invoice month
5. Commit.
6. After commit: email/SMS receipt, any async jobs.

If two requests pass the `PAID` check before either writes, the row lock makes only one activate the month.

Amount check uses **our stored invoice total**, never a client-supplied amount.

---

## 9. Status mapping

| Fawry `orderStatus` | Local payment | Subscription |
|---|---|---|
| `NEW`, `UNPAID` | `pending` | inactive |
| `PAID` | `paid` after status V2 confirm | activate once |
| `EXPIRED` | `expired` | inactive; student may request a new code |
| `CANCELED` / `CANCELLED` | `canceled` | inactive |
| `FAILED` | `failed` | inactive |
| `REFUNDED` | `refunded` | other project’s refund policy |

This POS maps `NEW`/`UNPAID` → pending, `PAID` → paid, `CANCELED`/`EXPIRED`/`REFUNDED` → failed.

---

## 10. Cancel an unpaid code

Use this when the student wants a new code, the month price changed, or staff void an unpaid invoice.

**POST** `{host}/ECommerceWeb/api/orders/cancel-unpaid-order`

```json
{
  "merchantAccount": "MERCHANT_CODE",
  "orderRefNo": "/850090916",
  "lang": "en-gb",
  "signature": "sha256-hex"
}
```

`orderRefNo` is **Fawry’s** reference number, not our `merchantRefNum`.

Signature:

```
orderRefNo + merchantAccount + lang + secureKey
```

Success is HTTP 200 with an empty body. If the order is already paid, cancel fails — use refund, not cancel. After a successful cancel, mark the local payment canceled and allow a new `merchantRefNum`.

Refund API is out of scope unless the other project needs it later: [Refund API](https://developers.fawrystaging.com/fawrypay/serverSideApis/refundApi).

---

## 11. Suggested local tables

Adapt names to the other project. Minimum fields:

**payments** (one row per Fawry charge attempt)

- `id`
- `student_id`
- `invoice_id` / `subscription_period` (`2026-12`)
- `merchant_ref_num` unique
- `amount` decimal
- `status` (`pending`, `paid`, `expired`, `canceled`, `failed`, `refunded`)
- `fawry_reference_number` nullable
- `fawry_order_status` nullable
- `fawry_fees` nullable
- `expires_at` nullable
- `paid_at` nullable
- `raw_last_payload` json nullable
- timestamps

Unique: one **open** pending payment per student per period. Historical attempts stay for audit.

Never store `secureKey` on the payment row.

---

## 12. Suggested backend endpoints

Names can change. Behavior should not.

| Endpoint | Auth | Purpose |
|---|---|---|
| `POST /api/subscription/payments` | student | Create or return the current pending Fawry code for this month. |
| `GET /api/subscription/payments/{id}` | student who owns it | Return code, amount, expiry, local status. Optionally refresh from Fawry. |
| `POST /api/subscription/payments/{id}/refresh` | student who owns it | Server calls status V2 and returns the new local status. |
| `POST /api/payments/fawry/webhook` | Fawry signature | Notification V2. No student session. |

Admin “mark paid” for a Fawry invoice should be blocked unless status V2 is `PAID`, or a privileged override with a reason is logged. This POS uses that guard so staff cannot complete an unpaid gateway checkout by accident.

---

## 13. Security checklist

- Security key stays on the server. Encrypt at rest.
- All signatures are SHA-256 of concatenated fields + key. Use `hash_equals`.
- Format every amount as `number_format($n, 2, '.', '')` before signing or verifying. JSON will give you `150` instead of `150.00`.
- Webhook field for the payment tracking id is `paymentRefrenceNumber` (Fawry’s typo). Also accept `paymentReferenceNumber` if present.
- Match webhooks by `merchantRefNumber`, then confirm `orderAmount`.
- Confirm `PAID` with Get Payment Status V2 before activating access.
- Lock the payment row before fulfilment.
- Do not log the security key or full card data (Pay at Fawry has no card data).
- Rate-limit code creation so a student cannot spam Fawry charges.
- HTTPS callback in staging and production.
- Staging and production credentials must never be mixed. A staging key against the live host fails signatures.

---

## 14. Staging test plan

1. Configure staging `merchantCode` + `secureKey`, `FAWRY_STAGING=true`.
2. Register the staging callback URL with Fawry.
3. Create a payment. Assert a `referenceNumber` is stored and the subscription is still inactive.
4. Confirm the charge signature with Fawry’s [Signature Tool](https://developers.fawrystaging.com/fawrypay/signatureTool) if a request returns 9946.
5. Open the [Integration POS Emulator](https://developer.fawrystaging.com/public/pay-order/), choose **FawryPay Reference Number**, enter the code, click Pay. If the leading slash is rejected, try the digits-only form, then fix display if needed while still storing Fawry’s original value.
6. Assert webhook `PAID` arrives, status V2 is `PAID`, subscription becomes active.
7. Replay the same webhook. Subscription must not extend twice.
8. Tamper `orderAmount` or `messageSignature`. Payment stays unpaid.
9. Let a code expire or cancel it. Student can generate a new code; the old code cannot activate the month.
10. Drop the webhook (block the callback) and confirm the scheduler / refresh still activates after POS emulator payment.

Card test numbers on Fawry’s End-to-End Testing page are irrelevant for Pay at Fawry.

---

## 15. What this POS already does (copy patterns, not product code)

This storefront uses **hosted FawryPay checkout** (JS plugin), not the server charge API. The student can still pick Pay at Fawry inside Fawry’s UI, come back with `NEW`/`UNPAID`, and see the reference number. Completion still depends on webhook + status V2.

Useful files in this repo if you need the proven PHP:

| File | Why |
|---|---|
| `app/Services/Storefront/Payment/FawryPaymentGateway.php` | Amount format, webhook vs return signatures, status V2, `PAID` remote confirm, pending `NEW`/`UNPAID` |
| `app/Http/Controllers/Api/Storefront/PaymentWebhookController.php` | Find order by merchant ref, verify, apply result |
| `app/Services/Storefront/Payment/StorefrontPaymentRecorder.php` | Row lock + idempotent mark paid |
| `app/Services/Storefront/Payment/StorefrontOnlinePaymentGuard.php` | Block staff from completing unpaid gateway payments |
| `tests/Unit/Storefront/Payment/FawryPaymentGatewayTest.php` | Signature fixtures, including `paymentRefrenceNumber` |
| `tests/Feature/Storefront/FawryPaymentTest.php` | Webhook marks paid only after fake status V2 returns `PAID` |

Hosted-checkout charge signature (plugin only — **not** used for server Pay at Fawry):

```
merchantCode + merchantRefNum + customerProfileId + returnUrl + sorted(itemId + quantity + price) + secureKey
```

Items sorted by `itemId`. Plugin URLs:

- Staging JS: `https://atfawry.fawrystaging.com/atfawry/plugin/assets/payments/js/fawrypay-payments.js`
- Live JS: `https://www.atfawry.com/atfawry/plugin/assets/payments/js/fawrypay-payments.js`

Hosted return signature is a different concatenation from Notification V2 (includes `fawryFees`, `shippingFees`, `authNumber`, and the correctly spelled `paymentReferenceNumber`). Do not reuse the return verifier for webhooks.

Skip POS-specific pieces: `Transaction` sell lines, COD, Geidea, digital account fulfilment, Qwik/Expo checkout.

---

## 16. Implementation order for the other project

1. Config + encrypted credentials + staging flag.
2. Payment model with unique `merchant_ref_num`.
3. Charge client: signature, POST, persist `referenceNumber`.
4. Student UI: show code, amount, expiry, pending state.
5. Webhook: verify, amount check, status branch, empty 200.
6. Status V2 client + `PAID` confirmation before activation.
7. Idempotent subscription activation under a row lock.
8. Refresh endpoint + scheduler for missed webhooks.
9. Expiry / cancel unpaid / new code.
10. Tests: valid signature, bad signature, amount mismatch, replay, timeout-then-status recovery.
11. Staging POS emulator run, then production credentials and live callback URL.

---

## 17. Official links

- Developer guide: https://developers.fawrystaging.com/fawrypay/gettingStarted
- Create Pay-at-Fawry reference: https://developers.fawrystaging.com/fawrypay/serverSideApis/paymentRequestUsingReferenceNumber
- Notification V2: https://developers.fawrystaging.com/fawrypay/checkingPaymentStatus/serverNotificationV2
- Status V2: https://developers.fawrystaging.com/fawrypay/checkingPaymentStatus/getPaymentStatusV2
- Cancel unpaid: https://developers.fawrystaging.com/fawrypay/serverSideApis/cancelUnpaidOrder
- POS emulator: https://developers.fawrystaging.com/fawrypay/integrationPosEmulator
- Staging emulator tool: https://developer.fawrystaging.com/public/pay-order/
- Error codes: https://developers.fawrystaging.com/fawrypay/errorCodes
- Merchant dashboard: https://fawrypay.online/merchant/login
