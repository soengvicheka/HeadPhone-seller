$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

Write-Host "Building frontend..."
& npm.cmd --prefix frontend run build
if ($LASTEXITCODE -ne 0) {
  throw "Frontend build failed with exit code $LASTEXITCODE."
}

Write-Host "Starting full app on http://localhost:3000 ..."
$server = Start-Process -PassThru -WindowStyle Normal -WorkingDirectory $root -FilePath "php" -ArgumentList @(
  "-S", "localhost:3000",
  "-t", "frontend/dist",
  "backend/public/index.php"
)

Write-Host ""
Write-Host "Frontend and backend started on one port."
Write-Host "Server PID: $($server.Id)"
Write-Host ""
Write-Host "Close the server window to stop it, or run:"
Write-Host "  Stop-Process -Id $($server.Id)"

