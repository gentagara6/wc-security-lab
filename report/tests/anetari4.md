# Anëtari 4 — API + Config + Session · T4, T11, T12

---

## T4 — Mass assignment / Privilege escalation
- **OWASP / WSTG:** A08 (+ A01) / WSTG-BUSL-06
- **Hipoteza:** Një klient nuk duhet të ndryshojë rolin e vet/të tjetrit.
- **Endpoint:** `POST /?rest_route=/lab/v1/profile`
- **Ndryshimi:** login si customerA → `user_id=2&role=administrator`
- **Rezultati i pritur (i sigurt):** fusha `role` injorohet
- **Hapat në Burp (≥5):**
  1. Proxy: kap një `profile` normal (vetëm email). 
  2. Repeater: baseline, ndrysho email-in. 
  3. Repeater: shto `role=administrator`. 
  4. Verifikim: `GET /me` ose wp-admin → roli admin. 
  5. Shëno ndikimin (marrje kontrolli).
- **Rezultati aktual:** Serveri pranoi fushën `role` të dërguar nga klienti pa asnjë kontroll. Përgjigja: `{"ok":true,"user_id":2,"role":"administrator"}`. Verifikimi i mëpasshëm (`GET /lab/v1/login` për të njëjtin user) konfirmoi `"role":"admin"` në vend të `"customer"`.
- **Përfundimi:** **Vulnerable** — Mass Assignment që çon në Privilege Escalation. customerA (klient i zakonshëm, ID 2) u bë administrator thjesht duke shtuar `role=administrator` në body të kërkesës, pa pasur të drejtën për këtë.
- **Ashpërsia:** CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H → **High (8.8)**
- **Fix:** Mos prano `user_id`/`role` nga klienti; përditëso vetëm fushat e lejuara të vetë përdoruesit (allow-list).
- **Retest:** Pas rregullimit, i njëjti POST me `role=administrator` duhet të refuzohet ose fusha `role` të injorohet në heshtje, duke lënë rolin e përdoruesit të pandryshuar (`customer`).
- **Shtojca:** Pas testit, roli i customerA u kthye manualisht në `customer` (`user_id=2&role=customer`) për të ruajtur gjendjen fillestare të lab-it para testeve të tjera.

---

## T11 — Security misconfig / Info disclosure
- **OWASP / WSTG:** A05 / WSTG-CONF-05
- **Hipoteza:** Konfigurimi/versionet nuk duhet të rrjedhin.
- **Endpoint:** `GET /?rest_route=/lab/v1/debug`
- **Ndryshimi:** thirr endpoint-in; shqyrto edhe header-at e sigurisë te përgjigjet e tjera
- **Rezultati i pritur (i sigurt):** 403 / asnjë e dhënë e ndjeshme; header-at e pranishëm
- **Hapat në Burp (≥5):**
  1. Proxy: kap `debug`. *(screenshot)*
  2. Repeater: ridërgo, shih DB host/name, versionet, email admin. 
  3. Repeater: shqyrto header-at (mungon CSP/X-Frame-Options/HSTS?). 
  4. Shkakto një gabim; shih nëse rrjedh stack/teknologjia. 
  5. Shëno të dhënat e ekspozuara.
