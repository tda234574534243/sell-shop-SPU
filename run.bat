@echo off
setlocal
cd /d "%~dp0"

where docker >nul 2>nul
if errorlevel 1 (
    echo ERROR: Docker is not installed or is not in PATH.
    goto failed
)

docker info >nul 2>nul
if errorlevel 1 (
    echo ERROR: Docker is not running. Start Docker Desktop and try again.
    goto failed
)

docker compose version >nul 2>nul
if errorlevel 1 (
    echo ERROR: Docker Compose is unavailable. Update Docker Desktop.
    goto failed
)

if not defined APP_PORT if exist ".env" (
    for /f "tokens=1,* delims==" %%A in ('findstr /B /C:"APP_PORT=" .env 2^>nul') do set "APP_PORT=%%B"
)
if not defined APP_PORT (
    for /f "tokens=2 delims=:" %%P in ('docker compose port app 80 2^>nul') do set "APP_PORT=%%P"
)
if not defined APP_PORT (
    for /f %%P in ('powershell -NoProfile -Command "$ports=8080..8090; foreach ($p in $ports) { if (-not (Get-NetTCPConnection -State Listen -LocalPort $p -ErrorAction SilentlyContinue)) { Write-Output $p; exit 0 } }; exit 1"') do set "APP_PORT=%%P"
)
set "CHATBOT_PORT=3000"
if not defined APP_PORT (
    echo ERROR: No free website port found between 8080 and 8090.
    goto failed
)

if not exist "chatbot_settings.json" (
    copy /Y "chatbot_settings.example.json" "chatbot_settings.json" >nul
    if errorlevel 1 (
        echo ERROR: Could not create chatbot_settings.json.
        goto failed
    )
)

echo Configuring local chatbot URLs for port %CHATBOT_PORT%.
powershell -NoProfile -Command "$settingsPath = Join-Path (Get-Location) 'chatbot_settings.json'; try { $settings = Get-Content -Raw -LiteralPath $settingsPath | ConvertFrom-Json -ErrorAction Stop } catch { Write-Error 'chatbot_settings.json is not valid JSON.'; exit 1 }; $chatUri = [Uri]$settings.chat_api_url; if ($chatUri.IsLoopback -and $chatUri.AbsolutePath -eq '/api/chat') { $settings.chat_api_url = 'http://localhost:%CHATBOT_PORT%/api/chat' }; $historyUri = [Uri]$settings.history_api_url; if ($historyUri.IsLoopback -and $historyUri.AbsolutePath -eq '/api/history') { $settings.history_api_url = 'http://localhost:%CHATBOT_PORT%/api/history' }; $json = $settings | ConvertTo-Json -Depth 10; Set-Content -LiteralPath $settingsPath -Value $json -Encoding ASCII"
if errorlevel 1 (
    echo ERROR: Could not configure local chatbot URLs.
    goto failed
)

echo Starting Sell-Shop-SPU containers. The first run downloads and builds images.
echo Chatbot port is fixed at 3000.
docker compose up --build --detach --wait --wait-timeout 180
if errorlevel 1 (
    echo ERROR: Startup failed. Recent container logs:
    docker compose logs --tail=80
    goto failed
)

echo.
echo Sell-Shop-SPU is ready:
echo   Website:  http://localhost:%APP_PORT%/sell-shop-SPU/
echo   Chatbot:  http://localhost:%CHATBOT_PORT%/
echo.
echo To stop the containers, run: docker compose down
docker compose ps
exit /b 0

:failed
echo.
pause
exit /b 1