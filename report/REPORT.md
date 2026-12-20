# Raport Teknik - Testimi i sigurisë së një aplikacioni ueb me Burp Suite

**Projekti 2 · Siguria në Internet · UP "Hasan Prishtina", FIEK**
**Grupi:** Ermira Zeka, Ernesa Mavraj, Finesë Maxhuni, Genta Gara · **Data:** Dhjetor 2026 · **Opsioni:** A (aplikacion i ndërtuar me AI agent, me dobësi të qëllimshme)

> Ky skedar është versioni koncize i raportit në repo. Raporti i plotë me prozë dhe screenshot-e ndodhet në dokumentin e grupit. Rezultatet e detajuara për test janë te `report/tests/anetariN.md` dhe evidenca HTTP te `report/evidence/`. Të dhënat personale dhe token-at janë të maskuara në screenshot-e dhe në shtojcë.

---

## 1. Përmbledhja (Summary)

Në këtë projekt testuam një dyqan **WooCommerce** me temë barnatoreje, të ndërtuar/zgjeruar me AI agent (Claude Code), ku **12 dobësi** u shtuan qëllimisht nga 6 kategori. Me Burp Suite konfirmuam secilën, i klasifikuam me OWASP Top 10 dhe WSTG, i vlerësuam me CVSS v3.1, propozuam rregullimet dhe i ritestuam. Gjetja me fokus demonstrimi është **IDOR te recetat (ekspozim i të dhënave shëndetësore)**, ndërsa gjetja më kritike është **cookie-ja e identitetit e falsifikueshme (CVSS 9.8)**, që lejon imitimin e adminit pa kredenciale. Si pikë krahasimi u shqyrtua edhe një faqe reale e sigurt (Shopify) vetëm me vëzhgim pasiv.

## 2. Fushëveprimi & autorizimi

- Objektivi: `http://localhost:8080` (instalim lokal, vetëm i grupit).
- Opsioni A: aplikacioni u ndërtua me AI agent; dobësitë janë të dokumentuara në `VULN_LIST.md`, kodi dhe prompt-et në repo (`PROMPTS.md`).
- Pa rrezik ligjor: objektiv i vetë-strehuar, llogari tona, të dhëna fiktive.
- Faqja reale (barnatoretosi.com) u përdor vetëm si studim rasti me leje me shkrim, me vëzhgim pasiv (pa sulm).

## 3. Mjedisi & versionet

| Komponenti          | Versioni                 |
| ------------------- | ------------------------ |
| WordPress           | 7.2                      |
| WooCommerce         | 11.4                     |
| PHP                 | 8.2.12                   |
| DB                  | MySQL 8 (127.0.0.1:3306) |
| Burp Suite          | Community Edition 2026.12.4 |
| Plugin i cenueshëm | barnatore-lab-vuln 1.0.0 |

Llogaritë: admin (ID 1), customerA (ID 2), customerB (ID 3). Porositë: 13→A, 14→B.

## 4. Rrjedha e biznesit & si sillet normalisht

Rrjedha kryesore: **klienti shikon produkte → shton në shportë → bën porosi → shikon porositë/profilin e vet**. Normalisht, serveri llogarit çmimin vetë dhe një klient sheh vetëm të dhënat e veta.

Kërkesat kryesore të kapura në Proxy:

| Kërkesa                   | Metoda | URL                                | Identiteti bartet nga | Parametra kyç              |
| ------------------------- | ------ | ---------------------------------- | --------------------- | --------------------------- |
| Login (lab)               | POST   | /?rest_route=/lab/v1/login         | -                    | username, password          |
| Shiko porosinë           | GET    | /?rest_route=/lab/v1/order/{id}    | cookie `lab_uid`    | id                          |
| Ndrysho statusin e porosisë | POST | /?rest_route=/lab/v1/order-status  | cookie `lab_uid`    | id, status                  |
| Shiko recetën            | GET    | /?rest_route=/lab/v1/prescription/{id} | cookie `lab_uid` | id                          |
| Shto në shportë         | POST   | /?rest_route=/lab/v1/cart-add      | -                    | product_id, price, quantity |
| Përditëso profilin      | POST   | /?rest_route=/lab/v1/profile       | cookie `lab_uid`    | user_id, role, email        |
| Identiteti aktual         | GET    | /?rest_route=/lab/v1/me            | cookie `lab_uid`, `lab_role` | -                   |

