$ErrorActionPreference = 'Stop'
$dir = Join-Path $env:LOCALAPPDATA 'web_shop\mailpit-1.35.1'
$exe = Join-Path $dir 'mailpit.exe'
if (!(Test-Path -LiteralPath $exe)) {
    throw "Mailpit not found at $exe"
}
if (!(Get-Process mailpit -ErrorAction SilentlyContinue | Where-Object Path -eq $exe)) {
    Start-Process -FilePath $exe -WorkingDirectory $dir -ArgumentList '--listen 127.0.0.1:8025 --smtp 127.0.0.1:1025 --disable-version-check' -WindowStyle Hidden
    Start-Sleep -Seconds 2
}
Invoke-RestMethod http://127.0.0.1:8025/api/v1/messages | Out-Null
Write-Output 'Mailpit: http://127.0.0.1:8025/'
