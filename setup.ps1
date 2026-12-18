<#
  setup.ps1 — Ngre tërë Barnatore Security Lab (WordPress + WooCommerce + plugin-i i cenueshëm).
  Secili anëtar e nis në makinën e vet. Rregullo bllokun CONFIG më poshtë sipas mjedisit tënd.

  Nisja:  powershell -ExecutionPolicy Bypass -File .\setup.ps1
  Vetëm për mësim/testim lokal.
#>

# ====================== CONFIG (rregulloje sipas makinës tënde) ======================
$Port      = 8080
$SiteDir   = "C:\xampp\htdocs\wc-lab"          # ku instalohet WordPress
$SiteUrl   = "http://localhost:$Port"

# Klienti MySQL/MariaDB dhe kredencialet root (për të krijuar bazën):
# - XAMPP MariaDB:  "C:\xampp\mysql\bin\mysql.exe"  root pa fjalëkalim ($RootPass = "")
# - MySQL 8:        "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe"
$MysqlExe  = "C:\xampp\mysql\bin\mysql.exe"
$RootUser  = "root"
$RootPass  = ""                                 # bosh nëse s'ka fjalëkalim

# Baza e aplikacionit:
$DbName    = "wc_lab"
$DbUser    = "wc_user"
$DbPass    = "WcLab!2026"
$DbHost    = "127.0.0.1:3306"

# Kredencialet e aplikacionit:
$AdminUser = "admin";     $AdminPass = "Admin!2026";  $AdminEmail = "admin@wc-lab.test"
$CustAUser = "customerA"; $CustAPass = "CustA!2026"
$CustBUser = "customerB"; $CustBPass = "CustB!2026"
# =====================================================================================

$ErrorActionPreference = "Stop"
$ScriptRoot = $PSScriptRoot
$Tmp = Join-Path $env:TEMP "wc-lab-setup"
New-Item -ItemType Directory -Force -Path $Tmp, $SiteDir | Out-Null

function Invoke-Mysql([string]$sql) {
    if ($RootPass -eq "") { $sql | & $MysqlExe -u $RootUser }
    else { $sql | & $MysqlExe -u $RootUser "-p$RootPass" }
}
function wp { php "$SiteDir\wp-cli.phar" --path="$SiteDir" @args }

Write-Host "[1/8] Krijimi i bazes..." -ForegroundColor Cyan
Invoke-Mysql @"
CREATE DATABASE IF NOT EXISTS $DbName CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DbUser'@'localhost' IDENTIFIED WITH mysql_native_password BY '$DbPass';
CREATE USER IF NOT EXISTS '$DbUser'@'127.0.0.1' IDENTIFIED WITH mysql_native_password BY '$DbPass';
GRANT ALL PRIVILEGES ON $DbName.* TO '$DbUser'@'localhost';
GRANT ALL PRIVILEGES ON $DbName.* TO '$DbUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@

Write-Host "[2/8] Shkarkimi i WordPress + WP-CLI..." -ForegroundColor Cyan
if (-not (Test-Path "$SiteDir\wp-load.php")) {
    Invoke-WebRequest "https://wordpress.org/latest.zip" -OutFile "$Tmp\wordpress.zip" -UseBasicParsing
    Expand-Archive "$Tmp\wordpress.zip" -DestinationPath $Tmp -Force
    Copy-Item "$Tmp\wordpress\*" $SiteDir -Recurse -Force
}
if (-not (Test-Path "$SiteDir\wp-cli.phar")) {
    Invoke-WebRequest "https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar" -OutFile "$SiteDir\wp-cli.phar" -UseBasicParsing
}

Write-Host "[3/8] Konfigurimi & instalimi i WordPress..." -ForegroundColor Cyan
wp config create --dbname=$DbName --dbuser=$DbUser --dbpass=$DbPass --dbhost="$DbHost" --dbcharset=utf8mb4 --force
wp core install --url="$SiteUrl" --title="Barnatore Lab Shop" --admin_user=$AdminUser --admin_password=$AdminPass --admin_email=$AdminEmail --skip-email
wp config set DISABLE_WP_CRON true --raw   # shmang bllokimin loopback te php -S (serveri me nje fije)

