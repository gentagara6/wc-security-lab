# Anëtari 1 — Authorization (A01) · T1, T2, T3

> Përfshin **testin e detyruar të autorizimit me 2 llogari** (T1/T3, krahasim në Comparer).
> Login i parë: `POST /?rest_route=/lab/v1/login` me customerA (`CustA!2026`).

---

## T1 — IDOR te porositë

- **OWASP / WSTG:** A01 Broken Access Control / WSTG-ATHZ-04
- **Hipoteza:** Një klient nuk duhet të hapë porosinë e një klienti tjetër.
- **Endpoint:** `GET /?rest_route=/lab/v1/order/{id}`
- **Ndryshimi:** login si customerA → `order/13` (e vetja) → ndrysho në `order/14` (e customerB)
- **Rezultati i pritur (i sigurt):** 403 / 404 / vetëm porosia e vet
- **Hapat në Burp (≥5):**

  1. Proxy → HTTP history: kërkesa `login` (customerA) → Response me `Set-Cookie: lab_uid=Mg%3D%3D` (Base64 i "2").
     ![T1-01-login-request](images/anetari1/T1-01-login-request.png)
     ![T1-01-login-response](images/anetari1/T1-01-login-response.png)
  2. Repeater: `GET order/13` → `{"id":13,"customer":2,"total":"3.50",...}` (porosia e vet).
     ![T1-02-order13](images/anetari1/T1-02-order13.png)
  3. Repeater: ndrysho `order/13`→`order/14` → `{"id":14,"customer":3,...}` (porosia e customerB).
     ![T1-03-idor](images/anetari1/T1-03-idor.png)
  4. Comparer (Words): **7 differences** mes dy përgjigjeve (customer, total, email, name, address). ![T1-04-comparer](images/anetari1/T1-04-comparer.png)
  5. Kontroll shtesë: `order/14` **pa asnjë cookie → 401 Unauthorized** (kërkohet login, por JO pronësi).
- **Rezultati aktual:** I loguar si **customerA** (uid 2), lexova porosinë e **customerB** (uid 3) duke ndryshuar vetëm ID-në (`13`→`14`): email `cust3@wc-lab.test`, emër `Test User3`, adresë `Rr. Test 3, Prishtine`, total `8.00`. Pa cookie kthen 401; me cookie të customerA kthen 200. Nuk ekziston asnjë kontroll që porosia t'i përkasë përdoruesit të sesionit.
- **Përfundimi:** **Vulnerable** — IDOR / Broken Object Level Authorization. Endpoint-i kërkon autentikim (401 pa cookie) por **jo autorizim** (çdo klient i loguar lexon porosinë e kujtdo).
- **Ashpërsia:** OWASP **A01** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → **6.5 (Medium)** — ekspozim i PII (email, emër, adresë).
- **Fix:** Kontroll pronësie në server: krahaso `customer_id` të porosisë me përdoruesin e sesionit; përndryshe 403.
- **Retest:** [e njëjta kërkesë pas fix-it → pritet 403; screenshot para/pas]
- **Shtojca (HTTP i maskuar):**

  ```
  GET /?rest_route=/lab/v1/order/14 HTTP/1.1
  Host: localhost:8080
  Cookie: lab_uid=Mg%3D%3D; lab_role=Y3VzdG9tZXI%3D

  HTTP/1.1 200 OK
  {"id":14,"customer":3,"status":"processing","total":"8.00",
   "email":"cust3@wc-lab.test","name":"Test User3","address":"Rr. Test 3, Prish****"}
  ```

---

## T2 — Broken Access Control (veprim admini)

