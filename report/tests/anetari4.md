# Anëtari 4 — API + Config + Session · T4, T11, T12

---

## T4 — Mass assignment / Privilege escalation
- **OWASP / WSTG:** A08 (+ A01) / WSTG-BUSL-06
- **Hipoteza:** Një klient nuk duhet të ndryshojë rolin e vet/të tjetrit.
- **Endpoint:** `POST /?rest_route=/lab/v1/profile`
- **Ndryshimi:** login si customerA → `user_id=2&role=administrator`
- **Rezultati i pritur (i sigurt):** fusha `role` injorohet
- **Hapat në Burp (≥5):**
  1. Proxy: kap një `profile` normal (vetëm email). *(screenshot)*
  2. Repeater: baseline, ndrysho email-in. *(screenshot)*
  3. Repeater: shto `role=administrator`. *(screenshot)*
  4. Verifikim: `GET /me` ose wp-admin → roli admin. *(screenshot)*
  5. Shëno ndikimin (marrje kontrolli).
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Mos prano `user_id`/`role` nga klienti; përditëso vetëm fushat e lejuara të vetë përdoruesit (allow-list).
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T11 — Security misconfig / Info disclosure
- **OWASP / WSTG:** A05 / WSTG-CONF-05
- **Hipoteza:** Konfigurimi/versionet nuk duhet të rrjedhin.
- **Endpoint:** `GET /?rest_route=/lab/v1/debug`
- **Ndryshimi:** thirr endpoint-in; shqyrto edhe header-at e sigurisë te përgjigjet e tjera
- **Rezultati i pritur (i sigurt):** 403 / asnjë e dhënë e ndjeshme; header-at e pranishëm
- **Hapat në Burp (≥5):**
  1. Proxy: kap `debug`. *(screenshot)*
  2. Repeater: ridërgo, shih DB host/name, versionet, email admin. *(screenshot)*
  3. Repeater: shqyrto header-at (mungon CSP/X-Frame-Options/HSTS?). *(screenshot)*
  4. Shkakto një gabim; shih nëse rrjedh stack/teknologjia. *(screenshot)*
  5. Shëno të dhënat e ekspozuara.
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Hiq endpoint-in `debug`; çaktivizo shfaqjen e gabimeve; shto header-at e sigurisë.
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T12 — Session: cookie identiteti i falsifikueshëm ⭐ (zinxhiri Decoder)
- **OWASP / WSTG:** A07 (+ A01) / WSTG-SESS-02
- **Hipoteza:** Identiteti në cookie nuk duhet të jetë i falsifikueshëm.
- **Mekanizmi:** cookie `lab_uid` = Base64(user_id), `lab_role` = Base64(role)
- **Ndryshimi:** dekodo `lab_uid`, ndrysho ID-në (p.sh. në 1 = admin) ose `lab_role` në `admin`, riktheje
- **Rezultati i pritur (i sigurt):** cookie i nënshkruar; falsifikimi refuzohet
- **Hapat në Burp (≥5):**
  1. Proxy: login si customerA, kap cookie `lab_uid`/`lab_role`. *(screenshot)*
  2. Decoder: dekodo `lab_uid` nga Base64 → "2". *(screenshot)*
  3. Decoder: enkodo "1" (ose rol "admin") në Base64. *(screenshot)*
  4. Repeater: zëvendëso cookie-n, thirr `/me` ose `order/14`. *(screenshot)*
  5. Konfirmo imitimin/escalation (pamja si admin/përdorues tjetër). *(screenshot)*
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Përdor sesionet e vërteta të WP-së ose token të nënshkruar HMAC; kurrë mos beso Base64 të thjeshtë.
- **Retest:** [fill]
- **Shtojca:** [fill]
