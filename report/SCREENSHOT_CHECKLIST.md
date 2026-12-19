# Checklist i screenshot-eve — Burp Suite

Secili test = ~3–4 screenshot-e, i njëjti model: **Proxy (kap) → Repeater (modifiko/ridërgo) → Comparer (krahaso, kur ka kuptim)**.
Ruaji në `report/screenshots/` me emrat e mëposhtëm. Për fillim/login shih T1-01.

> **Setup një herë:** Burp → Proxy settings → listener në **8081**; Proxy → Open browser; Target → Scope → `http://localhost:8080`.
> **Login (për testet që kërkojnë sesion):** `http://localhost:8080/?rest_route=/lab/v1/login&username=customerA&password=CustA!2026`

---

## Anëtari 1 — Genta (Authorization: T1, T2, T3)
**T1 — IDOR porositë** ✅ (bërë)
- `T1-01-login.png` — HTTP history: login me `Set-Cookie: lab_uid`
- `T1-02-order13.png` — Repeater: `order/13` (porosia jote)
- `T1-03-idor.png` — Repeater: `order/14` → të dhënat e customerB
- `T1-04-comparer.png` — Comparer: 7 differences

**T2 — Broken access (status porosie)** — login si customerA
- `T2-01-proxy.png` — kap një kërkesë (p.sh. order/13)
- `T2-02-repeater.png` — Repeater: ndërto `POST order-status`, body `id=14&status=completed`
- `T2-03-result.png` — përgjigja `{"ok":true,"id":14,"status":"completed"}`
- `T2-04-verify.png` — `order/14` tregon statusin `completed` (pastaj ktheje në `processing`)

**T3 — IDOR recetat** (model si T1)
- `T3-01-presc1.png` — Repeater: `prescription/1` (receta jote)
- `T3-02-idor.png` — Repeater: `prescription/2` → receta e customerB (Sertraline)
- `T3-03-comparer.png` — Comparer i dy recetave

---

## Anëtari 2 — Ermira — Business logic (T5, T6, T7)
**T5 — Çmim nga klienti**
- `T5-01-proxy.png` — kap `cart-add`
- `T5-02-baseline.png` — Repeater: `product_id=11&quantity=1` → `charged_unit_price=8`
- `T5-03-tamper.png` — Repeater: shto `price=0.01` → `charged_unit_price=0.01`

**T6 — Sasi negative**
- `T6-01-baseline.png` — Repeater: `quantity=1`
- `T6-02-negative.png` — Repeater: `quantity=-5` → `line_total=-40`

**T7 — Ripërdorim kuponi**
- `T7-01-first.png` — Repeater: `code=SAVE99` → 99% (`times_used_total:1`)
- `T7-02-second.png` — ridërgo → prapë 99% (`times_used_total:2`)
- `T7-03-comparer.png` — Comparer i dy përgjigjeve

---

## Anëtari 3 — Finesa — Input validation (T8, T9, T10)
**T8 — SQL Injection**
- `T8-01-baseline.png` — Repeater: `sku=MED-PARA-500` → 1 rresht
- `T8-02-sqli.png` — Repeater: `sku=' OR '1'='1` → të 3 rreshtat + query e echo-uar

**T9 — Stored XSS**
- `T9-01-store.png` — Repeater: `POST note` me `text=<script>alert('xss9')</script>`
- `T9-02-notes.png` — `GET notes` → HTML me `<script>` të paenkoduar
- `T9-03-alert.png` — shfletuesi hap `/notes` → alert ekzekutohet

**T10 — Reflected XSS**
- `T10-01-marker.png` — Repeater: `q=test<b>` reflektohet
- `T10-02-xss.png` — `q=<script>alert('xss10')</script>` reflektohet i papërpunuar
- `T10-03-browser.png` — shfletuesi → alert

---

## Anëtari 4 — Ernesa — API + Config + Session (T4, T11, T12)
**T4 — Privilege escalation**
- `T4-01-baseline.png` — Repeater: `POST profile` me email
- `T4-02-privesc.png` — shto `user_id=2&role=administrator` → `{"ok":true,...,"role":"administrator"}`
- `T4-03-verify.png` — `/me` ose wp-admin tregon rolin admin (pastaj ktheje në customer)

**T11 — Info disclosure**
- `T11-01-leak.png` — Repeater: `GET debug` → db_host/name, versionet, admin_email
- `T11-02-headers.png` — Repeater: mungesa e header-ave të sigurisë (CSP/X-Frame-Options/HSTS)

**T12 — Cookie i falsifikueshëm** ⭐ (përdor Decoder)
- `T12-01-cookie.png` — HTTP history: cookie `lab_uid=Mg%3D%3D`
- `T12-02-decode.png` — Decoder: `Mg==` → "2"
- `T12-03-encode.png` — Decoder: "1" → `MQ==`
- `T12-04-impersonate.png` — Repeater: `GET me` me `lab_uid=MQ==` → `{"uid":1,"role":"admin","login":"admin"}`

---

## Faza fix + retest (bonus)
Për çdo test, pas rregullimit, ridërgo të njëjtën kërkesë në Repeater → bëj screenshot **para** dhe **pas** (p.sh. `T1-05-retest-before.png`, `T1-06-retest-after.png`). Pritet 403 / input i enkoduar / çmim i vërtetë.
