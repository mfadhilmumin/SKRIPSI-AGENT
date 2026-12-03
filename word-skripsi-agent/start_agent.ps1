param(
    [switch]$SkipWord
)

$ErrorActionPreference = "Stop"
$BackendPort = 8000
$AddinPort = 5173
$root = $PSScriptRoot
$backendDir = Join-Path $root "backend"
$addinDir = Join-Path $root "word-addin"
$venvPython = Join-Path $backendDir ".venv\Scripts\python.exe"
$manifest = Join-Path $addinDir "manifest.xml"
$logDir = Join-Path $root "logs"
New-Item -ItemType Directory -Force -Path $logDir | Out-Null
$backendProcess = $null
$addinProcess = $null

function Assert-ExitCode([string]$Step) {
    if ($LASTEXITCODE -ne 0) {
        throw "$Step gagal dengan exit code $LASTEXITCODE."
    }
}

function Test-HttpEndpoint([string]$Url) {
    try {
        $null = Invoke-RestMethod -Uri $Url -TimeoutSec 3
        return $true
    } catch {
        return $false
    }
}

function Wait-ForEndpoint([string]$Url, [int]$TimeoutSeconds, [string]$ServiceName) {
    $deadline = (Get-Date).AddSeconds($TimeoutSeconds)
    while ((Get-Date) -lt $deadline) {
        if (Test-HttpEndpoint $Url) {
            return
        }
        Start-Sleep -Seconds 1
    }
    throw "$ServiceName tidak merespons di $Url dalam $TimeoutSeconds detik."
}

