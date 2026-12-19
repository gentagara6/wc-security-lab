# Anëtari 3 — Input validation (A03) · T8, T9, T10

> OWASP: numërimi `A03:2021 Injection (= A05:2025)` — i njëjtë në gjithë këtë skedar.

---

## T8 — SQL Injection ⭐ kandidate për gjetje kryesore (ashpërsia më e lartë e grupit)
- **OWASP / WSTG:** A03:2021 Injection (= A05:2025) / WSTG-INPV-05
- **Hipoteza:** Input-i `sku` futet në SQL pa `prepare()`; një input që mbyll thonjëzën e vetme e ndryshon logjikën e pyetjes.
- **Endpoint:** `GET /?rest_route=/lab/v1/product-lookup&sku=...` (kodi: `labvuln_product_lookup()`, konkatenim i drejtpërdrejtë; përgjigja kthen edhe vetë `query`-n)
- **Autentikim:** **nuk kërkohet** — endpoint-i punon pa cookie/login (konfirmuar: kërkesë pa `Cookie`, `Sec-Fetch-Site: none`).
- **Ndryshimi (para → pas):** baseline `sku=MED-PARA-500` → injektim `sku=' OR '1'='1` (URL-encoded: `%27%20OR%20%271%27%3D%271`).
- **Rezultati i pritur (i sigurt):** asnjë rresht / gabim i trajtuar / thonjëza e escape-uar.
- **Hapat në Burp (≥5):**
  1. **Proxy → HTTP history:** kap `product-lookup?sku=MED-PARA-500` → Send to Repeater. ![T8_01_repeater_baseline.png](images/T8_01_repeater_baseline.png)
  2. **Repeater (baseline):** `Send` → `query` = `SELECT id, sku, name FROM wp_lab_meds WHERE sku = 'MED-PARA-500'`, `rows` = **1 rresht** (Paracetamol). ![T8_01_repeater_baseline.png](images/T8_01_repeater_baseline.png)
  3. **Repeater (injektim boolean):** `sku=' OR '1'='1` → `query` = `... WHERE sku = '' OR '1'='1'`, `rows` = **3 rreshta** (të gjitha). Thekso `sku=` e modifikuar. ![T8_02_repeater_or11.png](images/T8_02_repeater_or11.png)
  4. **Decoder:** `' OR '1'='1` → *Encode as URL* → `%27%20OR%20%271%27%3D%271` (output → input i Repeater/Intruder). *(veprim ndihmës — pa screenshot të veçantë)*
  5. **Intruder (Sniper, numërim kolonash):** `sku=MED-PARA-500' ORDER BY §N§#`, listë `1..5`. Length: `1→649, 2→649, 3→649, 4→591, 5→591` → bie te 4 ⇒ **3 kolona** (përputhet me `SELECT id,sku,name`). ![T8_03_intruder_orderby.png](images/T8_03_intruder_orderby.png)
  6. **Comparer (Words):** baseline (1 rresht) vs i injektuar (3 rreshta) → ndryshimi i theksuar. ![T8_04_comparer.png](images/T8_04_comparer.png)
