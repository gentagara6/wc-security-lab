# Anëtari 3 — Input validation (A03) · T8, T9, T10

---

## T8 — SQL Injection
- **OWASP / WSTG:** A03 / WSTG-INPV-05
- **Hipoteza:** Input-i duhet filtruar para pyetjes SQL.
- **Endpoint:** `GET /?rest_route=/lab/v1/product-lookup&sku=...`
- **Ndryshimi:** `sku=' OR '1'='1`
- **Rezultati i pritur (i sigurt):** asnjë rresht / gabim i trajtuar
- **Hapat në Burp (≥5):**
  1. Proxy: kap `product-lookup?sku=MED-PARA-500`. *(screenshot)*
  2. Repeater: baseline, kthen 1 rresht. *(screenshot)*
  3. Repeater: `sku=' OR '1'='1` → kthen të gjitha rreshtat. *(screenshot)*
  4. Repeater: `ORDER BY` ose `UNION SELECT` për numrin e kolonave. *(screenshot)*
  5. (Opsionale) Intruder: zbulo kolonat / nxirr `secret_stock`.
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** `$wpdb->prepare()` me parametra të lidhur.
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T9 — Stored XSS
- **OWASP / WSTG:** A03 / WSTG-INPV-02
- **Hipoteza:** Input-i i ruajtur duhet enkoduar në dalje.
- **Endpoint:** `POST /?rest_route=/lab/v1/note` + `GET /?rest_route=/lab/v1/notes`
- **Ndryshimi:** `text=<script>alert(document.cookie)</script>`
- **Rezultati i pritur (i sigurt):** shfaqet si tekst, tag-et të enkoduara
- **Hapat në Burp (≥5):**
  1. Proxy: kap `note`. *(screenshot)*
  2. Repeater: dërgo note-n me payload. *(screenshot)*
  3. Browser/Repeater: hap `/notes`. *(screenshot)*
  4. Shih që script-i ekzekutohet (alert). *(screenshot)*
  5. Shëno ndikimin (vjedhje cookie-sh, etj.).
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Enkodo daljen (`esc_html`/`wp_kses`); sanitizo input-in.
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T10 — Reflected XSS
- **OWASP / WSTG:** A03 / WSTG-INPV-01
- **Hipoteza:** Input-i duhet enkoduar në dalje.
- **Endpoint:** `GET /?rest_route=/lab/v1/search&q=...`
- **Ndryshimi:** `q=<script>alert(1)</script>`
- **Rezultati i pritur (i sigurt):** tag-et e enkoduara
- **Hapat në Burp (≥5):**
  1. Proxy: kap `search?q=test`. *(screenshot)*
  2. Repeater: baseline me `q=test123`. *(screenshot)*
  3. Repeater: `q=test123<b>` (shënues i padëmshëm). *(screenshot)*
  4. Repeater: `q=<script>alert(1)</script>` → reflektohet. *(screenshot)*
  5. Browser: hap URL-në, konfirmo ekzekutimin. *(screenshot)*
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** `esc_html()` në dalje; sanitizo input-in.
- **Retest:** [fill]
- **Shtojca:** [fill]
