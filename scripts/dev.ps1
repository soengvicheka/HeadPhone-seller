$ErrorActionPreference = "Stop"

Write-Host "Starting backend on http://localhost:8000 ..."
$backend = Start-Process -PassThru -WindowStyle Normal -FilePath "php" -ArgumentList @(
  "-S", "localhost:8000",
  "-t", "backend/public"
)

Write-Host "Starting frontend on http://localhost:3000 ..."
$frontend = Start-Process -PassThru -WindowStyle Normal -FilePath "npm.cmd" -ArgumentList @(
  "--prefix", "frontend",
  "run", "dev"
)

Write-Host ""
Write-Host "Both processes started."
Write-Host "Backend PID:  $($backend.Id)"
Write-Host "Frontend PID: $($frontend.Id)"
Write-Host ""
Write-Host "Close the opened terminal windows to stop them, or run:"
Write-Host "  Stop-Process -Id $($backend.Id),$($frontend.Id)"

