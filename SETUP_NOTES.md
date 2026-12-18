# WooCommerce Lab — qasja & kontrolli

## URL
- Shop: **http://localhost:8080**
- Admin: **http://localhost:8080/wp-admin** (user: `admin` / pass: `Admin!2026`)
- My Account: http://localhost:8080/my-account/

## Llogaritë e testimit
| Roli | User | Password | Email | ID |
|------|------|----------|-------|----|
| Admin | `admin` | `Admin!2026` | admin@wc-lab.test | 1 |
| Klient A | `customerA` | `CustA!2026` | customera@wc-lab.test | 2 |
| Klient B | `customerB` | `CustB!2026` | customerb@wc-lab.test | 3 |

## Porositë ekzistuese (për testin IDOR)
- **Order 13** → customerA (Paracetamol, €3.50) · URL: `/my-account/view-order/13/`
- **Order 14** → customerB (Vitamin C, €8.00) · URL: `/my-account/view-order/14/`

## Produktet
- Paracetamol 500mg — €3.50 (ID 10)
- Vitamin C 1000mg — €8.00 (ID 11)
- Ibuprofen 400mg — €4.20 (ID 12)

## Baza e të dhënave
- MySQL 8.0 (shërbimi `MySQL80`) në `127.0.0.1:3306`
- DB: `wc_lab` · user: `wc_user` / `WcLab!2026`

## Stack
- WordPress 7.2 + WooCommerce 11.4 · PHP 8.2 (XAMPP) · dosja: `C:\xampp\htdocs\wc-lab`
- Serveri: PHP built-in server në portën 8080 me `router.php` (për permalinks)

## Si të nisësh/ndalësh serverin
Nisja (nga PowerShell):
```powershell
php -d error_reporting=0 -S 127.0.0.1:8080 -t C:\xampp\htdocs\wc-lab C:\xampp\htdocs\wc-lab\router.php
```
Ose në prapavijë (mban PID-in):
```powershell
$p = Start-Process php -ArgumentList '-d','error_reporting=0','-S','127.0.0.1:8080','-t','C:\xampp\htdocs\wc-lab','C:\xampp\htdocs\wc-lab\router.php' -WindowStyle Hidden -PassThru; $p.Id
```
Ndalja:
```powershell
Get-NetTCPConnection -State Listen -LocalPort 8080 | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }
```

> Shënim: serveri ndalet kur fiket kompjuteri — nise sërish me komandën e mësipërme.

## Nëse kërkesat "ngrijnë" (timeout)
php -S ka një fije të vetme; WP-Cron/Action Scheduler bën një kërkesë loopback që e bllokon. Zgjidhja (tashmë e vendosur nga setup.ps1):
```powershell
php "C:\xampp\htdocs\wc-lab\wp-cli.phar" --path="C:\xampp\htdocs\wc-lab" config set DISABLE_WP_CRON true --raw
```
Pastaj rinise serverin.

## Login nga shfletuesi (për Burp)
Login-i pranon edhe GET, pra mund të hysh duke vizituar:
```
http://localhost:8080/?rest_route=/lab/v1/login&username=customerA&password=CustA!2026
```
Kjo vendos cookie-t `lab_uid` dhe `lab_role`. (Vetë kjo — kredenciale në URL — është gjithashtu një e metë.)

## Burp Suite — konfigurim (e rëndësishme)
Lab-i përdor portin **8080**, kështu që Burp-i NUK mund ta ketë listener-in e vet po aty (përndryshe del "looping back" ose "Failed to connect").
1. Burp → **Proxy → Proxy settings → Proxy listeners** → **Edit** → ndrysho portin në **8081**.
2. Lidhu me lab-in gjithmonë me `127.0.0.1` / `localhost` (serveri dëgjon në IPv4). Nëse Burp thotë "Failed to connect to localhost:8080", sigurohu që serveri është nisur me `-S 127.0.0.1:8080` (jo `localhost`, që mund të lidhet vetëm në IPv6 `::1`).
3. Rihap shfletuesin e brendshëm (**Proxy → Open browser**) pas çdo ndryshimi të listener-it.