Write-Host "[4/8] Instalimi i WooCommerce..." -ForegroundColor Cyan
if (-not (Test-Path "$SiteDir\wp-content\plugins\woocommerce\woocommerce.php")) {
    Invoke-WebRequest "https://downloads.wordpress.org/plugin/woocommerce.zip" -OutFile "$Tmp\woocommerce.zip" -UseBasicParsing
    Expand-Archive "$Tmp\woocommerce.zip" -DestinationPath "$SiteDir\wp-content\plugins" -Force
}
wp plugin activate woocommerce
wp wc tool run install_pages --user=$AdminUser
wp option update woocommerce_default_country "XK"  | Out-Null
wp option update woocommerce_currency "EUR"         | Out-Null
wp option update woocommerce_enable_myaccount_registration "yes" | Out-Null
wp option update woocommerce_enable_guest_checkout "yes"         | Out-Null
wp option update woocommerce_calc_taxes "no"        | Out-Null
wp rewrite structure '/%postname%/' --hard

Write-Host "[5/8] Produkte, kliente, porosi..." -ForegroundColor Cyan
$pA = (wp wc product create --name="Paracetamol 500mg" --type=simple --regular_price="3.50" --sku="MED-PARA-500" --user=$AdminUser --porcelain) | Select-Object -Last 1
$pB = (wp wc product create --name="Vitamin C 1000mg" --type=simple --regular_price="8.00" --sku="MED-VITC-1000" --user=$AdminUser --porcelain) | Select-Object -Last 1
wp wc product create --name="Ibuprofen 400mg" --type=simple --regular_price="4.20" --sku="MED-IBU-400" --user=$AdminUser --porcelain | Out-Null
wp user create $CustAUser "$CustAUser@wc-lab.test" --role=customer --user_pass=$CustAPass | Out-Null
wp user create $CustBUser "$CustBUser@wc-lab.test" --role=customer --user_pass=$CustBPass | Out-Null
$orderPhp = @"
<?php
foreach ([2=>$pA, 3=>$pB] as `$cid=>`$pid) {
    `$o = wc_create_order(['customer_id'=>`$cid]);
    `$o->add_product(wc_get_product(`$pid), 1);
    `$o->set_address(['first_name'=>'Test','last_name'=>'User'.`$cid,'email'=>'cust'.`$cid.'@wc-lab.test','city'=>'Prishtine','country'=>'XK'], 'billing');
    `$o->calculate_totals(); `$o->update_status('processing');
    WP_CLI::log('Order '.`$o->get_id().' -> customer '.`$cid);
}
"@
Set-Content "$Tmp\orders.php" $orderPhp -Encoding UTF8
wp eval-file "$Tmp\orders.php"

Write-Host "[6/8] Plugin-i i cenueshem..." -ForegroundColor Cyan
Copy-Item "$ScriptRoot\barnatore-lab-vuln" "$SiteDir\wp-content\plugins\" -Recurse -Force
wp plugin activate barnatore-lab-vuln

Write-Host "[7/8] Router per serverin..." -ForegroundColor Cyan
$router = @'
<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$root = __DIR__;
if ($uri !== '/') {
    $full = realpath($root . $uri);
    if ($full !== false && strpos($full, $root) === 0) {
        if (is_file($full)) { return false; }
        if (is_dir($full) && is_file($full . DIRECTORY_SEPARATOR . 'index.php')) {
            $_SERVER['SCRIPT_NAME'] = rtrim($uri, '/') . '/index.php';
            require $full . DIRECTORY_SEPARATOR . 'index.php'; return true;
        }
    }
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';
'@
Set-Content "$SiteDir\router.php" $router -Encoding UTF8

Write-Host "[8/8] Nisja e serverit ne porten $Port..." -ForegroundColor Cyan
Get-NetTCPConnection -State Listen -LocalPort $Port -ErrorAction SilentlyContinue | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
Start-Process php -ArgumentList '-d','error_reporting=0','-S',"localhost:$Port",'-t',$SiteDir,"$SiteDir\router.php" -WindowStyle Hidden | Out-Null

Write-Host ""
Write-Host "GATI!  $SiteUrl" -ForegroundColor Green
Write-Host "Admin:     $AdminUser / $AdminPass  ($SiteUrl/wp-admin)"
Write-Host "Klient A:  $CustAUser / $CustAPass"
Write-Host "Klient B:  $CustBUser / $CustBPass"
Write-Host "Shih VULN_LIST.md per dobesite dhe endpoint-et."
