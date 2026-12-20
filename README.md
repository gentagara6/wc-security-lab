# Barnatore Security Lab — Project 2 (Burp Suite)

A locally hosted **WooCommerce pharmacy shop** built with AI assistance and seeded with **12 intentional vulnerabilities**, then tested, classified, fixed, and retested with **Burp Suite**.

University course: **Internet Security** — University of Prishtina "Hasan Prishtina", FIEK.
Project 2 — *Web Application Security Testing with Burp Suite*, **Option A** (application built/extended with an AI agent, vulnerabilities added on purpose as evidence).

> ⚠️ **Local, authorized educational testing only.** The `barnatore-lab-vuln` plugin is deliberately insecure. Never deploy it to a public or production site, and never test any system without written authorization.

## Objectives
- Build a functional web application (online pharmacy on WooCommerce).
- Test it with Burp Suite and read/modify raw HTTP requests and responses.
- Identify, classify (OWASP Top 10 + WSTG), and document vulnerabilities with evidence.
- Implement security fixes and verify them by retesting the same request.

## Business flow
The shop implements a standard e-commerce flow (WooCommerce, EUR, guest checkout + account registration enabled):
- User **registration / login** (WordPress accounts; the lab plugin also issues its own session cookies).
- **Browsing** pharmacy products (Paracetamol, Vitamin C, Ibuprofen).
- **Cart** management and **placing / viewing orders** (seeded orders: 13 → customerA, 14 → customerB).
- **Prescriptions** per customer (sensitive health data, stored by the plugin).
- **Administrator** functions (order status, user management) via WordPress/WooCommerce.

Normally the server computes prices itself and each customer sees only their own data — the injected flaws break these assumptions.

## Architecture
```mermaid
flowchart LR
  B[Browser] -->|HTTP through proxy :8081| BS[Burp Suite]
  BS -->|forward :8080| WP[WordPress 7.2 + WooCommerce 11.4]
  WP --> PL[barnatore-lab-vuln plugin<br/>REST: /lab/v1/*]
  WP --> DB[(MySQL 8 / MariaDB)]
  PL --> DB
```
| Component | Role |
|-----------|------|
| WordPress 7.2 | CMS / application core |
| WooCommerce 11.4 | Shop: products, cart, orders |
| PHP 8.2 (XAMPP) | Runtime; PHP built-in server on port 8080 (`router.php` for permalinks) |
| MySQL 8 / MariaDB | Database `wc_lab` |
| `barnatore-lab-vuln` | Custom plugin exposing the vulnerable REST endpoints (`/wp-json/lab/v1/...`) |
| Burp Suite (Community) | Proxy-based testing (listener on 8081) |

## Vulnerabilities (12 planned tests)
Names/IDs from [`VULN_LIST.md`](VULN_LIST.md); per-test evidence in [`report/tests/`](report/tests/). Testing status reflects what is actually documented in the repository.

| ID | Vulnerability | Category / OWASP · WSTG | Status |
|----|---------------|--------------------------|--------|
| T1 | IDOR — orders | Authorization · A01 · ATHZ-04 | ✅ Confirmed (documented) |
| T2 | Broken access control — order status | Authorization · A01 · ATHZ-02 | ⏳ Pending |
| T3 | IDOR — prescriptions (health data) | Authorization · A01 · ATHZ-04 | ⏳ Pending *(designated lead finding)* |
| T4 | Mass assignment + privilege escalation | API · A08/A01 · BUSL-06 | ⏳ Pending |
| T5 | Business logic — client-supplied price | Business logic · A04 · BUSL-01 | ⏳ Pending |
| T6 | Business logic — negative quantity | Business logic · A04 · BUSL-02 | ⏳ Pending |
| T7 | Business logic — coupon reuse | Business logic · A04 · BUSL-07 | ⏳ Pending |
| T8 | SQL Injection | Input validation · A03 · INPV-05 | ✅ Confirmed · fixed · retested |
| T9 | Stored XSS | Input validation · A03 · INPV-02 | ✅ Confirmed · fixed · retested |
| T10 | Reflected XSS | Input validation · A03 · INPV-01 | ✅ Confirmed · fixed · retested |
| T11 | Info disclosure / misconfiguration | Config · A05 · CONF-05 | ⏳ Pending |
| T12 | Forgeable identity cookie | Session · A07/A01 · SESS-02 | ⏳ Pending |

**Extra finding (outside the planned list):** a **negative** file-upload test against core WordPress — three bypass attempts (direct `.php`, Content-Type spoof, rename to `.jpg`) were all rejected → **not vulnerable**. Documented in [`report/tests/anetari3.md`](report/tests/anetari3.md).

## Burp Suite methodology
Workflow per test: **Scope → Baseline → Hypothesis → Request modification → Response analysis → Evidence → Fix → Retest.** Each confirmed test records ≥5 steps with screenshots and the before/after Repeater comparison.

