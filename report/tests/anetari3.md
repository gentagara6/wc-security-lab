# Anëtari 3 — Input validation (A03) · T8, T9, T10

> OWASP: numërimi `A03:2021 Injection (= A05:2025)` — i njëjtë në gjithë këtë skedar.

## Tabela e moduleve Burp (T8–T10)
| Module | Purpose | Input from | Output to |
|--------|---------|------------|-----------|
| Proxy / HTTP history | Kap kërkesat live (`product-lookup`, `note`, `notes`, `search`) | Shfletuesi i brendshëm | Repeater |
| Repeater | Modifikon & ridërgon një kërkesë (baseline → payload; retest para/pas) | Proxy | Comparer |
| Decoder | URL-encode i payload-eve (`' OR '1'='1`, `<b>`, `<img…>`) | Payload-i manual | Repeater, Intruder |
| Intruder | Numërim kolonash SQL me `ORDER BY 1..N` (listë ≤30, Sniper) | Repeater | Comparer |
| Comparer | Krahason dy përgjigje (baseline vs injektim; raw vs i enkoduar pas fix-it) | Repeater | Gjetja |
| Browser i brendshëm | Konfirmon renderim/ekzekutim XSS (bold, alert) | URL / `/notes` | Dëshmi (screenshot) |

*Zinxhiri tipik:* **T8:** Proxy → Repeater → Decoder → Intruder → Comparer · **T9:** Proxy → Repeater → Browser · **T10:** Decoder → Repeater → Browser.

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
- **Rezultati aktual:** Me `sku=' OR '1'='1`, kushti `WHERE` u bë gjithmonë i vërtetë dhe endpoint-i ktheu **të 3 rreshtat** e tabelës `wp_lab_meds` në vend të një. Fusha `query` e përgjigjes konfirmoi injektimin drejtpërdrejt. Numërimi me `ORDER BY` provoi **3 kolona**, pra një `UNION SELECT ...,...,... ` do të lexonte tabela të tjera të skemës `wc_lab` (p.sh. `wp_users`). *Nuk e ekzekutova UNION-in ndaj të dhënave të ndjeshme — ndalova te prova (PoC i padëmshëm).*
- **Përfundimi:** **Vulnerable** — SQL Injection in-band (boolean + e gatshme për UNION). Input-i nuk filtrohet/parametrizohet para pyetjes SQL.
- **Ashpërsia:** OWASP **A03:2021 (= A05:2025)** · `CVSS:3.1/AV:N/AC:L/PR:N/UI:N/S:U/C:H/I:N/A:N` → **7.5 (High)**.
  - **AV:N** — ndaj rrjetit (HTTP). **AC:L** — e parëndësishme, pa kushte. **PR:N** — endpoint-i s'kërkon login (konfirmuar). **UI:N** — pa ndërveprim.
  - **S:U** — mbetet brenda të njëjtës fushë autorizimi (DB-ja e aplikacionit). **C:H** — UNION mund të lexojë çdo tabelë të `wc_lab` (p.sh. hash-et në `wp_users`). **I:N** — `$wpdb->get_results()` nuk lejon stacked queries, pra pa shkrim. **A:N** — pa ndikim disponueshmërie.
  - **Skenari (2 fjali):** *Një sulmues anonim dërgon një `sku` të injektuar te `product-lookup` dhe përmes një `UNION SELECT` me 3 kolona lexon tabela të tjera të bazës, përfshirë hash-et e fjalëkalimeve te `wp_users`. Meqë endpoint-i s'kërkon fare autentikim, çdo vizitor i internetit mund ta nxjerrë të gjithë bazën e dyqanit.*
  - *Shënim grupi: ky vektor (7.5) është më i ashpër se gjetja aktuale kryesore e grupit (T3 IDOR, 6.5). Propozohet te koordinatori si gjetje kryesore; vendimi përfundimtar s'është imi.*
- **Fix:** `$wpdb->prepare("SELECT id, sku, name FROM $t WHERE sku = %s", $sku)` + hiq kthimin e `query`-s nga përgjigja. *(implementohet te Faza 4, dega `finesa/fix-input-validation`)*
- **Retest (pas fix-it):** E njëjta kërkesë `sku=' OR '1'='1` → `{"rows":[]}` (bosh) dhe fusha `query` e hequr. Baseline `sku=MED-PARA-500` kthen ende 1 rresht → funksionaliteti i paprekur. ![T8_02_repeater_or11.png](images/T8_02_repeater_or11.png) (para) + ![T8_05_retest_fixed.png](images/T8_05_retest_fixed.png) (pas). **Mekanizmi:** parametri i lidhur me `$wpdb->prepare(... %s ...)` e trajton `' OR '1'='1` si **vlerë literale SKU**, pra nuk mund të dalë nga string-u dhe s'ndryshon më logjikën SQL.
- **Shtojca (HTTP — pa të dhëna personale):**
  ```
  GET /?rest_route=/lab/v1/product-lookup&sku=%27%20OR%20%271%27%3D%271 HTTP/1.1
  Host: localhost:8080
  (pa Cookie — endpoint-i s'kërkon login)

  HTTP/1.1 200 OK
  Content-Type: application/json; charset=UTF-8
  {"query":"SELECT id, sku, name FROM wp_lab_meds WHERE sku = '' OR '1'='1'",
   "rows":[{"id":"1","sku":"MED-PARA-500","name":"Paracetamol 500mg"},
           {"id":"2","sku":"MED-VITC-1000","name":"Vitamin C 1000mg"},
           {"id":"3","sku":"MED-IBU-400","name":"Ibuprofen 400mg"}]}
  ```

