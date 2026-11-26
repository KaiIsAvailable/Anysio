$ErrorActionPreference = 'Stop'
if (!(New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    throw 'Run this setup from an Administrator PowerShell window.'
}
$projectPath = Split-Path $PSScriptRoot -Parent
$apachePath = 'C:\xampp\apache'
$vhostsPath = Join-Path $apachePath 'conf\extra\httpd-vhosts.conf'
$certificatePath = Join-Path $apachePath 'conf\ssl.crt\anysio-mdns-local.pem'
$keyPath = Join-Path $apachePath 'conf\ssl.key\anysio-mdns-local-key.pem'
$nodePath = (Get-Command node.exe -ErrorAction Stop).Source
$mkcertPath = 'C:\tools\mkcert.exe.exe'
if (!(Test-Path -LiteralPath $mkcertPath)) { throw 'Install mkcert and its trusted local CA before running this setup.' }

# Keep the existing CA so phones that already trust it need no replacement CA.
& $mkcertPath -cert-file $certificatePath -key-file $keyPath anysio.local localhost 127.0.0.1 ::1
if ($LASTEXITCODE -ne 0) { throw 'Local certificate generation failed.' }

$originalConfig = [IO.File]::ReadAllText($vhostsPath)
$hostMatch = [regex]::Match($originalConfig, '(?s)<VirtualHost \*:443>.*?</VirtualHost>')
if (!$hostMatch.Success -or !$hostMatch.Value.Contains('dashboard/Anysio/public')) {
    throw 'The first HTTPS virtual host is not Anysio; inspect Apache configuration before continuing.'
}
$newHost = @'
<VirtualHost *:443>
    ServerName anysio.local
    DocumentRoot "C:/xampp/htdocs/dashboard/Anysio/public"
    RewriteEngine On
    RewriteCond %{HTTP_HOST} !^anysio\.local(?::443)?$ [NC]
    RewriteRule ^ https://anysio.local%{REQUEST_URI} [R=302,L,NE]
    <Directory "C:/xampp/htdocs/dashboard/Anysio/public">
        AllowOverride All
        Require all granted
    </Directory>
    SSLEngine on
    SSLCertificateFile "C:/xampp/apache/conf/ssl.crt/anysio-mdns-local.pem"
    SSLCertificateKeyFile "C:/xampp/apache/conf/ssl.key/anysio-mdns-local-key.pem"
    ErrorLog "logs/anysio-error.log"
    CustomLog "logs/anysio-access.log" common
</VirtualHost>
'@
$updatedConfig = $originalConfig.Substring(0, $hostMatch.Index) + $newHost + $originalConfig.Substring($hostMatch.Index + $hostMatch.Length)
$backupPath = "$vhostsPath.before-anysio-mdns"
if (!(Test-Path -LiteralPath $backupPath)) { [IO.File]::WriteAllText($backupPath, $originalConfig) }
[IO.File]::WriteAllText($vhostsPath, $updatedConfig)
& "$apachePath\bin\httpd.exe" -t
if ($LASTEXITCODE -ne 0) {
    [IO.File]::WriteAllText($vhostsPath, $originalConfig)
    throw 'Apache validation failed; the previous configuration was restored.'
}

# Windows may not resolve its own multicast advertisement; this entry is laptop-only.
$hostsPath = Join-Path $env:SystemRoot 'System32\drivers\etc\hosts'
$hostsContent = [IO.File]::ReadAllText($hostsPath)
if ($hostsContent -notmatch '(?im)^\s*127\.0\.0\.1\s+anysio\.local\s*(?:#.*)?$') {
    if ($hostsContent -match '(?im)^[^#\r\n]*\sanysio\.local(?:\s|$)') { throw 'An existing anysio.local hosts entry needs review.' }
    [IO.File]::AppendAllText($hostsPath, "`r`n127.0.0.1 anysio.local # Anysio local development`r`n")
}

$helperPath = Join-Path $PSScriptRoot 'local-mdns.mjs'
$logPath = Join-Path $projectPath 'storage\logs\local-mdns.log'
$launchCommand = "& '" + $nodePath.Replace("'", "''") + "' '" + $helperPath.Replace("'", "''") + "' >> '" + $logPath.Replace("'", "''") + "' 2>&1; exit `$LASTEXITCODE"
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -WindowStyle Hidden -Command "' + $launchCommand + '"') -WorkingDirectory $projectPath
$trigger = New-ScheduledTaskTrigger -AtLogOn -User ([Security.Principal.WindowsIdentity]::GetCurrent().Name)
$settings = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
Register-ScheduledTask -TaskName 'Anysio local discovery' -Action $action -Trigger $trigger -Settings $settings -Description 'Advertises anysio.local on Wi-Fi for local Anysio phone access.' -Force | Out-Null
Start-ScheduledTask -TaskName 'Anysio local discovery'
Write-Output 'Configured Apache, local certificate, laptop hostname and discovery startup task. Restart Apache in XAMPP, then open https://anysio.local/login.'
