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