---

## T9 — Stored XSS
- **OWASP / WSTG:** A03:2021 Injection (= A05:2025) / WSTG-INPV-02
- **Hipoteza:** Input-i i ruajtur (`text`) ruhet raw dhe shfaqet pa enkodim te `/notes` me `Content-Type: text/html`, pra tag-et HTML interpretohen.
- **Endpoint:** `POST /?rest_route=/lab/v1/note` (ruan) + `GET /?rest_route=/lab/v1/notes` (shfaq). Asnjëri s'kërkon login.
- **Ndryshimi:** `text=test123<b>` (markues i padëmshëm) → pastaj `text=<img src=x onerror=alert(1)>` (PoC ekzekutimi).
- **Rezultati i pritur (i sigurt):** shfaqet si tekst, tag-et të enkoduara (`&lt;b&gt;`).
- **Hapat në Burp (≥5):**
  1. **Repeater (baseline `/notes`):** `GET notes` → `Content-Type: text/html`, trup `<h3>Notes</h3>` (bosh, pa shënime). ![T9_01_notes_baseline.png](images/T9_01_notes_baseline.png)
  2. **Repeater (POST markuesi):** `text=test123%3Cb%3E` → `{"ok":true,"count":1}` (u ruajt). ![T9_02_post_marker.png](images/T9_02_post_marker.png)
  3. **Repeater (rihap `/notes`):** trupi kthen `<div class="note">test123<b>...</div>` — `<b>` **i papërpunuar**, jo i enkoduar. ![T9_03_notes_rendered.png](images/T9_03_notes_rendered.png)
  4. **Browser i brendshëm:** hap `/notes` → `test123` shfaqet **bold** ⇒ `<b>` u interpretua si HTML aktiv. ![T9_04_browser_bold.png](images/T9_04_browser_bold.png)
  5. **PoC ekzekutimi:** POST `text=<img src=x onerror=alert(1)>` (`{"ok":true,"count":2}`) → rihap `/notes` në browser → doli **kutia alert "1"** ⇒ JavaScript ekzekutohet. ![T9_05_alert.png](images/T9_05_alert.png)
