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
  1. Proxy: kap kërkesën `order/13` (baseline). *(screenshot)*
  2. Repeater: ridërgo `order/13`, konfirmo të dhënat e A. *(screenshot)*
  3. Repeater: ndrysho në `order/14`, ridërgo; thekso parametrin. *(screenshot req+resp)*
  4. Comparer: krahaso përgjigjen e A me atë të ndryshuar; thekso ndryshimin. *(screenshot)*
  5. Vendim: nëse hapet porosia e B → **Vulnerable** (ndalu, masko të dhënat).
- **Rezultati aktual:** [fill]
- **Përfundimi:** [Vulnerable / Secure — nëse Secure, cili mekanizëm e ndaloi]
- **Ashpërsia:** [OWASP + CVSS nëse kryesore]
- **Fix:** Kontroll pronësie në server: krahaso `customer_id` të porosisë me përdoruesin e sesionit; përndryshe 403.
- **Retest:** [e njëjta kërkesë pas fix-it → pritet 403; screenshot para/pas]
- **Shtojca (HTTP i maskuar):** [request + response]

---

## T2 — Broken Access Control (veprim admini)
- **OWASP / WSTG:** A01 / WSTG-ATHZ-02
- **Hipoteza:** Një klient nuk duhet të ndryshojë statusin e një porosie (veprim admini).
- **Endpoint:** `POST /?rest_route=/lab/v1/order-status`
- **Ndryshimi:** login si customerA → body `id=14&status=completed`
- **Rezultati i pritur (i sigurt):** 403 / mohim
- **Hapat në Burp (≥5):**
  1. Proxy: kap një kërkesë të zakonshme si customerA. *(screenshot)*
  2. Repeater: ndërto kërkesën POST `order-status`. *(screenshot)*
  3. Repeater: dërgo `id=14&status=completed`. *(screenshot)*
  4. Verifikim: hap `order/14`, shih statusin e ndryshuar. *(screenshot)*
  5. (Opsionale) Autorize: ridërgo si customerA për të parë mungesën e kontrollit.
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Kërko aftësinë `manage_woocommerce` (`current_user_can`) para veprimit.
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T3 — IDOR te recetat (të dhëna shëndetësore) ⭐ kandidate për gjetje kryesore
- **OWASP / WSTG:** A01 / WSTG-ATHZ-04
- **Hipoteza:** Një klient nuk duhet të lexojë recetën e një klienti tjetër.
- **Endpoint:** `GET /?rest_route=/lab/v1/prescription/{id}`
- **Ndryshimi:** login si customerA → `prescription/1` (e vet) → `prescription/2` (e customerB)
- **Rezultati i pritur (i sigurt):** 403 / 404
- **Hapat në Burp (≥5):**
  1. Proxy: kap `prescription/1`. *(screenshot)*
  2. Repeater: ridërgo, konfirmo recetën e A. *(screenshot)*
  3. Repeater: ndrysho në `prescription/2`, ridërgo. *(screenshot)*
  4. Comparer: krahaso përgjigjet. *(screenshot)*
  5. Vendim: nëse hapet receta e B → **Vulnerable** (ndalu, masko barnat).
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia (nëse kryesore):** `CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → High (7.1)
- **Fix:** Kontroll pronësie në server (receta duhet t'i përkasë përdoruesit të sesionit).
- **Retest:** [fill]
- **Shtojca:** [fill]
