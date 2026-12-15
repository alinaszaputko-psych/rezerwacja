# Alina Szaputko — Agent Discovery (Poppy)

A minimal WordPress plugin that serves the practice's Poppy 1.0 discovery document at:

`https://psychologwroclaw.org/.well-known/poppy.json`

It does not add booking logic, store client data, add analytics, alter robots.txt, or change existing SEO metadata. It references the existing booking backend's read-only MCP, transactional MCP, and OpenAPI description.

## Safety model

- The read-only MCP remains separate from the transactional MCP.
- Booking is exposed as an available API, not performed automatically.
- The transactional API requires a user-selected slot, a client-confirmed consent email, Stripe-hosted payment, and a final status check (`paid=true` and `confirmed=true`).
- In-person appointments and four-session packages are not offered through the transactional API.
- Agents must not collect symptoms, diagnoses, clinical history, or other health information.
- No OAuth issuer is advertised because the booking service does not use account sign-in. Client approval is handled by the existing email-consent and Stripe flow.
- Poppy Session identity is not used to identify a client or authorise a booking; the existing explicit consent and booking references remain authoritative.

## Verification

1. Open `/.well-known/poppy.json` and confirm HTTP 200.
2. Parse the response as JSON.
3. Confirm `protocol_version` is `1.0`.
4. Confirm `organization.domain` is exactly `psychologwroclaw.org`.
5. Check the three HTTPS API URLs resolve to the intended production resources.