## 5. Tabela e moduleve Burp

| Module            | Purpose                                   | Input from | Output to                    |
| ----------------- | ----------------------------------------- | ---------- | ---------------------------- |
| Proxy             | Kap trafikun live                         | Shfletuesi | Repeater, Comparer, Intruder |
| Repeater          | Modifikon & ridërgon një kërkesë      | Proxy      | Comparer                     |
| Comparer          | Krahason dy përgjigje (A vs B)           | Repeater   | Gjetja                       |
| Decoder           | Dekodon cookie Base64/JWT                 | Proxy      | Repeater                     |
| Intruder          | Provon varg vlerash (ID, kolona SQL)      | Proxy      | Comparer                     |
| Logger / Site map | Histori & hartë me kohë (dëshmi)       | Proxy      | Repeater                     |

## 6. Tabela përmbledhëse e testeve

| ID  | Kategoria / OWASP / WSTG        | Hipoteza (shkurt)                   | Përfundimi | Anëtari |
| --- | ------------------------------- | ----------------------------------- | ----------- | -------- |
| T1  | Authorization / A01 / ATHZ-04   | A hap A porosinë e B               | Vulnerable  | 1 (Genta) |
| T2  | Broken access / A01 / ATHZ-02   | Klient ndryshon status porosie      | Vulnerable  | 1 (Genta) |
| T3  | IDOR / A01 / ATHZ-04            | A lexon recetën e B                | Vulnerable  | 1 (Genta) |
| T4  | Mass assignment / A08 / BUSL-06 | Klient bëhet admin                 | Vulnerable  | 4 (Ernesa) |
| T5  | Business logic / A04 / BUSL-01  | Serveri beson çmimin e klientit    | Vulnerable  | 2 (Ermira) |
| T6  | Business logic / A04 / BUSL-02  | Pranohet sasi negative              | Vulnerable  | 2 (Ermira) |
| T7  | Business logic / A04 / BUSL-07  | Kuponi ripërdoret                  | Vulnerable  | 2 (Ermira) |
| T8  | SQLi / A03 / INPV-05            | Input pa filtrim në SQL            | Vulnerable  | 3 (Finesa) |
| T9  | Stored XSS / A03 / INPV-02      | Input i ruajtur pa enkodim          | Vulnerable  | 3 (Finesa) |
| T10 | Reflected XSS / A03 / INPV-01   | Input i reflektuar pa enkodim       | Vulnerable  | 3 (Finesa) |
| T11 | Misconfig / A05 / CONF-05       | Rrjedhje konfigurimi                | Vulnerable  | 4 (Ernesa) |
| T12 | Session / A07 / SESS-02         | Cookie identiteti i falsifikueshëm | Vulnerable  | 4 (Ernesa) |

> Gjetje shtesë (test negativ): ngarkim skedari me tip të gabuar në WordPress bazë → **Not vulnerable** (mbrojtja e WP e ndaloi).

## 7. Rezultatet e detajuara

Shih skedarët:

- `report/tests/anetari1.md` - T1, T2, T3
- `report/tests/anetari2.md` - T5, T6, T7
- `report/tests/anetari3.md` - T8, T9, T10
- `report/tests/anetari4.md` - T4, T11, T12

## 8. Gjetja kryesore (me CVSS të plotë)

**T3 - IDOR te recetat (të dhëna shëndetësore)**

