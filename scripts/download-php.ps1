$ErrorActionPreference = 'Stop'
$latestUrl = 'https://windows.php.net/downloads/releases/latest/'

Write-Host 'Fetching latest PHP for Windows (x64, NTS) metadata...'
$r = Invoke-WebRequest -Uri $latestUrl
$m = [regex]::Matches($r.Content, 'php-8\.[0-9]+\.[0-9]+-nts-Win32-vs1[67]-x64\.zip')
if ($m.Count -eq 0) { throw 'Unable to locate PHP zip in latest releases page' }
$zipName = $m[0].Value
$zipUrl = $latestUrl + $zipName

$toolsDir = Join-Path (Get-Location) 'tools'
$phpDir = Join-Path $toolsDir 'php'
New-Item -ItemType Directory -Force -Path $phpDir | Out-Null

$zipPath = Join-Path $phpDir 'php.zip'
Write-Host "Downloading $zipUrl -> $zipPath"
Invoke-WebRequest -Uri $zipUrl -OutFile $zipPath

$distDir = Join-Path $phpDir 'dist'
Write-Host "Extracting $zipPath -> $distDir"
Expand-Archive -Path $zipPath -DestinationPath $distDir -Force

$phpExe = Get-ChildItem -Path $distDir -Filter php.exe -Recurse | Select-Object -First 1
if (-not $phpExe) { throw 'php.exe not found after extraction' }

$targetExe = Join-Path $phpDir 'php.exe'
Copy-Item -Path $phpExe.FullName -Destination $targetExe -Force
Write-Output $targetExe
