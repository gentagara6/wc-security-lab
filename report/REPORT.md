# Raport Teknik — Web Application Security Testing me Burp Suite

**Projekti 2 · Siguria në Internet · UP "Hasan Prishtina", FIEK**
**Grupi:** [emrat] · **Data:** [data] · **Opsioni:** A (aplikacion i ndërtuar me AI agent, me dobësi të qëllimshme)

> Udhëzim: seksionet e përbashkëta (1–5, 8–12) i plotëson koordinatori. Rezultatet e testeve (seksioni 6–7) vijnë nga skedarët `report/tests/anetariN.md` të secilit anëtar. Maskoni të dhënat personale dhe token-at në çdo screenshot dhe në shtojcë.

---

## 1. Përmbledhja (Summary)
Në këtë projekt testuam një dyqan **WooCommerce** me temë barnatoreje, të ndërtuar/zgjeruar me AI agent (Claude Code), ku **12 dobësi** u shtuan qëllimisht nga 6 kategori. Me Burp Suite konfirmuam/refuzuam secilën, i klasifikuam me OWASP Top 10 dhe WSTG, propozuam rregullimet dhe i ritestuam. Gjetja kryesore është **[plotëso: p.sh. IDOR te recetat — ekspozim i të dhënave shëndetësore]**.
*(2–4 fjali, plotësoni në fund.)*

## 2. Fushëveprimi & autorizimi
- Objektivi: `http://localhost:8080` (instalim lokal, vetëm i grupit).
- Opsioni A: aplikacioni u ndërtua me AI agent; dobësitë janë të dokumentuara në `VULN_LIST.md`, kodi dhe prompt-et në repo (`PROMPTS.md`).
- Pa rrezik ligjor: objektiv i vetë-strehuar, llogari tona.

## 3. Mjedisi & versionet
| Komponenti | Versioni |
|-----------|----------|
| WordPress | 7.2 |
| WooCommerce | 11.4 |
| PHP | 8.2 |
| DB | MySQL 8 / MariaDB 10.4 |
| Burp Suite | [versioni juaj] |
| Plugin i cenueshëm | barnatore-lab-vuln 1.0.0 |

Llogaritë: admin (ID 1), customerA (ID 2), customerB (ID 3). Porositë: 13→A, 14→B.

## 4. Rrjedha e biznesit & si sillet normalisht
Rrjedha kryesore: **klienti shikon produkte → shton në shportë → bën porosi → shikon porositë/profilin e vet**. Normalisht, serveri llogarit çmimin vetë dhe një klient sheh vetëm të dhënat e veta.

Kërkesat kryesore të kapura në Proxy:
| Kërkesa | Metoda | URL | Identiteti bartet nga | Parametra kyç |
|---------|--------|-----|------------------------|---------------|
| Login (lab) | POST | /?rest_route=/lab/v1/login | — | username, password |
| Shiko porosinë | GET | /?rest_route=/lab/v1/order/{id} | cookie `lab_uid` | id |
| Shto në shportë | POST | /?rest_route=/lab/v1/cart-add | — | product_id, price, quantity |
| Përditëso profilin | POST | /?rest_route=/lab/v1/profile | cookie `lab_uid` | user_id, role, email |
*(shtoni rreshta sipas testeve tuaja)*

## 5. Tabela e moduleve Burp
| Module | Purpose | Input from | Output to |
|--------|---------|------------|-----------|
| Proxy | Kap trafikun live | Shfletuesi | Repeater, Comparer, Intruder |
| Repeater | Modifikon & ridërgon një kërkesë | Proxy | Comparer |
| Comparer | Krahason dy përgjigje (A vs B) | Repeater | Gjetja |
| Decoder | Dekodon cookie Base64/JWT | Proxy | Repeater |
| Intruder | Provon varg vlerash (ID, kolona SQL) | Proxy | Comparer |
| Autorize (ext.) | Ridërgon si përdorues me pak të drejta | Sesioni | Repeater |
| Logger / Site map | Histori & hartë me kohë (dëshmi) | Proxy | Repeater |

