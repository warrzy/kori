<#
.SYNOPSIS
    Installation / déploiement idempotent de KORI sur le VPS de recette (Windows).
.DESCRIPTION
    Enchaîne audit (lecture seule) → bootstrap si besoin → deploy-staging → verify-server.
    En cas d'échec après un déploiement, tente un rollback code (sans toucher la DB kori
    sauf -RollbackWithDb). N'agit que via SSH + scripts deploy/* (projet Docker « kori »).
    Ne redémarre pas le serveur, ne touche pas aux autres applications.
.EXAMPLE
    .\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2
.EXAMPLE
    .\scripts\install-kori-vps.ps1 -Target root@147.79.118.212 -Ref lot-01.2 -SkipVerify
.NOTES
    Prérequis local : OpenSSH client, accès GitHub en lecture sur le VPS.
    Prérequis serveur : Docker Engine + plugin compose, git, curl.
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $false)]
    [string]$Target = '',

    [Parameter(Mandatory = $false)]
    [string]$Ref = 'lot-01.2',

    [switch]$SkipAudit,
    [switch]$SkipBootstrap,
    [switch]$SkipDeploy,
    [switch]$SkipVerify,
    [switch]$RollbackWithDb,
    # Affiche le plan sans exécuter SSH destructif (audit/deploy/verify).
    [switch]$WhatIf,
    [int]$HttpPort = 8080
)

$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)

function Write-Step([string]$Message) {
    Write-Host "`n=== $Message ===" -ForegroundColor Cyan
}

function Resolve-Target {
    if ($Target) { return $Target }
    if ($env:KORI_SSH) { return $env:KORI_SSH }
    if (Test-Path deploy/target.local) {
        return (Get-Content deploy/target.local -Raw).Trim()
    }
    throw "Cible SSH manquante. Exemple : -Target root@147.79.118.212  (ou KORI_SSH / deploy/target.local)"
}

function Invoke-Ssh([string]$Remote, [string]$RemoteCommand, [switch]$Tty) {
    $args = @('-o', 'BatchMode=yes', '-o', 'StrictHostKeyChecking=accept-new')
    if ($Tty) { $args = @('-t') + $args }
    $args += @($Remote, $RemoteCommand)
    & ssh @args
    if ($LASTEXITCODE -ne 0) {
        throw "SSH a échoué (code $LASTEXITCODE) : $RemoteCommand"
    }
}

function Test-RemoteKori([string]$Remote) {
    $probe = 'test -d /var/www/kori/.git && echo KORI_GIT_OK || echo KORI_GIT_MISSING'
    $out = & ssh -o BatchMode=yes -o StrictHostKeyChecking=accept-new $Remote $probe 2>&1
    return ($out -join "`n") -match 'KORI_GIT_OK'
}

$remote = Resolve-Target
$deployed = $false
$failed = $false

Write-Host "KORI install VPS — cible=$remote ref=$Ref" -ForegroundColor Green
Write-Host "Règles : projet docker -p kori uniquement ; pas de reset DB kori ; pas de reboot."

if ($WhatIf) {
    Write-Step 'Mode WhatIf (aucune commande distante)'
    Write-Host @"
Plan :
  1. ssh $remote  + deploy/server-audit.sh   $(if ($SkipAudit) { '[SKIP]' } else { '' })
  2. bootstrap si /var/www/kori/.git absent   $(if ($SkipBootstrap) { '[SKIP]' } else { '' })  (KORI_BRANCH=$Ref)
  3. sudo -u kori bash deploy/deploy.sh $Ref $(if ($SkipDeploy) { '[SKIP]' } else { '' })
  4. sudo -u kori bash deploy/verify-server.sh $(if ($SkipVerify) { '[SKIP]' } else { '' })
  Rollback auto si échec après deploy (code$(if ($RollbackWithDb) { ' + DB' } else { '' }))
  Tunnel ensuite : .\scripts\kori.ps1 tunnel -Target $remote -Port $HttpPort
"@
    exit 0
}

try {
    if (-not $SkipAudit) {
        Write-Step '1/4 Audit serveur (lecture seule)'
        Get-Content deploy/server-audit.sh -Raw | & ssh -o BatchMode=yes -o StrictHostKeyChecking=accept-new $remote 'bash -s'
        if ($LASTEXITCODE -ne 0) { throw "Audit serveur en échec (code $LASTEXITCODE)" }
    }

    $hasRepo = Test-RemoteKori $remote

    if (-not $SkipBootstrap -and -not $hasRepo) {
        Write-Step '2/4 Bootstrap (première installation)'
        # bootstrap.sh clone si besoin, génère .env, lance deploy.sh, seed si companies=0
        & ssh -t -o StrictHostKeyChecking=accept-new $remote "export KORI_BRANCH='$Ref'; bash -c 'test -d /var/www/kori/.git || git clone --branch $Ref https://github.com/warrzy/kori.git /var/www/kori; bash /var/www/kori/deploy/bootstrap.sh'"
        if ($LASTEXITCODE -ne 0) { throw "Bootstrap en échec (code $LASTEXITCODE)" }
        $deployed = $true
        $hasRepo = $true
    } elseif (-not $SkipBootstrap) {
        Write-Host "Dépôt déjà présent — bootstrap ignoré (idempotent)." -ForegroundColor Yellow
    }

    if (-not $SkipDeploy -and $hasRepo) {
        Write-Step '3/4 Déploiement (sauvegarde + build + migrations + santé)'
        Invoke-Ssh $remote "cd /var/www/kori && sudo -u kori -H bash deploy/deploy.sh '$Ref'"
        $deployed = $true
    }

    if (-not $SkipVerify) {
        Write-Step '4/4 Vérification serveur (verify-server)'
        Invoke-Ssh $remote 'cd /var/www/kori && sudo -u kori -H bash deploy/verify-server.sh'
    }

    Write-Step 'Terminé'
    Write-Host @"

Prochaines commandes utiles :
  .\scripts\kori.ps1 tunnel -Target $remote -Port $HttpPort
  # puis http://localhost:$HttpPort

  ssh $remote 'sudo -u kori cat /var/www/kori/.recette-credentials'

  # Mailpit (interne, sans port publié) — logs :
  ssh $remote 'cd /var/www/kori && sudo -u kori docker compose -p kori -f docker-compose.staging.yml logs --tail=50 kori-mailpit'
"@ -ForegroundColor Green
}
catch {
    $failed = $true
    Write-Host "`nÉCHEC : $($_.Exception.Message)" -ForegroundColor Red
    if ($deployed -and -not $SkipDeploy) {
        Write-Step 'Rollback automatique (code)'
        try {
            $rb = if ($RollbackWithDb) { '--with-db' } else { '' }
            Invoke-Ssh $remote "cd /var/www/kori && sudo -u kori -H bash deploy/rollback.sh $rb"
            Write-Host 'Rollback terminé.' -ForegroundColor Yellow
        }
        catch {
            Write-Host "Rollback échoué : $($_.Exception.Message)" -ForegroundColor Red
            Write-Host 'Intervention manuelle : .\scripts\kori.ps1 rollback -Target ... [-WithDb]' -ForegroundColor Yellow
        }
    }
    exit 1
}

if (-not $failed) { exit 0 }
