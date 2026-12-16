<#
.SYNOPSIS
  Builds the installable zip of rdwhatsapppro (module folder at the zip root).

.EXAMPLE
  .\scripts\build.ps1                 # Build\rdwhatsapppro_v<version>.zip
  .\scripts\build.ps1 -Suffix rc.8    # Build\rdwhatsapppro_v<version>-rc.8.zip

.NOTES
  - Version is read from rdwhatsapppro\config.xml.
  - Uses System.IO.Compression with forward-slash entry names (PrestaShop rejects
    backslash entries produced by Compress-Archive on some hosts).
  - Runs the PHP lint first when ..\..\tools\php-lint.ps1 exists.
#>
param(
    [string]$Suffix = '',
    [switch]$SkipLint
)
$ErrorActionPreference = 'Stop'

$root   = Split-Path $PSScriptRoot -Parent
$module = 'rdwhatsapppro'
$src    = Join-Path $root $module
$outDir = Join-Path $root 'Build'

[xml]$cfg = Get-Content (Join-Path $src 'config.xml') -Encoding UTF8
$version = ([string]$cfg.module.version.'#cdata-section').Trim()
if (-not $version) { $version = ([string]$cfg.module.version).Trim() }
if (-not $version) { throw 'version not found in config.xml' }

$lint = Join-Path (Split-Path $root -Parent) 'tools\php-lint.ps1'
if (-not $SkipLint -and (Test-Path $lint)) {
    & $lint -Path $src
    if ($LASTEXITCODE -ne 0) { throw 'PHP lint failed' }
}

$name = "$module" + "_v$version" + $(if ($Suffix) { "-$Suffix" } else { '' }) + '.zip'
New-Item -ItemType Directory -Force $outDir | Out-Null
$zipPath = Join-Path $outDir $name
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }

Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem
$zip = [IO.Compression.ZipFile]::Open($zipPath, 'Create')
try {
    Get-ChildItem $src -Recurse -File |
        Where-Object { $_.FullName -notmatch '\\views\\logs\\.+\.log$' } |
        ForEach-Object {
            $rel = $module + '/' + $_.FullName.Substring($src.Length + 1).Replace('\', '/')
            [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $rel, 'Optimal')
        }
} finally {
    $zip.Dispose()
}
Write-Host "Built $zipPath ($((Get-Item $zipPath).Length) bytes)"


# Release check: no working notes in the zip
$check = Join-Path (Split-Path $root -Parent) 'tools\check-zip.ps1'
if (-not (Test-Path $check)) { Remove-Item $zipPath -Force; throw "Missing $check" }
& $check -Zip $zipPath
if ($LASTEXITCODE -ne 0) { Remove-Item $zipPath -Force; throw 'Zip check failed' }
