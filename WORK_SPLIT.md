# Ndarja e punës — grup prej 4 (vetëm WooCommerce)

Parimi: secili anëtar e ngre **kopjen e vet** të lab-it (me `setup.ps1`) dhe merr **grupin e vet të dobësive** nga fillimi në fund. Kështu askush nuk varet nga puna/makina e tjetrit.

> barnatoretosi.com trajtohet **veçmas nga Genta** si studim rasti i një faqeje të sigurt (Shopify) për të cilën kemi marrë leje — nuk hyn në këtë ndarje.

## Tabela e ndarjes

| Anëtari | Dobësitë (nga VULN_LIST.md) | Kategoritë / OWASP | Modulet kryesore Burp |
|---------|------------------------------|--------------------|-----------------------|
| **Anëtari 1** | #1 IDOR porosi · #2 Broken access · #3 IDOR recetë | Authorization (A01) — **përfshirë testin e detyruar me 2 llogari** | Proxy → Repeater → Comparer → Autorize |
| **Anëtari 2** | #5 çmim · #6 sasi negative · #7 kupon | Business logic (A04) | Proxy → Repeater → Comparer → Intruder |
| **Anëtari 3** | #8 SQLi · #9 Stored XSS · #10 Reflected XSS | Input validation (A03) | Proxy → Repeater → Intruder |
| **Anëtari 4** | #4 mass assignment · #11 info disclosure · #12 cookie i falsifikueshëm | API (A08) + Config (A05) + Session (A07) | Proxy → Decoder → Repeater |

## Çfarë dorëzon secili anëtar për dobësitë e veta
Për **secilën** dobësi:
1. **Hipoteza** (shkruar para testit).
2. **Hapat në Burp** (≥5 hapa, secili me screenshot + shpjegim; parametri i ndryshuar i theksuar).
3. **Request/Response i papërpunuar** (HTTP), me të dhëna të ndjeshme të maskuara.
4. **Klasifikimi**: OWASP Top 10 + WSTG + ashpërsia.
5. **Fix** (sipas VULN_LIST.md) + **retest** në Repeater: e njëjta kërkesë para/pas, dy screenshot-e.
6. **Rreshtat e tabelës së testeve** sipas shabllonit të projektit.

## Gjetja kryesore (një për grup)
Zgjidhni **një** gjetje kryesore (rekomandim: **#3 IDOR te recetat** — të dhëna shëndetësore, ashpërsi e lartë) dhe jepini **vektorin e plotë CVSS v3.1** + skenarin e sulmit në dy fjali. Shembull vektori:
`CVSS:3.1/AV:N/AC:L/PR:L/UI:N/S:U/C:H/I:N/A:N` → High (7.1).

## Pjesët e përbashkëta (ndani ose caktoni një koordinator)
- Përmbledhja (summary) + përshkrimi i rrjedhës së biznesit + "si sillet normalisht".
- **Tabela e moduleve Burp** (Module | Purpose | Input from | Output to).
- Kufizimet, burimet (OWASP, WSTG, CVSS calculator), dhe bashkimi i raportit final.
- Seksioni i barnatores (Genta).

## Si të mos bllokoni njëri-tjetrin
1. Secili fix-on **vetëm** dobësitë e veta (fazë e pavarur).
2. Një **shabllon i përbashkët** raporti (të njëjtat kolona) → në fund bashkohen rreshtat pa konflikte.
3. Nëse përdorni një repo të përbashkët për raportin, secili shkruan në **skedarin/seksionin e vet** (p.sh. `tests/anetari1.md`) → pa konflikte merge.

> Jeni 3 ose 5 veta? Ribalanconi: bashkoni ose ndani një kolonë dobësish; testi i detyruar i autorizimit (#1–#3) i mbetet gjithmonë një personi.