try {
    Write-Host "== Word Skripsi Agent: memeriksa sumber dan dependensi ==" -ForegroundColor Cyan

    $factsPath = Join-Path $root "data_referensi\fakta_penelitian.md"
    $guidePath = Join-Path $root "data_referensi\pedoman_skripsi.pdf"
    if (-not (Test-Path -LiteralPath $factsPath -PathType Leaf)) {
        throw "Sumber fakta tidak ditemukan: $factsPath"
    }
    $factsText = [System.IO.File]::ReadAllText($factsPath, [System.Text.Encoding]::UTF8)
    if ([string]::IsNullOrWhiteSpace($factsText)) {
        throw "fakta_penelitian.md kosong atau tidak terbaca sebagai UTF-8."
    }
    Write-Host "fakta_penelitian.md terbaca UTF-8 ($($factsText.Length) karakter)."
    if (-not (Test-Path -LiteralPath $guidePath -PathType Leaf)) {
        Write-Warning "pedoman_skripsi.pdf belum tersedia. Pemeriksaan aturan kampus akan melaporkannya; margin/font tidak dapat diverifikasi."
    } elseif ((Get-Item -LiteralPath $guidePath).Length -eq 0) {
        throw "pedoman_skripsi.pdf ada tetapi kosong."
    } else {
        Write-Host "pedoman_skripsi.pdf ditemukan; loader akan memeriksa teks yang dapat diekstrak."
    }

    $pyLauncher = Get-Command py -ErrorAction SilentlyContinue
    $pythonCommand = Get-Command python -ErrorAction SilentlyContinue
    if (-not (Test-Path -LiteralPath $venvPython)) {
        if ($pyLauncher) {
            & $pyLauncher.Source -3 -m venv $venvPython | Out-Host
        } elseif ($pythonCommand) {
            & $pythonCommand.Source -m venv $venvPython | Out-Host
        } else {
            throw "Python tidak ditemukan. Instal Python 3.10+ dan aktifkan Python Launcher."
        }
        Assert-ExitCode "Pembuatan virtual environment Python"
    }

    Write-Host "Memastikan dependensi backend terpasang..."
    & $venvPython -m pip install -r (Join-Path $backendDir "requirements.txt")
    Assert-ExitCode "Instalasi dependensi Python"
    & $venvPython -c "import sys; sys.path.insert(0, r'$backendDir'); import grounding_loader; source = grounding_loader.load_grounding(); print('Loader OK: fakta={} karakter, pedoman={} karakter'.format(len(source.facts), len(source.guideline))); print('Peringatan sumber: {}'.format('; '.join(source.warnings) if source.warnings else 'tidak ada'))"
    Assert-ExitCode "Pemeriksaan grounding_loader"

    $npm = Get-Command npm.cmd -ErrorAction SilentlyContinue
    if (-not $npm) {
        throw "npm.cmd tidak ditemukan. Instal Node.js 20+."
    }
    Write-Host "Memastikan dependensi Word Add-in terpasang..."
    $packageFile = Join-Path $addinDir "package.json"
    $lockFile = Join-Path $addinDir "package-lock.json"
    $installedLock = Join-Path $addinDir "node_modules\.package-lock.json"
    $requiredNodeModules = @(
        (Join-Path $addinDir "node_modules\.bin\vite.cmd"),
        (Join-Path $addinDir "node_modules\office-addin-debugging\package.json"),
        (Join-Path $addinDir "node_modules\office-addin-dev-certs\package.json")
    )
    $dependenciesReady = $true
    foreach ($requiredPath in $requiredNodeModules) {
        if (-not (Test-Path -LiteralPath $requiredPath -PathType Leaf)) {
            $dependenciesReady = $false
        }
    }
    if (-not (Test-Path -LiteralPath $installedLock -PathType Leaf) -or
        ((Test-Path -LiteralPath $packageFile -PathType Leaf) -and
            (Get-Item -LiteralPath $packageFile).LastWriteTimeUtc -gt
            (Get-Item -LiteralPath $installedLock -ErrorAction SilentlyContinue).LastWriteTimeUtc)) {
        $dependenciesReady = $false
    }
    if (-not $dependenciesReady) {
        Push-Location $addinDir
        try {
            if (Test-Path -LiteralPath $lockFile -PathType Leaf) {
                & $npm.Source ci
            } else {
                & $npm.Source install
            }
            Assert-ExitCode "Instalasi dependensi Node.js"
        } finally {
            Pop-Location
        }
    } else {
        Write-Host "Dependensi Node.js sudah sesuai package-lock.json."
    }

    Write-Host "Memasang dan memverifikasi sertifikat HTTPS localhost Office Add-in..."
    Push-Location $addinDir
    try {
        & $npm.Source exec -- office-addin-dev-certs install
        Assert-ExitCode "Instalasi sertifikat Office Add-in"
        & $npm.Source exec -- office-addin-dev-certs verify
        Assert-ExitCode "Verifikasi kepercayaan sertifikat Office Add-in"
    } finally {
        Pop-Location
    }

    $backendUrl = "http://127.0.0.1:$BackendPort"
    $backendAlreadyRunning = Test-HttpEndpoint "$backendUrl/health"
    if ($backendAlreadyRunning) {
        $backendHealth = Invoke-RestMethod -Uri "$backendUrl/health" -TimeoutSec 3
        if ($backendHealth.provider -notin @("Google Gemini", "9Router Proxy")) {
            throw "Backend pada port $BackendPort bukan versi Dual-Mode (9Router / Gemini) terbaru. Hentikan proses backend lama lalu jalankan ulang start_agent.ps1."
        }
        Write-Host "Backend AI ($($backendHealth.provider) / $($backendHealth.model)) yang merespons sudah berjalan; menggunakan proses tersebut."
    } else {
        $backendProcess = Start-Process -FilePath $venvPython `
            -ArgumentList @("-m", "uvicorn", "main:app", "--reload", "--host", "127.0.0.1", "--port", "$BackendPort") `
            -WorkingDirectory $backendDir -PassThru -WindowStyle Hidden `
            -RedirectStandardOutput (Join-Path $logDir "backend.stdout.log") `
            -RedirectStandardError (Join-Path $logDir "backend.stderr.log")
    }
    Wait-ForEndpoint "$backendUrl/health" 45 "Backend FastAPI"

    $addinUrl = "https://localhost:$AddinPort"
    if (-not (Test-HttpEndpoint "$addinUrl/")) {
        $addinProcess = Start-Process -FilePath $npm.Source `
            -ArgumentList @("run", "dev", "--", "--host", "localhost", "--port", "$AddinPort") `
            -WorkingDirectory $addinDir -PassThru -WindowStyle Hidden `
            -RedirectStandardOutput (Join-Path $logDir "addin.stdout.log") `
            -RedirectStandardError (Join-Path $logDir "addin.stderr.log")
    } else {
        Write-Host "Add-in HTTPS server yang merespons sudah berjalan; menggunakan proses tersebut."
    }
    Wait-ForEndpoint "$addinUrl/" 60 "Word Add-in HTTPS"

    Write-Host "== Uji end-to-end /chat sebelum membuka Word ==" -ForegroundColor Cyan
    $testPrompt = "Cek aturan margin dan font dari pedoman_skripsi.pdf serta cari 2 jurnal asli tentang KPR FLPP atau sistem informasi perumahan"
    $payload = @{ pesan = $testPrompt } | ConvertTo-Json -Depth 5
    $chatResult = Invoke-RestMethod -Uri "$backendUrl/chat" -Method Post `
        -ContentType "application/json; charset=utf-8" -Body ([System.Text.Encoding]::UTF8.GetBytes($payload)) `
        -TimeoutSec 120
    $chatJson = $chatResult | ConvertTo-Json -Depth 12
    Write-Host $chatJson
    $chatResult | ConvertTo-Json -Depth 12 | Set-Content -LiteralPath (Join-Path $logDir "chat-smoke-test.json") -Encoding UTF8

    if ($chatResult.peringatan -contains "PDF pedoman_skripsi.pdf belum tersedia; aturan kampus tidak dapat dikutip atau diverifikasi.") {
        Write-Warning "Uji selesai tanpa error, tetapi aturan margin/font tidak dapat diverifikasi sampai PDF pedoman asli ditambahkan."
    }
    if (-not $chatResult.daftar_sumber_terverifikasi -or $chatResult.daftar_sumber_terverifikasi.Count -lt 2) {
        Write-Warning "Pencarian API tidak mengembalikan dua artikel DOI. Periksa provider_errors pada respons di atas."
    }

    if (-not $SkipWord) {
        Write-Host "== Sideload ke Microsoft Word desktop ==" -ForegroundColor Cyan
        Push-Location $addinDir
        try {
            $sideloadOutput = & $npm.Source exec -- office-addin-debugging start $manifest desktop 2>&1
            $sideloadOutput | Out-Host
            Assert-ExitCode "Sideload add-in ke Microsoft Word"
            if (($sideloadOutput -join "`n") -match "Unable to start debugging|Unable to sideload|manifest does not support any Office apps") {
                throw "CLI melaporkan kegagalan sideload meskipun exit code berhasil."
            }
        } finally {
            Pop-Location
        }
    }

    Write-Host "Selesai. Backend: $backendUrl | Add-in: $addinUrl" -ForegroundColor Green
    Write-Host "Log dan JSON uji: $logDir"
} catch {
    if ($backendProcess -and -not $backendProcess.HasExited) {
        Stop-Process -Id $backendProcess.Id -Force -ErrorAction SilentlyContinue
    }
    if ($addinProcess -and -not $addinProcess.HasExited) {
        Stop-Process -Id $addinProcess.Id -Force -ErrorAction SilentlyContinue
    }
    Write-Error $_
    exit 1
}
