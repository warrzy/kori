<#
.SYNOPSIS
    Commandes KORI pour Windows PowerShell (équivalent du Makefile).
.EXAMPLE
    .\scripts\kori.ps1 setup
    .\scripts\kori.ps1 verify
#>
param(
    [Parameter(Position = 0)]
    [ValidateSet('help', 'setup', 'doctor', 'dev', 'verify-fast', 'verify-feature', 'verify', 'verify-ui', 'verify-marketing', 'test', 'test-backend',
        'test-frontend', 'test-e2e', 'lint', 'format', 'build', 'migrations-check', 'scenarios', 'docker-up', 'docker-down',
        'server-audit', 'server-bootstrap', 'deploy-staging', 'verify-server', 'verify-e2e-vps', 'setup-preprod-https', 'smoke-preprod-https', 'smoke-preprod-landing', 'smoke-preprod-security',
        'logs', 'backup', 'rollback', 'status', 'tunnel')]
    [string]$Command = 'help',
    # Branche ou SHA à déployer (deploy-staging, server-bootstrap).
    [string]$Ref = 'lot-01',
    # Cible SSH ; sinon variable KORI_SSH ou fichier deploy/target.local.
    [string]$Target = '',
    [switch]$WithDb,
    [switch]$Errors,
    [string]$Service = '',
    [int]$Port = 8080,
    # verify-e2e-vps : filtre Playwright (--grep / --project).
    [string]$Grep = '',
    [string]$Project = ''
)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
$TestDb = if ($env:TEST_DB) { $env:TEST_DB } else { 'kori_test' }

function Invoke-Step([string]$Label, [scriptblock]$Block) {
    Write-Host "`n▶ $Label" -ForegroundColor Cyan
    & $Block
    if ($LASTEXITCODE -ne 0) { throw "Échec : $Label (code $LASTEXITCODE)" }
}

function Get-ChangedFiles([string]$Pattern) {
    $files = @(git diff --name-only --diff-filter=ACMR HEAD 2>$null) + @(git ls-files --others --exclude-standard)
    $files | Sort-Object -Unique | Where-Object { $_ -match $Pattern -and (Test-Path $_) }
}

