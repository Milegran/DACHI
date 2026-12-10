# ============================================================================
# DACHI - HTTPS local con TLS 1.2/1.3 en XAMPP (Apache 2.4 + OpenSSL 3)
#
# Que hace (pide confirmacion antes de cada cambio del sistema):
#   1. Respaldo de C:\xampp\apache\conf\extra\httpd-ssl.conf
#   2. Genera un certificado RSA-2048/SHA-256 para localhost con SAN
#      (localhost, 127.0.0.1, ::1). El de fabrica de XAMPP es rechazado por
#      los navegadores modernos (ERR_CERT_INVALID).
#   3. Endurece TLS: solo TLS 1.2 y 1.3, cifrados AEAD con secreto perfecto
#      hacia adelante, sin tickets de sesion.
#   4. (Opcional) Confia el certificado en el almacen del USUARIO actual.
#   5. (Opcional) Activa en DACHI la redireccion HTTP -> HTTPS (.htaccess).
#
# Ejecutar en PowerShell:  powershell -ExecutionPolicy Bypass -File docs\https\configurar_https_local.ps1
# Despues: reiniciar Apache desde el panel de XAMPP.
# ============================================================================
$ErrorActionPreference = 'Stop'
$xampp   = 'C:\xampp'
$apache  = Join-Path $xampp 'apache'
$openssl = Join-Path $apache 'bin\openssl.exe'
$sslConf = Join-Path $apache 'conf\extra\httpd-ssl.conf'
$crt     = Join-Path $apache 'conf\ssl.crt\dachi-localhost.crt'
$key     = Join-Path $apache 'conf\ssl.key\dachi-localhost.key'
$proyecto = Split-Path (Split-Path $PSScriptRoot -Parent) -Parent

function Confirmar([string]$pregunta) {
    return (Read-Host "$pregunta [s/N]") -match '^(s|si|y|yes)$'
}

if (-not (Test-Path $openssl)) { throw "No se encontro $openssl" }

# 1. Respaldo
$respaldo = "$sslConf.bak-" + (Get-Date -Format 'yyyyMMdd-HHmmss')
Copy-Item $sslConf $respaldo
Write-Host "Respaldo creado: $respaldo"

# 2. Certificado
if (Confirmar 'Generar certificado nuevo para localhost') {
    $cnf = Join-Path $env:TEMP 'dachi-openssl.cnf'
    @"
[req]
distinguished_name = dn
x509_extensions = v3
prompt = no
[dn]
CN = localhost
O = DACHI (desarrollo)
[v3]
subjectAltName = DNS:localhost,IP:127.0.0.1,IP:::1
basicConstraints = critical,CA:FALSE
keyUsage = critical,digitalSignature,keyEncipherment
extendedKeyUsage = serverAuth
"@ | Set-Content -Path $cnf -Encoding ascii
    & $openssl req -x509 -newkey rsa:2048 -sha256 -days 825 -nodes -keyout $key -out $crt -config $cnf
    Remove-Item $cnf
    Write-Host "Certificado: $crt"
}

# 3. TLS endurecido
if (Confirmar 'Aplicar TLS 1.2/1.3 y el nuevo certificado en httpd-ssl.conf') {
    $c = Get-Content $sslConf -Raw
    $c = $c -replace '(?m)^\s*SSLProtocol .*$', 'SSLProtocol -all +TLSv1.2 +TLSv1.3'
    $c = $c -replace '(?m)^\s*SSLCipherSuite .*$', 'SSLCipherSuite ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384:ECDHE-ECDSA-CHACHA20-POLY1305:ECDHE-RSA-CHACHA20-POLY1305:ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256'
    $c = $c -replace '(?m)^\s*SSLCertificateFile .*$', 'SSLCertificateFile "conf/ssl.crt/dachi-localhost.crt"'
    $c = $c -replace '(?m)^\s*SSLCertificateKeyFile .*$', 'SSLCertificateKeyFile "conf/ssl.key/dachi-localhost.key"'
    if ($c -notmatch '(?m)^\s*SSLSessionTickets') { $c = $c -replace '(?m)^(\s*SSLHonorCipherOrder .*)$', "`$1`r`nSSLSessionTickets off" }
    Set-Content -Path $sslConf -Value $c -Encoding ascii
    & (Join-Path $apache 'bin\httpd.exe') -t
    Write-Host 'Configuracion aplicada. Reinicia Apache desde el panel de XAMPP.'
}

# 4. Confianza (solo usuario actual, reversible desde certmgr.msc)
if ((Test-Path $crt) -and (Confirmar 'Confiar este certificado en tu usuario de Windows (navegador sin advertencias)')) {
    Import-Certificate -FilePath $crt -CertStoreLocation Cert:\CurrentUser\Root | Out-Null
    Write-Host 'Certificado confiado en Cert:\CurrentUser\Root'
}

# 5. Redireccion HTTP -> HTTPS dentro de DACHI
$htaccess = Join-Path $proyecto '.htaccess'
if (Confirmar 'Forzar HTTPS en DACHI tambien en localhost') {
    $bloque = "`r`n# DACHI - HTTPS forzado (agregado por configurar_https_local.ps1)`r`nSetEnv DACHI_HTTPS_FORCE 1`r`nSetEnv DACHI_HTTPS_FORCE_LOCAL 1`r`n"
    if ((Get-Content $htaccess -Raw) -notmatch 'DACHI_HTTPS_FORCE_LOCAL') {
        Add-Content -Path $htaccess -Value $bloque -Encoding ascii
    }
    Write-Host 'Listo: DACHI redirige a https:// y envia HSTS.'
}
