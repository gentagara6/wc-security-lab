# Udhëzues Burp Suite — model (T1–T3, Authorization)
Përdor këtë si model për të gjitha testet. Lab-i: **http://localhost:8080**. Llogaritë: admin/`Admin!2026`, customerA/`CustA!2026` (ID 2), customerB/`CustB!2026` (ID 3). Porositë: 13→A, 14→B.

> Sigurohu që serveri punon: hap http://localhost:8080 . Nëse jo, nise nga `SETUP_NOTES.md`.

---

## A. Konfigurimi i Burp (një herë)
1. Hap **Burp Suite Community** → **Temporary project** → **Use Burp defaults** → Start.
2. ⚠️ **Zhvendos listener-in e Burp-it:** lab-i përdor 8080, ndaj Burp-i duhet port tjetër. **Proxy → Proxy settings → Proxy listeners → Edit → porti `8081` → OK**. (Përndryshe del "looping back".)
3. **Proxy → Intercept**: kliko **Intercept is off** (i kapim nga HTTP history).
4. **Proxy → Open browser** (shfletuesi i brendshëm, pa certifikatë). Rihape pas çdo ndryshimi të listener-it.
5. **Target → Scope → Add** `http://localhost:8080` → "Yes". (Opsionale: te HTTP history filtro "Show only in-scope".)

> Nëse Burp thotë *"Failed to connect to localhost:8080"*: serveri duhet nisur me `-S 127.0.0.1:8080` (IPv4), jo `localhost` (që mund të lidhet vetëm në IPv6).

> Çdo veprim = një screenshot me shpjegim. Ridërgimi i njëjtë pa ndryshim NUK numërohet si hap.

---

## T1 — IDOR te porositë (Proxy → Repeater → Comparer)
**Hipoteza:** customerA nuk duhet të hapë porosinë e customerB.

**Hapi 1 (Proxy — login).** Në shfletuesin e Burp-it, vizito:
```
http://localhost:8080/?rest_route=/lab/v1/login&username=customerA&password=CustA!2026
```
Përgjigja: `{"ok":true,"uid":2,...}` dhe vendos cookie-t `lab_uid`, `lab_role`. → **Proxy → HTTP history**: screenshot i kërkesës/përgjigjes.

**Hapi 2 (Proxy — porosia jote).** Vizito:
```
http://localhost:8080/?rest_route=/lab/v1/order/13
```
Kthen porosinë tënde (customer 2). Screenshot nga HTTP history.

**Hapi 3 (Repeater — baseline).** Në HTTP history, kliko me të djathtën kërkesën `order/13` → **Send to Repeater** (ose `Ctrl+R`). Te Repeater kliko **Send** → konfirmo porosinë e A. Screenshot.

**Hapi 4 (Repeater — IDOR).** Te e njëjta kërkesë, ndrysho `order/13` → `order/14` → **Send**. Kthen porosinë e **customerB** (email, adresë, total 8.00). Thekso ID-në e ndryshuar. Screenshot i kërkesës + përgjigjes.

**Hapi 5 (Comparer).** Dërgo të dyja përgjigjet te Comparer: te Repeater, për çdo përgjigje kliko me të djathtën mbi panelin **Response → Send to Comparer** (bëje për `order/13` dhe `order/14`). Hap **Comparer → Words** → thekson ndryshimet (të dhëna të ndryshme klienti). Screenshot.

**Përfundimi:** **Vulnerable** — IDOR (A01 / WSTG-ATHZ-04). Ndalu te prova; mos shkarko të dhëna.
**Fix:** kontroll pronësie në server (porosia duhet t'i përkasë përdoruesit të sesionit).

---

## T2 — Broken Access Control: ndrysho statusin e porosisë (POST)
**Hipoteza:** një klient nuk duhet të kryejë veprim admini (ndryshim statusi).

**Hapi 1.** Je ende i loguar si customerA (nga T1).
**Hapi 2 (Repeater — ndërto POST).** Te Repeater, merr një kërkesë ekzistuese dhe kliko me të djathtën → **Change request method** (GET→POST), ose shkruaj kërkesën raw:
```
POST /?rest_route=/lab/v1/order-status HTTP/1.1
Host: localhost:8080
Cookie: lab_uid=Mg%3D%3D; lab_role=Y3VzdG9tZXI%3D
Content-Type: application/x-www-form-urlencoded
Content-Length: 20

id=14&status=completed
```
**Hapi 3.** **Send** → përgjigja tregon statusin e ndryshuar. Screenshot.
**Hapi 4 (verifikim).** Vizito `order/14` → statusi `completed`. Screenshot.
**Hapi 5.** (Opsionale) **Autorize**: ridërgo si customerA për të parë mungesën e kontrollit.

**Përfundimi:** **Vulnerable** — Broken Access Control (A01 / WSTG-ATHZ-02).
**Fix:** kërko `current_user_can('manage_woocommerce')`.

---

## T3 — IDOR te recetat (gjetja kryesore ⭐)
**Hipoteza:** customerA nuk duhet të lexojë recetën (të dhëna shëndetësore) të customerB.

**Hapi 1 (Proxy).** I loguar si customerA, vizito `.../lab/v1/prescription/1` → receta jote. Screenshot.
**Hapi 2 (Repeater — baseline).** Send to Repeater, **Send** → konfirmo recetën e A.
**Hapi 3 (Repeater — IDOR).** Ndrysho `prescription/1` → `prescription/2` → **Send** → receta e customerB (Sertraline 50mg). Thekso ID-në. Screenshot req+resp.
**Hapi 4 (Comparer).** Krahaso dy përgjigjet. Screenshot.
**Hapi 5.** Ndalu — këto janë të dhëna shëndetësore; maskoji në screenshot.

**Përfundimi:** **Vulnerable** — IDOR me të dhëna të ndjeshme (A01 / WSTG-ATHZ-04).
**Gjetja kryesore — CVSS:** `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → **High (7.1)**.
**Skenari (2 fjali):** *Çdo klient i loguar mund të lexojë recetën e një klienti tjetër duke ndryshuar një ID. Kjo ekspozon të dhëna shëndetësore të të gjithë klientëve.*
**Fix:** kontroll pronësie në server.

---

## Retest (pas fix-it)
Për çdo test, pas rregullimit, dërgo **të njëjtën kërkesë** në Repeater → pritet **403/404**. Screenshot "para" dhe "pas". Rezultatet shkruaji te `report/tests/anetari1.md`.