function Test-Doctor {
    $failures = 0
    function Check([string]$Label, [bool]$Ok, [bool]$Optional = $false) {
        if ($Ok) { Write-Host "  ✓ $Label" -ForegroundColor Green }
        elseif ($Optional) { Write-Host "  ! $Label" -ForegroundColor Yellow }
        else { Write-Host "  ✗ $Label" -ForegroundColor Red; $script:failures++ }
    }
    $php = Get-Command php -ErrorAction SilentlyContinue
    Check 'PHP >= 8.3' ($php -and [version](php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;') -ge [version]'8.3')
    if ($php) { foreach ($ext in 'pdo_pgsql', 'intl', 'mbstring', 'zip') { Check "extension $ext" ((php -m) -contains $ext) } }
    Check 'Composer' ([bool](Get-Command composer -ErrorAction SilentlyContinue))
    Check 'Node >= 20.19' ((Get-Command node -ErrorAction SilentlyContinue) -and [version]((node -v).TrimStart('v')) -ge [version]'20.19')
    Check 'Docker (facultatif)' ([bool](Get-Command docker -ErrorAction SilentlyContinue)) $true
    Check '.env présent' (Test-Path .env)
    Check 'vendor/ installé' (Test-Path vendor)
    Check 'node_modules/ installé' (Test-Path node_modules)
    foreach ($h in 'repo.packagist.org', 'registry.npmjs.org') {
        try { Invoke-WebRequest "https://$h" -UseBasicParsing -TimeoutSec 8 | Out-Null; Check "$h joignable" $true }
        catch { Check "$h joignable" $false }
    }
    if ((Test-Path vendor) -and (Test-Path .env)) {
        php artisan db:show --json *> $null; Check 'connexion PostgreSQL' ($LASTEXITCODE -eq 0)
    }
    Write-Host "`n$failures échec(s)."
    if ($failures -gt 0) { exit 1 }
}

function Get-KoriTarget {
    if ($Target) { return $Target }
    if ($env:KORI_SSH) { return $env:KORI_SSH }
    if (Test-Path deploy/target.local) { return (Get-Content deploy/target.local -Raw).Trim() }
    throw 'Cible SSH inconnue : -Target root@IP, variable KORI_SSH ou fichier deploy/target.local'
}

# Commande distante exécutée par l'utilisateur dédié « kori » dans /var/www/kori.
function Invoke-Remote([string]$Script, [switch]$Tty) {
    $t = Get-KoriTarget
    $cmd = "cd /var/www/kori && sudo -u kori -H $Script"
    if ($Tty) { ssh -t $t $cmd } else { ssh -o BatchMode=yes $t $cmd }
    if ($LASTEXITCODE -ne 0) { throw "Échec distant : $Script (code $LASTEXITCODE)" }
}

function Invoke-Lint {
    Invoke-Step 'Pint' { vendor\bin\pint --test }
    Invoke-Step 'PHPStan' { vendor\bin\phpstan analyse --memory-limit=1G --no-progress }
    Invoke-Step 'ESLint' { npm run lint }
    Invoke-Step 'Prettier' { npm run format:check }
    Invoke-Step 'vue-tsc' { npm run typecheck }
}

function Invoke-MigrationsCheck {
    $env:DB_DATABASE = $TestDb
    try {
        Invoke-Step 'migrate:fresh' { php artisan migrate:fresh --force }
        Invoke-Step 'migrate:rollback' { php artisan migrate:rollback --force }
        Invoke-Step 'migrate --seed' { php artisan migrate --force --seed }
    } finally { Remove-Item Env:DB_DATABASE }
}

switch ($Command) {
    'help' {
        Write-Host 'Commandes : setup, doctor, dev, verify-fast, verify-feature, verify, verify-ui, verify-marketing, test, test-backend, test-frontend, test-e2e, lint, format, build, migrations-check, scenarios, docker-up, docker-down'
        Write-Host 'Serveur : server-audit, server-bootstrap, deploy-staging, verify-server, verify-e2e-vps, setup-preprod-https, smoke-preprod-https, smoke-preprod-landing, smoke-preprod-security, logs, backup, rollback, status, tunnel'
        Write-Host 'Install VPS idempotent : .\scripts\install-kori-vps.ps1 -Target root@IP -Ref lot-01.2'
    }
    'setup' {
        Invoke-Step 'composer install' { composer install --no-interaction }
        if (-not (Test-Path .env)) { Copy-Item .env.example .env }
        if (-not (Test-Path .env.e2e)) { Copy-Item .env.e2e.example .env.e2e }
        if (-not (Select-String -Path .env -Pattern '^APP_KEY=base64' -Quiet)) { Invoke-Step 'key:generate' { php artisan key:generate } }
        Invoke-Step 'npm ci' { npm ci }
        npm exec playwright install chromium
        Invoke-Step 'migrations' { php artisan migrate --seed --force }
        Invoke-Step 'build' { npm run build }
    }
    'doctor' { Test-Doctor }
    'dev' { npx --yes concurrently -n php,vite -c blue,green 'php artisan serve' 'npm run dev' }
    'verify-fast' {
        $php = @(Get-ChangedFiles '\.php$')
        $front = @(Get-ChangedFiles '^(resources/js|tests/e2e)/.*\.(ts|vue)$')
        if ($php.Count) {
            Invoke-Step 'PHP : syntaxe' { foreach ($f in $php) { php -l $f | Out-Null; if ($LASTEXITCODE) { throw "Syntaxe : $f" } } }
            Invoke-Step 'PHP : Pint' { vendor\bin\pint @php }
            $app = @($php | Where-Object { $_ -match '^(app|database|routes)/' })
            if ($app.Count) { Invoke-Step 'PHP : PHPStan' { vendor\bin\phpstan analyse --memory-limit=1G --no-progress @app } }
            Invoke-Step 'PHP : Pest --dirty' { php artisan test --dirty --compact }
        }
        if ($front.Count) {
            Invoke-Step 'Front : Prettier' { npx prettier --write @front | Out-Null }
            Invoke-Step 'Front : ESLint' { npx eslint --fix @front }
            Invoke-Step 'Front : vue-tsc' { npx vue-tsc --noEmit }
            Invoke-Step 'Front : Vitest' { npx vitest run --changed HEAD --passWithNoTests }
        }
        Write-Host "`n✓ LOOP 1 terminée" -ForegroundColor Green
    }
    'verify-feature' {
        Invoke-Step 'Pest Feature' { php artisan test --testsuite=Feature --compact }
        Invoke-Step 'Playwright' { npm run test:e2e }
    }
    'verify' {
        Invoke-Step 'composer validate' { composer validate --strict }
        Invoke-Lint
        Invoke-Step 'Vitest' { npm run test:unit }
        Invoke-MigrationsCheck
        Invoke-Step 'Pest' { php artisan test --compact }
        Invoke-Step 'Build' { npm run build }
        Invoke-Step 'Playwright' { npm run test:e2e }
        Invoke-Step 'Scénarios' { node scripts/check-scenarios.mjs }
        Write-Host "`n✓ LOOP 3 : livraison possible" -ForegroundColor Green
    }
    'verify-ui' {
        Invoke-Step 'Tokens CSS' {
            if (-not (Select-String -Path resources/css/app.css -Pattern 'Plus Jakarta Sans' -Quiet)) { throw 'Police manquante' }
            if (-not (Select-String -Path resources/css/app.css -Pattern '0[Ff]766[Ee]|brand-700' -Quiet)) { throw 'Couleur brand manquante' }
        }
        Invoke-Step 'ESLint' { npm run lint }
        Invoke-Step 'Prettier' { npm run format:check }
        Invoke-Step 'vue-tsc' { npm run typecheck }
        Invoke-Step 'Vitest' { npm run test:unit }
        if ($env:SKIP_E2E -ne '1') {
            Invoke-Step 'Playwright' { npm run test:e2e }
        } else {
            Write-Host '  ! SKIP_E2E=1 — Playwright ignoré' -ForegroundColor Yellow
        }
        Write-Host "`n✓ LOOP 9 : UI/UX OK" -ForegroundColor Green
    }
    'verify-marketing' {
        Invoke-Step 'LOOP 10 marketing' { bash scripts/verify-marketing.sh }
    }
    'test' {
        Invoke-Step 'Pest' { php artisan test --compact }
        Invoke-Step 'Vitest' { npm run test:unit }
        Invoke-Step 'Playwright' { npm run test:e2e }
    }
    'test-backend' { Invoke-Step 'Pest' { php artisan test --compact } }
    'test-frontend' { Invoke-Step 'Vitest' { npm run test:unit } }
    'test-e2e' { Invoke-Step 'Playwright' { npm run test:e2e } }
    'lint' { Invoke-Lint }
    'format' {
        Invoke-Step 'Pint' { vendor\bin\pint }
        Invoke-Step 'Prettier' { npm run format }
        Invoke-Step 'ESLint' { npm run lint:fix }
    }
    'build' { Invoke-Step 'Build' { npm run build } }
    'migrations-check' { Invoke-MigrationsCheck }
    'scenarios' { Invoke-Step 'Scénarios' { node scripts/check-scenarios.mjs } }
    'docker-up' { Invoke-Step 'docker compose up' { docker compose up -d --build } }
    'docker-down' { Invoke-Step 'docker compose down' { docker compose down } }
    'server-audit' {
        # Lecture seule : le script est transmis sur l'entrée standard, rien n'est installé.
        Get-Content deploy/server-audit.sh -Raw | ssh (Get-KoriTarget) 'bash -s'
    }
    'server-bootstrap' {
        ssh -t (Get-KoriTarget) "test -d /var/www/kori/.git || git clone --branch $Ref https://github.com/warrzy/kori.git /var/www/kori; bash /var/www/kori/deploy/bootstrap.sh"
    }
    'deploy-staging' { Invoke-Remote "bash deploy/deploy.sh $Ref" }
    'verify-server' { Invoke-Remote 'bash deploy/verify-server.sh' }
    'verify-e2e-vps' {
        $args = @()
        if ($Grep) { $args += "--grep $($Grep)" }
        if ($Project) { $args += "--project $($Project)" }
        Invoke-Remote ("bash deploy/verify-e2e.sh " + ($args -join ' '))
    }
    'setup-preprod-https' {
        # Root sur le VPS (Nginx/Certbot) — ne pas lancer en tant que kori.
        ssh -t (Get-KoriTarget) 'cd /var/www/kori && sudo -E bash deploy/setup-preprod-https.sh'
    }
    'smoke-preprod-https' {
        Invoke-Step 'Smoke préprod HTTPS' { bash deploy/smoke-preprod-https.sh }
    }
    'smoke-preprod-landing' {
        Invoke-Step 'Smoke landing préprod' { bash deploy/smoke-preprod-landing.sh }
    }
    'smoke-preprod-security' {
        Invoke-Step 'Smoke sécurité préprod' { bash deploy/smoke-preprod-security.sh }
    }
    }
    'logs' { Invoke-Remote ("bash deploy/logs.sh $Service " + $(if ($Errors) { '--errors' } else { '' })) -Tty }
    'backup' { Invoke-Remote 'bash deploy/backup.sh manuel' }
    'rollback' { Invoke-Remote ('bash deploy/rollback.sh ' + $(if ($WithDb) { '--with-db' } else { '' })) }
    'status' { Invoke-Remote 'bash deploy/status.sh' }
    'tunnel' {
        Write-Host "Recette disponible sur http://localhost:$Port (Ctrl+C pour fermer)" -ForegroundColor Green
        ssh -N -L "${Port}:127.0.0.1:${Port}" (Get-KoriTarget)
    }
}
