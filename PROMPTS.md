# Prompt-et & vendimet e ndërtimit (Opsioni A)

Ky skedar dokumenton se si u ndërtua lab-i me AI agent (**Claude Code**), si dëshmi për Opsionin A. Më poshtë janë hapat/kërkesat kryesore, të përmbledhura.

## 1. Zgjedhja e objektivit
- Kërkesë: analizë e kërkesave të projektit dhe plan testimi me Burp.
- Vendim: pas shqyrtimit të opsioneve, u zgjodh **objektiv self-hosted** (Opsioni A/B) për gjetje të garantuara + të gjitha modulet, me barnatoretosi.com si studim rasti real.

## 2. Ngritja e stack-ut
- Kërkesë: "Ngrite një dyqan WooCommerce lokal si objektiv testimi."
- Hapat që kreu agjenti:
  - Kontrolli i mjedisit (Docker/virtualizim mungonin → u përdor XAMPP ekzistues me PHP 8.2 + MySQL 8).
  - Krijimi i bazës `wc_lab` + user `wc_user`.
  - Shkarkimi i WordPress + WP-CLI; `wp core install`.
  - Instalimi/konfigurimi i WooCommerce; produkte barnatoreje; admin + customerA + customerB; nga një porosi për secilin.
  - Server PHP në portën 8080 me `router.php` (permalinks).

## 3. Shtimi i dobësive (zemra e Opsionit A)
- Kërkesë: "Shto dobësi me qëllim (≥10, nga disa kategori), secila e demonstrueshme me Burp."
- Rezultat: plugin-i `barnatore-lab-vuln` me **12 dobësi** nga 6 kategori (shih `VULN_LIST.md`):
  - IDOR (porosi, recetë), broken access control, mass assignment/priv-esc,
  - business logic (çmim, sasi, kupon), SQLi, stored/reflected XSS,
  - info disclosure, dhe cookie identiteti i falsifikueshëm (Base64).
- Secila dobësi është e shënuar në kod me koment `VULN #N` + kategoria/OWASP.

## 4. Verifikimi
- Agjenti konfirmoi live: IDOR (customerA lexoi porosinë/recetën e customerB), SQLi (`' OR '1'='1`), reflected XSS, info disclosure.

## Shënim
Prompt-et e plota (biseda) ruhen si pjesë e dëshmisë. Ky skedar është përmbledhje e synimeve/vendimeve, jo transkript fjalë-për-fjalë.