- **OWASP / WSTG:** A01 / WSTG-ATHZ-02
- **Hipoteza:** Një klient nuk duhet të ndryshojë statusin e një porosie (veprim admini).
- **Endpoint:** `POST /?rest_route=/lab/v1/order-status`
- **Ndryshimi:** login si customerA → body `id=14&status=completed`
- **Rezultati i pritur (i sigurt):** 403 / mohim
- **Hapat në Burp (≥5):**
  1. Proxy: kap një kërkesë të zakonshme si customerA.
  2. Repeater: ndërto kërkesën POST `order-status`.
     ![T2-01-request](images/anetari1/T2-01-request.png)
  3. Repeater: dërgo `id=14&status=completed` → `{"ok":true,"id":14,"status":"completed"}`.
     ![T2-02-response](images/anetari1/T2-02-response.png)
  4. Verifikim: hap `order/14`, shih statusin e ndryshuar.
  5. (Opsionale) Autorize: ridërgo si customerA për të parë mungesën e kontrollit.
- **Rezultati aktual:** I loguar si **customerA**, `POST order-status` me `id=14&status=completed` ktheu `{"ok":true,"id":14,"status":"completed"}`. Një klient i thjeshtë ndryshoi statusin e një porosie — veprim që i takon vetëm adminit. *(Statusi u kthye në `processing` pas provës.)*
- **Përfundimi:** **Vulnerable** — Broken Access Control (mungon kontrolli i aftësisë `manage_woocommerce`).
- **Ashpërsia:** OWASP **A01** · `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:N/I:H/A:N` → **6.5 (Medium)**.
- **Fix:** Kërko aftësinë `manage_woocommerce` (`current_user_can`) para veprimit.
- **Retest:** pas fix-it, kërkesa si customerA → **403**. 📸 para/pas
- **Shtojca (HTTP):**
  ```
  POST /?rest_route=/lab/v1/order-status   Body: id=14&status=completed
  → {"ok":true,"id":14,"status":"completed"}
  ```

---

## T3 — IDOR te recetat (të dhëna shëndetësore) ⭐ kandidate për gjetje kryesore

- **OWASP / WSTG:** A01 / WSTG-ATHZ-04
- **Hipoteza:** Një klient nuk duhet të lexojë recetën e një klienti tjetër.
- **Endpoint:** `GET /?rest_route=/lab/v1/prescription/{id}`
- **Ndryshimi:** login si customerA → `prescription/1` (e vet) → `prescription/2` (e customerB)
- **Rezultati i pritur (i sigurt):** 403 / 404
- **Hapat në Burp (≥5):**
  1. Proxy: kap `prescription/1`.
  2. Repeater: ridërgo, konfirmo recetën e A (Amoxicillin).
     ![T3-01-presc1](images/anetari1/T3-01-presc1.png)
  3. Repeater: ndrysho në `prescription/2`, ridërgo → receta e B (Sertraline).
     ![T3-02-idor](images/anetari1/T3-02-idor.png)
  4. Comparer: krahaso përgjigjet (**4 differences**).
     ![T3-03-comparer](images/anetari1/T3-03-comparer.png)
  5. Vendim: nëse hapet receta e B → **Vulnerable** (ndalu, masko barnat).
- **Rezultati aktual:** I loguar si **customerA**, `GET prescription/2` ktheu `{"user_id":3,"text":"Rx #2 (customerB): Sertraline 50mg, 1x/day, 30 days."}` — receta (të dhëna shëndetësore) e customerB, pa asnjë kontroll pronësie. Pa cookie → 401.
- **Përfundimi:** **Vulnerable** — IDOR te të dhëna të ndjeshme shëndetësore.
- **Ashpërsia (nëse kryesore):** `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → **Medium (6.5)** (baza CVSS; por të dhëna shëndetësore — receta të të gjithë pacientëve — pra ndikim real i lartë)
- **Fix:** Kontroll pronësie në server (receta duhet t'i përkasë përdoruesit të sesionit).
- **Retest:** pas fix-it, `prescription/2` si customerA → **403/404**. 📸 para/pas
- **Shtojca (HTTP i maskuar):**
  ```
  GET /?rest_route=/lab/v1/prescription/2   Cookie: lab_uid=Mg%3D%3D
  → {"user_id":3,"text":"Rx #2 (customerB): Sertraline 50mg, 1x/**** ..."}
  ```
