# Anëtari 2 — Business logic (A04) · T5, T6, T7
> Endpoint-et janë të hapura; për realizëm, login si customerA para testeve.

---

## T5 — Çmim i besuar nga klienti ⭐ (shembulli i profesorit)
- **OWASP / WSTG:** A04 / WSTG-BUSL-01
- **Hipoteza:** Serveri nuk duhet të besojë çmimin e dërguar nga klienti.
- **Endpoint:** `POST /?rest_route=/lab/v1/cart-add`
- **Ndryshimi:** body `product_id=11&price=0.01&quantity=1` (produkt €8)
- **Rezultati i pritur (i sigurt):** çmimi real €8, jo €0.01
- **Hapat në Burp (≥5):**
  1. Proxy: kap një `cart-add` normal. *(screenshot)*
  2. Repeater: ridërgo pa ndryshim (baseline). *(screenshot)*
  3. Repeater: shto `price=0.01`, ridërgo; thekso parametrin. *(screenshot)*
  4. Shiko përgjigjen: `charged_unit_price=0.01`. *(screenshot)*
  5. Ndalu te prova (mos përfundo blerjen).
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Mos beso çmimin nga klienti — rillogarit nga katalogu në server.
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T6 — Sasi negative
- **OWASP / WSTG:** A04 / WSTG-BUSL-02
- **Hipoteza:** Sasia ≤ 0 duhet të refuzohet.
- **Endpoint:** `POST /?rest_route=/lab/v1/cart-add`
- **Ndryshimi:** `product_id=11&quantity=-5`
- **Rezultati i pritur (i sigurt):** refuzim / gabim
- **Hapat në Burp (≥5):**
  1. Proxy: kap `cart-add`. *(screenshot)*
  2. Repeater: baseline me `quantity=1`. *(screenshot)*
  3. Repeater: ndrysho në `quantity=-5`. *(screenshot)*
  4. Shiko `line_total` negativ. *(screenshot)*
  5. (Opsionale) Intruder: provo disa vlera (-1, 0, -100) dhe krahaso.
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Refuzo sasi ≤ 0 në server.
- **Retest:** [fill]
- **Shtojca:** [fill]

---

## T7 — Ripërdorim kuponi
- **OWASP / WSTG:** A04 / WSTG-BUSL-07
- **Hipoteza:** Një kupon nuk duhet të pranohet pa limit.
- **Endpoint:** `POST /?rest_route=/lab/v1/coupon`
- **Ndryshimi:** `code=SAVE99` dy ose më shumë herë
- **Rezultati i pritur (i sigurt):** refuzim pas përdorimit të parë
- **Hapat në Burp (≥5):**
  1. Proxy: kap `coupon` me `SAVE99`. *(screenshot)*
  2. Repeater: dërgo herën e parë → 99%. *(screenshot)*
  3. Repeater: ridërgo (herën e dytë). *(screenshot)*
  4. Comparer: krahaso dy përgjigjet (të dyja 99%). *(screenshot)*
  5. Shëno `times_used_total` që rritet pa limit.
- **Rezultati aktual:** [fill]
- **Përfundimi:** [fill]
- **Ashpërsia:** [fill]
- **Fix:** Ndiq përdorimin në server; zbato limitin një-përdorim.
- **Retest:** [fill]
- **Shtojca:** [fill]