- **Rezultati aktual:** Payload-i u ruajt përmes `/note` dhe u shfaq i papërpunuar te `/notes`. Markuesi `<b>` u renderua bold; payload-i `<img src=x onerror=alert(1)>` ekzekutoi JavaScript (alert) në shfletues. *Përdora `<img onerror>` në vend të `<script>` sepse serializimi JSON i WP REST e prish `</script>`; PoC i padëmshëm — `alert(1)`, pa `document.cookie`, pa nxjerrje.*
- **Përfundimi:** **Vulnerable** — Stored (persistent) XSS. Dy mungesa të pavarura: pa sanitizim në hyrje te `labvuln_add_note()` dhe pa enkodim në dalje te `labvuln_list_notes()`.
- **Ashpërsia:** OWASP **A03:2021 (= A05:2025)** · `CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N` → **6.1 (Medium)**. `PR:N` (mbjellja s'kërkon login), `UI:R` (viktima duhet të hapë `/notes`), `S:C` (script-i ekzekutohet në kontekstin/origjinën e viktimës — fushë tjetër sigurie), `C:L/I:L` (vjedhje sesioni / defacement i kufizuar). **I qëndrueshëm** → prek çdo përdorues që hap faqen.
- **Fix:** Sanitizo input-in me `sanitize_text_field()` (ose `wp_kses()` për HTML të kufizuar) te `labvuln_add_note()`, dhe enkodo daljen me `esc_html()` te `labvuln_list_notes()`. *(Faza 4, dega `finesa/fix-input-validation`)*
- **Retest (pas fix-it):** Rihapja e `/notes` → shënimet e ruajtura (`test123<b>`, `<img src=x onerror=alert(1)>`) dalin tani si tekst i enkoduar (`test123&lt;b&gt;`, `&lt;img...&gt;`), pa bold, pa alert. ![T9_05_alert.png](images/T9_05_alert.png) (para) + ![T9_06_retest_fixed.png](images/T9_06_retest_fixed.png) (pas). **Mekanizmi:** `esc_html()` në dalje enkodon `<`/`>`/`&` → payload-i shfaqet si tekst, jo si HTML/JS; neutralizon edhe payload-et e mbjella më parë. `sanitize_text_field()` në hyrje i heq tag-et te shënimet e reja (mbrojtje në dy shtresa).
- **Shtojca (HTTP — pa të dhëna personale):**
  ```
  POST /?rest_route=/lab/v1/note HTTP/1.1
  Host: localhost:8080
  Content-Type: application/x-www-form-urlencoded

  text=%3Cimg%20src%3Dx%20onerror%3Dalert(1)%3E
  → 200 {"ok":true,"count":2}

  GET /?rest_route=/lab/v1/notes HTTP/1.1
  Host: localhost:8080
  → 200 Content-Type: text/html
  <h3>Notes</h3><div class="note">test123<b>...</div><div class="note"><img src=x onerror=alert(1)></div>
  ```

---

## T10 — Reflected XSS
- **OWASP / WSTG:** A03:2021 Injection (= A05:2025) / WSTG-INPV-01
- **Hipoteza:** Input-i `q` konkatenohet në HTML pa `esc_html()` dhe reflektohet menjëherë në përgjigje (`Content-Type: text/html`).
- **Endpoint:** `GET /?rest_route=/lab/v1/search&q=...` (pa login).
- **Ndryshimi:** `q=test123` (baseline) → `q=test123<b>` (markues) → `q=<img src=x onerror=alert(1)>` (PoC).
- **Rezultati i pritur (i sigurt):** tag-et e enkoduara (`&lt;b&gt;`).
- **Hapat në Burp (≥5):**
  1. **Repeater (baseline):** `q=test123` → `<h3>Results for: test123</h3>`, reflektuar si tekst normal. ![T10_01_baseline.png](images/T10_01_baseline.png)
  2. **Decoder:** `<b>` → *Encode as URL* → `%3Cb%3E` (output → input i Repeater). *(veprim ndihmës — pa screenshot të veçantë)*
  3. **Repeater (markuesi):** `q=test123%3Cb%3E` → `<h3>Results for: test123<b></h3>` — `<b>` **i papërpunuar**, pa enkodim. Thekso `q=`. ![T10_02_marker.png](images/T10_02_marker.png)
  4. **Repeater (PoC):** `q=%3Cimg%20src%3Dx%20onerror%3Dalert(1)%3E` → reflektohet i papërpunuar në trup (ekzekutimi dëshmohet te hapi 5). *(pa screenshot të veçantë)*
  5. **Browser i brendshëm:** hap të njëjtën URL → doli **kutia alert "1"** ⇒ JavaScript ekzekutohet. ![T10_03_alert.png](images/T10_03_alert.png)
- **Rezultati aktual:** `q` reflektohet drejtpërdrejt te `<h3>Results for: ...</h3>` pa enkodim në dalje; markuesi `<b>` u reflektua raw dhe `<img src=x onerror=alert(1)>` ekzekutoi JavaScript në shfletues. **Dallimi nga T9:** inputi **nuk ruhet** — reflektohet menjëherë në të njëjtën përgjigje (jo-persistent). *Përsëri `<img onerror>` për shkak të serializimit JSON; PoC i padëmshëm — `alert(1)`.*
- **Përfundimi:** **Vulnerable** — Reflected (non-persistent) XSS. Mungon enkodimi i daljes te `labvuln_search()`.
- **Ashpërsia:** OWASP **A03:2021 (= A05:2025)** · `CVSS:3.1/AV:N/AC:L/PR:N/UI:R/S:C/C:L/I:L/A:N` → **6.1 (Medium)**. `UI:R` + jo-persistent ⇒ kërkon dërgimin e një lidhjeje të krijuar te viktima (inxhinieri sociale), pra ndikim real pak më i ulët se T9 i qëndrueshëm, megjithëse vektori bazë del i njëjtë.
- **Fix:** `esc_html($q)` para konkatenimit në HTML te `labvuln_search()`; opsionale header CSP. *(Faza 4, dega `finesa/fix-input-validation`)*
- **Retest (pas fix-it):** E njëjta `q=<img src=x onerror=alert(1)>` → trupi kthen `<h3>Results for: &lt;img src=x onerror=alert(1)&gt;</h3>`, shfaqet si tekst, pa alert. ![T10_03_alert.png](images/T10_03_alert.png) (para) + ![T10_04_retest_fixed.png](images/T10_04_retest_fixed.png) (pas). **Mekanizmi:** `esc_html()` enkodon `<` dhe `>` në entitete HTML para daljes, pra shfletuesi nuk e interpreton më si tag.
- **Shtojca (HTTP — pa të dhëna personale):**
  ```
  GET /?rest_route=/lab/v1/search&q=%3Cimg%20src%3Dx%20onerror%3Dalert(1)%3E HTTP/1.1
  Host: localhost:8080
  → 200 Content-Type: text/html
  <html><body><h3>Results for: <img src=x onerror=alert(1)></h3><p>No products found.</p></body></html>
  ```

---

## Gjetje shtesë — Upload me tip të gabuar (test negativ)
> Mbulon nënkategorinë "upload i skedarit me tip të gabuar" që i mungon T8–T10. Raportuar **veçmas** siç lejon Opsioni A. Testi është ndaj **WordPress-it bazë** (jo plugin-i i lab-it); pritet "Not vulnerable".
- **OWASP / WSTG:** A04:2021 Insecure Design (= A06:2025) · CWE-434 (Unrestricted File Upload) · WSTG-BUSL-09 (Malicious Files) + WSTG-BUSL-08 (Unexpected File Types)
- **Hipoteza:** WordPress bazë e validon tipin e skedarit; një `.php` nuk duhet pranuar (pa `ALLOW_UNFILTERED_UPLOADS`).
- **Endpoint:** `POST /wp-admin/media-new.php` (Media → Add New; handler-i i ngarkimit), i loguar si admin.
- **Ndryshimi:** ngarko `test.php` (markues i padëmshëm) → provë bypass: Content-Type fals, rename `.jpg`.
- **Rezultati i pritur (i sigurt):** refuzim — "Sorry, this file type is not permitted for security reasons".
- **Hapat në Burp:**
  1. Login wp-admin si admin.
  2. Media → Add New → `test.php` → refuzim në UI. ![EXTRA_01_media_reject.png](images/EXTRA_01_media_reject.png)
  3. Repeater: `POST async-upload.php` baseline → refuzim. ![EXTRA_02_repeater_baseline.png](images/EXTRA_02_repeater_baseline.png)
  4. Repeater bypass A: Content-Type i pjesës → `image/jpeg`, emri mbetet `test.php`. ![EXTRA_03_bypass_contenttype.png](images/EXTRA_03_bypass_contenttype.png)
  5. Repeater bypass B: `filename="test.jpg"` + `Content-Type: image/jpeg`, përmbajtja ende PHP → refuzim (verifikim i përmbajtjes). ![EXTRA_04_bypass_rename.png](images/EXTRA_04_bypass_rename.png)
- **Rezultati aktual:** Të tri provat u refuzuan. (1) Ngarkim i drejtpërdrejtë `test.php` → `HTTP 500`, *"Sorry, you are not allowed to upload this file type."* (2) Content-Type i falsifikuar `image/jpeg` me emër `test.php` → prapë refuzim (WP kontrollon prapashtesën, jo vetëm Content-Type). (3) Riemërtim `test.jpg` me përmbajtje PHP → prapë refuzim (WP verifikon edhe përmbajtjen reale — një `.jpg` që s'është imazh i vërtetë bie).
- **Përfundimi:** **NEGATIV / i sigurt (Not vulnerable).** Mbrojtja e ngarkimit të WP-së i ndaloi të tria vektorët (direkt, Content-Type spoof, riemërtim); s'ka dobësi upload në lab.
- **Mekanizmi (fjalia):** WP validon me `wp_check_filetype_and_ext()` ndaj allow-listës së `get_allowed_mime_types()` **dhe** verifikon përmbajtjen reale (finfo / `getimagesize`); `.php` s'është në listë, Content-Type i deklaruar nga klienti nuk e anashkalon (validim nga prapashtesa reale), dhe një `.jpg` fals pa strukturë imazhi refuzohet — pra as spoofing i emrit as i Content-Type nuk kalon.
- **Ashpërsia:** Informative / **Not vulnerable** (kontroll ekzistues i WP). Dobësi reale do të ishte vetëm me një endpoint custom upload pa validim — s'ekziston në këtë lab.
- **Shtojca (HTTP — cookie/token të maskuara):**
  ```
  POST /wp-admin/media-new.php HTTP/1.1
  Host: localhost:8080
  Cookie: wordpress_logged_in_***=***; wp-settings-time-***=***
  Content-Type: multipart/form-data; boundary=----WebKitFormBoundary***
  ...
  Content-Disposition: form-data; name="async-upload"; filename="test.jpg"
  Content-Type: image/jpeg

  <?php echo "test"; ?>

  HTTP/1.1 500 Internal Server Error
  Sorry, you are not allowed to upload this file type.
  ```

---

## Kufizimet & dëshmia
- Dëshmia: HTTP history e ruajtur me datë/orë te `report/evidence/anetari3_http_history.xml` (Proxy → HTTP history → Save items)