$response = Invoke-WebRequest -Uri http://127.0.0.1:8000 -UseBasicParsing

Write-Host "=== Frontend Verification ===" -ForegroundColor Cyan
Write-Host ""
Write-Host "HTTP Status:" $response.StatusCode -ForegroundColor Green
Write-Host "Content Length:" $response.Content.Length -ForegroundColor Green
Write-Host ""

$hasAppDiv = $response.Content -match 'id="app"'
$hasViteClient = $response.Content -match '@vite/client'
$hasAppJs = $response.Content -match 'app\.js'
$hasAppCss = $response.Content -match 'app\.css'

Write-Host "Has app div:" $hasAppDiv -ForegroundColor $(if($hasAppDiv){"Green"}else{"Red"})
Write-Host "Has Vite client:" $hasViteClient -ForegroundColor $(if($hasViteClient){"Green"}else{"Red"})
Write-Host "Has app.js:" $hasAppJs -ForegroundColor $(if($hasAppJs){"Green"}else{"Red"})
Write-Host "Has app.css:" $hasAppCss -ForegroundColor $(if($hasAppCss){"Green"}else{"Red"})
Write-Host ""

if ($hasAppDiv -and $hasViteClient -and $hasAppJs -and $hasAppCss) {
    Write-Host "All checks passed! Frontend is properly configured." -ForegroundColor Green
} else {
    Write-Host "Some checks failed. Review the output above." -ForegroundColor Red
}

Write-Host ""
Write-Host "Testing Vite dev server assets..." -ForegroundColor Cyan

try {
    $viteJs = Invoke-WebRequest -Uri "http://127.0.0.1:5173/resources/js/app.js" -UseBasicParsing
    Write-Host "app.js loads from Vite (Status:" $viteJs.StatusCode ")" -ForegroundColor Green
} catch {
    Write-Host "app.js failed to load from Vite" -ForegroundColor Red
}

try {
    $viteCss = Invoke-WebRequest -Uri "http://127.0.0.1:5173/resources/css/app.css" -UseBasicParsing
    Write-Host "app.css loads from Vite (Status:" $viteCss.StatusCode ")" -ForegroundColor Green
} catch {
    Write-Host "app.css failed to load from Vite" -ForegroundColor Red
}

Write-Host ""
Write-Host "=== Verification Complete ===" -ForegroundColor Cyan
