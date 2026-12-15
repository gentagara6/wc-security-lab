# Barnatore Security Lab — Projekt 2 (Burp Suite)

Projekt studentor për lëndën **Siguria në Internet** — Universiteti i Prishtinës "Hasan Prishtina", FIEK.

## Çka është
Një dyqan **WooCommerce** (WordPress) me temë barnatoreje, i ndërtuar/zgjeruar me AI agent (Claude Code), ku dobësitë janë shtuar **qëllimisht** në një plugin për t'u konfirmuar me Burp Suite. Kjo i përgjigjet **Opsionit A** të projektit.

> ⚠️ **Vetëm për mësim/testim lokal.** Plugin-i `barnatore-lab-vuln` është i cenueshëm me qëllim. Mos e vendos kurrë në një faqe publike/prodhimi.

## Përmbajtja e repo-s
| Skedari | Çka është |
|---------|-----------|
| `barnatore-lab-vuln/` | Plugin-i i cenueshëm (12 dobësi të dokumentuara) |
| `setup.ps1` | Skript që ngre tërë lab-in në makinën tënde |
| `VULN_LIST.md` | Lista e dobësive (OWASP/WSTG, endpoint, Burp, fix) |
| `SETUP_NOTES.md` | URL, kredencialet, kontrolli i serverit |
| `WORK_SPLIT.md` | Ndarja e punës për grupin |
| `PROMPTS.md` | Prompt-et/vendimet e ndërtimit me Claude Code (kërkesë e Opsionit A) |

## Ngritja e shpejtë (secili anëtar)
1. Instalo **XAMPP** (Apache/PHP/MariaDB) ose ki PHP + MySQL/MariaDB.
2. Hap `setup.ps1`, rregullo bllokun **CONFIG** në krye (shtegu i klientit MySQL, kredencialet root).
3. Nise nga PowerShell:
   ```powershell
   powershell -ExecutionPolicy Bypass -File .\setup.ps1
   ```
4. Hap **http://localhost:8080**. Kredencialet dalin në fund të skriptit (dhe te `SETUP_NOTES.md`).

## Stack-u i testuar
WordPress 7.2 · WooCommerce 11.4 · PHP 8.2 · MySQL 8 / MariaDB 10.4

## Dëshmi (Opsioni A)
Kodi i plugin-it + `PROMPTS.md` janë dëshmia se app-i u ndërtua me AI agent dhe dobësitë u lanë me qëllim. Dobësitë e gjetura që nuk janë në `VULN_LIST.md` raportohen veçmas.