| Module | Purpose in this project |
|--------|-------------------------|
| Proxy / HTTP history | Capture live traffic; feed other modules |
| Repeater | Modify and resend a single request (baseline → payload; retest before/after) |
| Comparer | Diff two responses (e.g. own vs other user's data; raw vs encoded output) |
| Decoder | Encode/decode payloads and cookies (URL, Base64) |
| Intruder | Iterate a small value set (ID ranges, SQL column count); lists ≤30 |
| Target / Site map | Scope and evidence history |

Typical chains (output → input): Authorization `Proxy → Repeater → Comparer`; Input validation `Proxy → Repeater → Decoder → Intruder → Comparer`.

## Project structure
```
barnatore-lab-vuln/            Deliberately vulnerable plugin (each flaw tagged VULN #N)
report/
  REPORT.md                    Technical report template + shared sections
  BURP_WALKTHROUGH.md          Model Burp walkthrough (T1–T3)
  tests/anetari1..4.md         Per-member results (steps, raw HTTP, fix, retest)
  tests/images/                Screenshot evidence
VULN_LIST.md                   The 12 vulnerabilities (OWASP/WSTG, endpoint, Burp chain, fix)
SETUP_NOTES.md                 URLs, accounts, server control
PROMPTS.md                     AI-build prompts/decisions (Option A evidence)
setup.ps1                      One-shot lab provisioning script
README.md                      This file
```

## Installation & setup
**Prerequisites:** Windows + XAMPP (PHP 8.2) and a MySQL/MariaDB client; the script downloads WordPress, WP-CLI and WooCommerce automatically.

1. Edit the **CONFIG** block at the top of [`setup.ps1`](setup.ps1) for your machine (MySQL client path and root credentials — keep these local, do not commit).
2. Run from PowerShell in the repo root:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\setup.ps1
   ```
   The script creates the `wc_lab` database, installs WordPress + WooCommerce, seeds products/accounts/orders, deploys the plugin, and prints the credentials at the end.
3. Open **http://localhost:8080** (admin at `/wp-admin`).

If the PHP server is stopped, restart it as documented in [`SETUP_NOTES.md`](SETUP_NOTES.md) (bind to `127.0.0.1:8080`).

**Burp Suite:** move the proxy listener to **8081** (the lab uses 8080), add `http://localhost:8080` to scope, and use Burp's embedded browser. Full notes in [`SETUP_NOTES.md`](SETUP_NOTES.md).

> Accounts (admin, customerA, customerB) and their passwords are listed in [`SETUP_NOTES.md`](SETUP_NOTES.md); they are intentionally omitted here.

## Testing progress & results
- **Confirmed & documented:** all 12 tests (T1–T12), each with steps, raw HTTP evidence, OWASP/WSTG classification and CVSS severity. Results per member in [`report/tests/`](report/tests/), evidence in [`report/evidence/`](report/evidence/).
- **Fixes implemented & retested:** T8–T10 (code-level, in the plugin). For the remaining findings, the recommended server-side fixes are documented.
- **Negative test:** core WordPress file upload — not vulnerable (see extra finding above).
- **Lead finding:** the group designates **T3 — IDOR on prescriptions** (`CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → **6.5 Medium**, per [`report/REPORT.md`](report/REPORT.md)). The highest-severity finding overall is **T12 — forgeable identity cookie** (**9.8 Critical**).
- **Severity spread (12):** 1 Critical, 4 High, 7 Medium.

## Team responsibilities

| Member | Tests | Focus |
|--------|-------|-------|
| Genta Gara | T1, T2, T3 | Authorization (A01) — includes the two-account authorization test |
| Ermira Zeka | T5, T6, T7 | Business logic (A04) |
| Finesë Maxhuni | T8, T9, T10 | Input validation (A03) |
| Ernesa Mavraj | T4, T11, T12 | API (A08) · Configuration (A05) · Session (A07) |

The barnatoretosi.com secure-site case study was handled separately by Genta Gara.

## Security fixes & retesting
Fixes are minimal and use standard WordPress mechanisms; each is verified by resending the **same** Repeater request before and after.
- **Implemented & retested (T8–T10):** parameterized queries via `$wpdb->prepare()` (SQLi); `sanitize_text_field()` on input and `esc_html()` on output (stored XSS); `esc_html()` on reflected output. See [`report/tests/anetari3.md`](report/tests/anetari3.md).
- **Recommended (T1–T7, T11, T12), pending implementation:** server-side ownership checks and `current_user_can()`; server-side price recalculation and quantity/coupon validation; allow-listed profile fields; removal of the debug endpoint plus security headers; signed/HMAC identity instead of plain Base64. Details in [`VULN_LIST.md`](VULN_LIST.md).

## Documentation & references
- Project docs: [`PROMPTS.md`](PROMPTS.md) · [`VULN_LIST.md`](VULN_LIST.md) · [`SETUP_NOTES.md`](SETUP_NOTES.md) · [`report/REPORT.md`](report/REPORT.md) · [`report/BURP_WALKTHROUGH.md`](report/BURP_WALKTHROUGH.md)
- External: OWASP Top 10 · OWASP WSTG v4.2 · PortSwigger Burp Suite documentation · FIRST CVSS v3.1.
