# Regenerate blog-hugo/data/blog_order.json as FOUR tiers, matching the blog feed order:
#   1) all Web Labs category overview pages   (data/web.json order)
#   2) all API Labs category overview pages   (data/api.json order)
#   3) all Web Labs per-lab write-ups          (grouped by web category order, then slug)
#   4) all API Labs per-lab write-ups          (grouped by api category order, then slug)
#
# A post is a "category overview" when its slug equals a category slug; otherwise it is a
# per-lab write-up, classified web/api by its categories[0] name.
# Run after adding/renaming any posts:  pwsh blog-hugo/_tools/gen-blog-order.ps1
$ErrorActionPreference = 'Stop'
$root     = Split-Path (Split-Path (Split-Path $MyInvocation.MyCommand.Path))  # ...\KrazePlanetLabs
$postsDir = Join-Path $root 'blog-hugo\content\posts'
function Slug($s) { ($s.ToLower() -replace '[^a-z0-9]+','-').Trim('-') }

$webNames = (Get-Content -Raw (Join-Path $root 'data\web.json') | ConvertFrom-Json).PSObject.Properties.Name
$apiNames = (Get-Content -Raw (Join-Path $root 'data\api.json') | ConvertFrom-Json).PSObject.Properties.Name
$webSlugs = $webNames | ForEach-Object { Slug $_ }
$apiSlugs = $apiNames | ForEach-Object { Slug $_ }
$catSlugSet = @{}; ($webSlugs + $apiSlugs) | ForEach-Object { $catSlugSet[$_] = $true }
$catRank    = @{}; $r = 0; foreach ($n in $webNames) { $catRank[$n] = $r; $r++ }; foreach ($n in $apiNames) { $catRank[$n] = $r; $r++ }
$webNameSet = @{}; $webNames | ForEach-Object { $webNameSet[$_] = $true }

$posts = @()
Get-ChildItem $postsDir -Recurse -Filter *.md | ForEach-Object {
  $raw = Get-Content -Raw $_.FullName
  if ($raw -notmatch '(?s)^---(.*?)---') { return }
  $fm = $Matches[1]
  $slug = $null; if ($fm -match '(?m)^\s*slug:\s*"?([^"\r\n]+?)"?\s*$') { $slug = $Matches[1].Trim() }
  if (-not $slug) { return }
  $cat = $null; if ($fm -match '(?m)^\s*categories:\s*\[\s*"?([^"\]\r\n]+?)"?\s*[,\]]') { $cat = $Matches[1].Trim() }
  $posts += [pscustomobject]@{ slug = $slug; cat = $cat }
}

$labs    = $posts | Where-Object { -not $catSlugSet.ContainsKey($_.slug) }
$webLabs = $labs | Where-Object {  $webNameSet.ContainsKey($_.cat) } |
           Sort-Object @{ e = { $catRank[$_.cat] } }, slug | ForEach-Object { $_.slug }
$apiLabs = $labs | Where-Object { -not $webNameSet.ContainsKey($_.cat) } |
           Sort-Object @{ e = { if ($catRank.ContainsKey($_.cat)) { $catRank[$_.cat] } else { 9999 } } }, slug | ForEach-Object { $_.slug }

$all = @(); $all += $webSlugs; $all += $apiSlugs; $all += $webLabs; $all += $apiLabs
$obj = [ordered]@{ slugs = $all }
[System.IO.File]::WriteAllText((Join-Path $root 'blog-hugo\data\blog_order.json'),
  ($obj | ConvertTo-Json -Depth 3), (New-Object System.Text.UTF8Encoding($false)))

Write-Output "tiers: web-cats=$($webSlugs.Count) api-cats=$($apiSlugs.Count) web-labs=$($webLabs.Count) api-labs=$($apiLabs.Count) total=$($all.Count)"
if ($webLabs) { Write-Output "web labs: $($webLabs -join ', ')" }
if ($apiLabs) { Write-Output "api labs: $($apiLabs -join ', ')" }