- Vektori: `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → **Medium (6.5)** (baza CVSS; natyra shëndetësore e të dhënave e ngre ndikimin real).
- Skenari (2 fjali): *Çdo klient i regjistruar mund të lexojë recetën e një klienti tjetër duke ndryshuar një ID në një kërkesë. Kjo ekspozon të dhëna shëndetësore (barnat e përshkruara) të të gjithë klientëve.*

Gjetja më e rëndë sipas CVSS është **T12 - cookie identiteti i falsifikueshëm** (`CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:H/A:H` → **9.8 Critical**): identiteti bartet në Base64 të thjeshtë e të panënshkruar, çka lejon imitimin e adminit pa kredenciale.

## 9. Rreziku & rekomandimet

Shpërndarja sipas ashpërsisë (12 dobësi): **1 Critical, 4 High, 7 Medium**.

Rekomandimet kryesore:
- Kontroll autorizimi në server (verifiko se burimi i përket përdoruesit të sesionit) - zgjidhja për IDOR dhe broken access (T1-T4).
- Validim dhe enkodim i inputit në server - për SQL Injection dhe XSS (T8-T10).
- Validim i vlerave të biznesit në server (çmim, sasi, përdorim kuponi) - për T5-T7.
- Sesione të nënshkruara (cookie të WP ose token HMAC), jo Base64 i thjeshtë - për T12.
- Mos-ekspozim i konfigurimit të brendshëm në prodhim - për T11.
- Header mbrojtës (HSTS, CSP, X-Frame-Options, X-Content-Type-Options) dhe HTTPS i detyruar.

## 10. Fix & retest

Për secilën gjetje: rregullimi (nga `VULN_LIST.md`) + e njëjta kërkesë në Repeater **para/pas**. Pas rregullimit pritet 403 / input i enkoduar / çmim i vërtetë. Shembull për IDOR (kontroll autorizimi në server):

```php
$me    = labvuln_current();
$order = wc_get_order( (int) $id );
if ( (int) $order->get_customer_id() !== (int) $me['uid'] ) {
    return new WP_Error( 'forbidden', 'Qasje e ndaluar', array( 'status' => 403 ) );
}
```

Validimi/enkodimi i inputit (T8-T10) u zbatua dhe u ritestua në kodin e plugin-it (`$wpdb->prepare`, `sanitize_text_field`, `esc_html`).

## 11. Kufizimet

Testim manual lokal; nuk u prekën sisteme të palëve të treta; dobësitë janë të qëllimshme (Opsioni A); u përdor Burp Suite Community (pa skanerin automatik të versionit Professional); dobësi të tjera të mundshme te WordPress/WooCommerce bazë nuk u shqyrtuan në thellësi.

## 12. Burimet

OWASP Top 10 (2021), OWASP WSTG v4.2, FIRST CVSS v3.1 Calculator, dokumentimi i PortSwigger (Burp Suite), dokumentimi i WooCommerce.

## 13. Shtojca - HTTP i papërpunuar (i maskuar)

Request/response për çdo test, me token dhe të dhëna personale të maskuara. Evidenca e ruajtur:

- `report/evidence/anetari1_http_history.xml` - T1, T2, T3
- `report/evidence/anetari3_http_history.xml` - T8, T9, T10
- `report/evidence/anetari4_t4_privesc.xml` - T4
- `report/evidence/anetari4_t11_debug.xml` - T11
- `report/evidence/anetari4_t12_cookie.xml` - T12

---

## Shtojca B - Studim rasti: barnatoretosi.com (faqe e sigurt, me leje)

Faqe reale (Shopify, pas Cloudflare) e shqyrtuar me leje me shkrim, vetëm me **vëzhgim pasiv** të header-ave publikë (pa sulm, pa qasje në të dhëna). U vërejtën kontrolle të forta: HTTPS i detyruar me HSTS, Content-Security-Policy, X-Frame-Options: DENY, X-Content-Type-Options: nosniff, dhe cookie me HttpOnly/Secure/SameSite. Si platformë e menaxhuar (SaaS), kontrollet e sigurisë janë zbatuar në nivel platforme, prandaj teknikat e laboratorit (IDOR, SQLi, XSS) nuk zbatohen. Ky krahasim tregon se dobësitë e laboratorit burojnë nga mungesa e kontrolleve në anën e serverit, jo nga teknologjia.
