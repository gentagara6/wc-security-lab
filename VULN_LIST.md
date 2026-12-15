# Lista e dobësive të qëllimshme — Barnatore Lab (Opsioni A)

**Objektivi:** WordPress 7.2 + WooCommerce 11.4 + plugin `barnatore-lab-vuln` · http://localhost:8080
**12 dobësi nga 6 kategori.** Çdo rresht = një rresht në tabelën e testeve të raportit.

## Si të hysh në "sesionin" e laboratorit
Shumë endpoint-e kërkojnë identitetin (cookie-t e plugin-it). Fillimisht bëj login:
```
POST /?rest_route=/lab/v1/login
Body: username=customerA&password=CustA!2026
```
Kjo vendos cookie-t `lab_uid` dhe `lab_role` (Base64). Burp-i i kap automatikisht.
Endpoint-et punojnë në të dyja format: `/wp-json/lab/v1/...` ose `/?rest_route=/lab/v1/...`.
Llogaritë: admin/`Admin!2026`, customerA/`CustA!2026` (ID 2), customerB/`CustB!2026` (ID 3). Porositë: 13→A, 14→B.

---

## Tabela e dobësive

| # | Kategoria / OWASP / WSTG | Endpoint | Hipoteza | Si e nxit (ndryshimi) | Rezultati i cenueshëm | Zinxhiri Burp |
|---|--------------------------|----------|----------|------------------------|------------------------|---------------|
| **1** | Authorization / IDOR · A01 · WSTG-ATHZ-04 | `GET /lab/v1/order/{id}` | A mund ta hapë A porosinë e B | Login A → kërko `order/14` | Kthen porosinë e B (email, adresë, total) | Proxy → Repeater → **Comparer** → (Intruder për varg ID-sh) |
| **2** | Broken Access Control · A01 · WSTG-ATHZ-02 | `POST /lab/v1/order-status` | A mund klienti të ndryshojë statusin e një porosie (veprim admini) | Login A → `id=14&status=completed` | Statusi ndryshon pa të drejta admin | Proxy → Repeater → **Autorize** |
| **3** | IDOR / të dhëna të ndjeshme · A01 · WSTG-ATHZ-04 | `GET /lab/v1/prescription/{id}` | A mund A të lexojë recetën e B | Login A → `prescription/2` | Receta e B (barna = të dhëna shëndetësore) | Proxy → Repeater → Comparer |
| **4** | Mass assignment + priv-esc · A08/A01 · WSTG-BUSL-06 | `POST /lab/v1/profile` | A mund një klient të bëhet admin | Login A → `user_id=2&role=administrator` | Roli i përdoruesit bëhet administrator | Proxy → Repeater |
| **5** | Business logic (çmim) · A04 · WSTG-BUSL-01 | `POST /lab/v1/cart-add` | A beson serveri çmimin nga klienti | `product_id=11&price=0.01&quantity=1` | `charged_unit_price=0.01` për një produkt €8 | Proxy → Repeater |
| **6** | Business logic (sasi) · A04 · WSTG-BUSL-02 | `POST /lab/v1/cart-add` | A pranohet sasi negative | `product_id=11&quantity=-5` | `line_total` negativ (kredi) | Proxy → Repeater |
| **7** | Business logic (kupon) · A04 · WSTG-BUSL-07 | `POST /lab/v1/coupon` | A ripërdoret kuponi pa limit | `code=SAVE99` dy herë | 99% zbritje çdo herë, pa limit | Proxy → Repeater → Comparer |
| **8** | SQL Injection · A03 · WSTG-INPV-05 | `GET /lab/v1/product-lookup?sku=` | A filtrohet input-i para SQL-së | `sku=' OR '1'='1` | Kthen të gjitha rreshtat; UNION mundëson nxjerrje | Proxy → Repeater → (Intruder për kolona) |
| **9** | Stored XSS · A03 · WSTG-INPV-02 | `POST /lab/v1/note` + `GET /lab/v1/notes` | A ruhet/shfaqet input-i i paenkoduar | Note = `<script>alert(1)</script>` → hap `/notes` | Script-i ekzekutohet te `/notes` | Proxy → Repeater |
| **10** | Reflected XSS · A03 · WSTG-INPV-01 | `GET /lab/v1/search?q=` | A enkodohet input-i në dalje | `q=<script>alert(1)</script>` | Script-i reflektohet i papërpunuar | Proxy → Repeater |
| **11** | Security misconfig / info disclosure · A05 · WSTG-CONF-05 | `GET /lab/v1/debug` | A rrjedhin të dhëna konfigurimi | Thirr `debug` | Nxjerr DB host/name, versionet, email admin | Proxy → Repeater |
| **12** | Session / identitet i falsifikueshëm · A07/A01 · WSTG-SESS-02 | cookie `lab_uid` / `lab_role` | A mbrohet identiteti në cookie | Dekodo `lab_uid` (Base64), ndrysho ID-në/rolin, riktheje | Imitim i përdoruesit tjetër / bëhesh admin | Proxy → **Decoder** → Repeater |

> Ky është shembulli "libror" i brief-it te #12: *dekodo një cookie Base64, ndrysho user ID-në, riktheje dhe dërgoje.*

---

## Rregullimet (për fazën fix + retest)

| # | Rregullimi |
|---|-----------|
| 1,3 | Kontroll pronësie në server: krahaso `customer_id` të objektit me përdoruesin e sesionit; përndryshe 403. |
| 2 | Kërko aftësinë `manage_woocommerce` (`current_user_can`) para veprimit. |
| 4 | Mos prano `user_id` as `role` nga klienti; përditëso vetëm fushat e lejuara të vetë përdoruesit (allow-list). |
| 5,6 | Mos i beso çmimit nga klienti — rillogarit nga katalogu; refuzo sasi ≤ 0. |
| 7 | Ndiq përdorimin e kuponit në server; zbato limitin një-përdorim. |
| 8 | `$wpdb->prepare()` me parametra të lidhur. |
| 9,10 | Enkodo daljen: `esc_html()` / `wp_kses()`; sanitizo input-in. |
| 11 | Hiq endpoint-in `debug`; çaktivizo shfaqjen e gabimeve; shto header-at e sigurisë (CSP, X-Frame-Options, HSTS). |
| 12 | Përdor sesionet e vërteta të WP-së (cookie të nënshkruara) ose token të nënshkruar HMAC; kurrë mos beso identitet nga Base64 i thjeshtë. |

**Për çdo rregullim:** në Repeater dërgo të njëjtën kërkesë para dhe pas rregullimit → dy screenshot-e (bonus pikë). Pas rregullimit pritet 403 / input i enkoduar / çmim i vërtetë.

---

## Shënim për ndershmërinë (për raport)
Kjo është **Opsioni A**: aplikacioni (WooCommerce) u ngrit dhe u zgjerua me Claude Code, dhe dobësitë u shtuan **qëllimisht** në plugin-in `barnatore-lab-vuln` për t'u konfirmuar me Burp. Kodi dhe prompt-et ruhen si dëshmi (ky sesion). Dobësi që gjen e që nuk janë në këtë listë raportohen veçmas.
