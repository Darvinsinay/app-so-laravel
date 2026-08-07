Write-Host '=== VERIFICACION DE CONTENEDORES DOCKER ===' -ForegroundColor Green
wsl docker ps
Write-Host ''
Write-Host '=== ESTADISTICAS DE RECURSOS ===' -ForegroundColor Cyan
wsl docker stats --no-stream