## 6. Tabela përmbledhëse e testeve
| ID | Kategoria / OWASP / WSTG | Hipoteza (shkurt) | Përfundimi | Anëtari |
|----|--------------------------|-------------------|-----------|---------|
| T1 | Authorization / A01 / ATHZ-04 | A hap A porosinë e B | [fill] | 1 |
| T2 | Broken access / A01 / ATHZ-02 | Klient ndryshon status porosie | [fill] | 1 |
| T3 | IDOR / A01 / ATHZ-04 | A lexon recetën e B | [fill] | 1 |
| T4 | Mass assignment / A08 / BUSL-06 | Klient bëhet admin | [fill] | 4 |
| T5 | Business logic / A04 / BUSL-01 | Serveri beson çmimin e klientit | [fill] | 2 |
| T6 | Business logic / A04 / BUSL-02 | Pranohet sasi negative | [fill] | 2 |
| T7 | Business logic / A04 / BUSL-07 | Kuponi ripërdoret | [fill] | 2 |
| T8 | SQLi / A03 / INPV-05 | Input pa filtrim në SQL | [fill] | 3 |
| T9 | Stored XSS / A03 / INPV-02 | Input i ruajtur pa enkodim | [fill] | 3 |
| T10 | Reflected XSS / A03 / INPV-01 | Input i reflektuar pa enkodim | [fill] | 3 |
| T11 | Misconfig / A05 / CONF-05 | Rrjedhje konfigurimi | [fill] | 4 |
| T12 | Session / A07 / SESS-02 | Cookie identiteti i falsifikueshëm | [fill] | 4 |

## 7. Rezultatet e detajuara
Shih skedarët:
- `report/tests/anetari1.md` — T1, T2, T3
- `report/tests/anetari2.md` — T5, T6, T7
- `report/tests/anetari3.md` — T8, T9, T10
- `report/tests/anetari4.md` — T4, T11, T12

## 8. Gjetja kryesore (me CVSS të plotë)
**[Rekomandim: T3 — IDOR te recetat]**
- Vektori: `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → **Medium (6.5)** (baza CVSS; natyra e të dhënave — shëndetësore — e ngre ndikimin real)
- Skenari (2 fjali): *Çdo klient i regjistruar mund të lexojë recetën e një klienti tjetër duke ndryshuar një ID në një kërkesë. Kjo ekspozon të dhëna shëndetësore (barnat e përshkruara) të të gjithë klientëve.*

## 9. Rreziku & rekomandimet
Përmbledhje e rrezikut sipas ashpërsisë + rekomandimet kryesore (shih fix-et te seksioni 10 dhe `VULN_LIST.md`).

## 10. Fix & retest
Për secilën gjetje: rregullimi (nga `VULN_LIST.md`) + e njëjta kërkesë në Repeater **para/pas** (dy screenshot-e). Pas rregullimit pritet 403 / input i enkoduar / çmim i vërtetë.

## 11. Kufizimet
Testim manual lokal; nuk u prekën sisteme të palëve të treta; dobësitë janë të qëllimshme (Opsioni A); dobësi të tjera të mundshme te WordPress/WooCommerce bazë nuk u shqyrtuan në thellësi.

## 12. Burimet
OWASP Top 10 (edicioni [2021/2025]), OWASP WSTG, FIRST CVSS Calculator, dokumentimi i PortSwigger, dokumentimi i WooCommerce.

## 13. Shtojca — HTTP i papërpunuar (i maskuar)
Request/response për çdo test (nga skedarët per-anëtar), me token/të dhëna personale të maskuara.

---

## Shtojca B — Studim rasti: barnatoretosi.com (faqe e sigurt, me leje) · *Genta*
Faqe reale (Shopify) e testuar me leje me shkrim. Teste të buta (header-at, endpoint-et publike, shënuesi i padëmshëm), rezultate kryesisht "e sigurt" me mekanizmin që i ndaloi, plus analiza "ku mbaron përgjegjësia e tregtarit dhe fillon e platformës". *(Genta e plotëson veçmas.)*