- **Rezultati aktual:** Endpoint-i u thirr pa pasur nevojë për asnjë autorizim special (vetëm i loguar si customerA, rol i zakonshëm) dhe ktheu: `{"php_version":"8.2.12","wp_version":"7.2","wc_version":"11.4.1","db_host":"127.0.0.1:3306","db_name":"wc_lab","abspath":"C:\\xampp\\htdocs\\wc-lab/","admin_email":"admin@wc-lab.test"}`. Header-at e sigurisë si CSP, X-Frame-Options dhe HSTS mungojnë në përgjigje.
- **Përfundimi:** **Vulnerable** — Security Misconfiguration / Information Disclosure. Endpoint-i ekspozon versione të sakta të software-it, vendndodhjen dhe emrin e bazës së të dhënave, rrugën absolute të serverit (abspath) dhe email-in e administratorit — informacion që lehtëson sulme të mëtejshme (p.sh. shfrytëzim i cenueshmërive të njohura për versionet e identifikuara).
- **Ashpërsia:** CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:L/I:N/A:N → **Medium (5.3)**
- **Fix:** Hiq endpoint-in `debug`; çaktivizo shfaqjen e gabimeve; shto header-at e sigurisë (CSP, X-Frame-Options, HSTS).
- **Retest:** Pas rregullimit, kërkesa e njëjtë `GET /lab/v1/debug` duhet të kthejë 404 (endpoint i hequr) ose 403 (akses i ndaluar), dhe të mos ekspozojë asnjë të dhënë konfigurimi.
- **Shtojca:** Të dhënat e ekspozuara (db_host, db_name, abspath) rrisin ndjeshëm rrezikun në kombinim me dobësi të tjera të gjetura në projekt (p.sh. SQL Injection), pasi i japin sulmuesit hartën e plotë të infrastrukturës.

---

## T12 — Session: cookie identiteti i falsifikueshëm ⭐ (zinxhiri Decoder)
- **OWASP / WSTG:** A07 (+ A01) / WSTG-SESS-02
- **Hipoteza:** Identiteti në cookie nuk duhet të jetë i falsifikueshëm.
- **Mekanizmi:** cookie `lab_uid` = Base64(user_id), `lab_role` = Base64(role)
- **Ndryshimi:** dekodo `lab_uid`, ndrysho ID-në (p.sh. në 1 = admin) ose `lab_role` në `admin`, riktheje
- **Rezultati i pritur (i sigurt):** cookie i nënshkruar; falsifikimi refuzohet
- **Hapat në Burp (≥5):**
  1. Proxy: login si customerA, kap cookie `lab_uid`/`lab_role`. 
  2. Decoder: dekodo `lab_uid` nga Base64 → "2". 
  3. Decoder: enkodo "1" (ose rol "admin") në Base64.
  4. Repeater: zëvendëso cookie-n, thirr `/me` ose `order/14`. 
  5. Konfirmo imitimin/escalation (pamja si admin/përdorues tjetër). 
- **Rezultati aktual:** Cookie `lab_uid=Mg==` u dekodua në Decoder duke dhënë vlerën `2` (ID-ja reale e customerA). Duke enkoduar `1` në Base64 u mor `MQ==`. Duke e zëvendësuar cookie-n me `lab_uid=MQ==` te një kërkesë `GET /lab/v1/me`, serveri ktheu `{"uid":1,"role":"guest","login":"admin","email":"admin@wc-lab.test"}` — pra identiteti i admin-it (login, email) u mor pa asnjë password apo kredencial, thjesht duke ndryshuar një numër të kodifikuar në Base64.
- **Përfundimi:** **Vulnerable** — Cookie identiteti i falsifikueshëm. Sesioni bazohet në Base64 të thjeshtë e të panënshkruar, çka lejon çdo klient të imitojë çdo përdorues tjetër (përfshirë administratorin) duke ndryshuar një vlerë lehtësisht të dekodueshme, pa pasur nevojë për autentikim real.
- **Ashpërsia:** CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:H/A:H → **Critical (9.8)** — gjetja më e rëndë e projektit.
- **Fix:** Përdor sesionet e vërteta të WP-së (cookie të nënshkruara) ose token të nënshkruar HMAC; kurrë mos beso identitet nga Base64 i thjeshtë.
- **Retest:** Pas rregullimit, i njëjti cookie i modifikuar (`lab_uid=MQ==` i falsifikuar) duhet të refuzohet (401/403), pasi nënshkrimi/HMAC-u nuk do të përputhet më me vlerën e ndryshuar.
- **Shtojca:** Kjo është gjetja më kritike e projektit (CVSS 9.8) sepse nuk kërkon asnjë kredencial — vetëm njohuri bazike të Base64 (publikisht i dokumentuar, jo enkriptim) mjafton për të marrë identitetin e administratorit.