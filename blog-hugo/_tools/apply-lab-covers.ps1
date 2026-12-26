# Add `cover:` frontmatter to every lab post that has a cover.png but no cover block yet.
# Usage: powershell -File blog-hugo\_tools\apply-lab-covers.ps1
$ErrorActionPreference = 'Continue'
$postsDir = "D:\Github\KrazePlanetLabs\blog-hugo\content\posts"
$added = 0; $skip = 0
foreach ($b in (Get-ChildItem $postsDir -Directory)) {
  $f = Join-Path $b.FullName 'index.md'
  if (-not (Test-Path $f)) { continue }
  if (-not (Test-Path (Join-Path $b.FullName 'cover.png'))) { continue }
  $raw = Get-Content -Raw $f
  if ($raw -match '(?m)^cover:') { $skip++; continue }
  $block = "cover:`n  image: `"cover.png`"`n  relative: true"
  # insert right after the author: line (inside frontmatter)
  if ($raw -match '(?m)^(author:.*)$') {
    $new = $raw -replace '(?m)^(author:.*)$', "`$1`n$block"
  } else {
    # fallback: insert before the closing --- of the frontmatter
    $new = [regex]::Replace($raw, '(?s)^(---.*?)\r?\n---', "`$1`n$block`n---", 1)
  }
  [System.IO.File]::WriteAllText($f, $new, (New-Object System.Text.UTF8Encoding($false)))
  $added++
}
Write-Output "cover frontmatter added=$added  skipped(existing)=$skip"
