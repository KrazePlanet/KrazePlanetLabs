# Capture a banner cover.png for every lab post that lacks one, via headless Edge.
# Resumable: skips a lab that already has cover.png/cover.jpg. Skips labs that are down.
# Usage: powershell -File blog-hugo\_tools\gen-lab-covers.ps1
$ErrorActionPreference = 'Continue'
$edge     = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
if (-not (Test-Path $edge)) { $edge = "C:\Program Files\Microsoft\Edge\Application\msedge.exe" }
$postsDir = "D:\Github\KrazePlanetLabs\blog-hugo\content\posts"
$profile  = "C:\Users\KrazePlanet\AppData\Local\Temp\claude\s\706360754430\scratchpad\edgeprof"
$log      = "C:\Users\KrazePlanet\AppData\Local\Temp\claude\s\706360754430\scratchpad\cover_log.txt"
$resJson  = "C:\Users\KrazePlanet\AppData\Local\Temp\claude\s\706360754430\scratchpad\cover_results.json"
"START $(Get-Date -Format HH:mm:ss)" | Out-File $log -Encoding utf8

$bundles = Get-ChildItem $postsDir -Directory | Where-Object { Test-Path (Join-Path $_.FullName 'index.md') }
$ok=@(); $down=@(); $fail=@(); $have=@()
foreach ($b in $bundles) {
  $slug = $b.Name
  if ((Test-Path (Join-Path $b.FullName 'cover.png')) -or (Test-Path (Join-Path $b.FullName 'cover.jpg'))) { $have += $slug; continue }
  $url = "https://$slug.pwnedbox.site/"
  # reachability check
  $up = $false
  try { $r = Invoke-WebRequest -Uri $url -TimeoutSec 10 -MaximumRedirection 3 -UseBasicParsing; if ($r.StatusCode -ge 200 -and $r.StatusCode -lt 500) { $up = $true } } catch {
    if ($_.Exception.Response -and [int]$_.Exception.Response.StatusCode -lt 500) { $up = $true }
  }
  if (-not $up) { $down += $slug; "DOWN  $slug" | Out-File $log -Append -Encoding utf8; continue }
  $dest = Join-Path $b.FullName 'cover.png'
  $args = @('--headless=new','--disable-gpu','--hide-scrollbars','--no-sandbox','--mute-audio',
            "--user-data-dir=$profile",'--window-size=1440,480','--virtual-time-budget=9000',
            "--screenshot=$dest",$url)
  $p = Start-Process -FilePath $edge -ArgumentList $args -PassThru -WindowStyle Hidden
  if (-not $p.WaitForExit(25000)) { try { $p.Kill() } catch {} }
  Start-Sleep -Milliseconds 200
  if ((Test-Path $dest) -and (Get-Item $dest).Length -gt 5000) { $ok += $slug; "OK    $slug" | Out-File $log -Append -Encoding utf8 }
  else { if (Test-Path $dest) { Remove-Item $dest -Force }; $fail += $slug; "FAIL  $slug" | Out-File $log -Append -Encoding utf8 }
}
[pscustomobject]@{ ok=$ok; down=$down; fail=$fail; alreadyHad=$have } | ConvertTo-Json -Depth 3 | Out-File $resJson -Encoding utf8
"DONE $(Get-Date -Format HH:mm:ss)  ok=$($ok.Count) down=$($down.Count) fail=$($fail.Count) had=$($have.Count)" | Out-File $log -Append -Encoding utf8
Write-Output "ok=$($ok.Count) down=$($down.Count) fail=$($fail.Count) had=$($have.Count)"
