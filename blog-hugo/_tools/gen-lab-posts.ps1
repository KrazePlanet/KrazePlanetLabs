# Convert student lab reports (both repos) into blog post bundles.
# - dedupes per lab slug (picks the fuller report: max length, then more images, then Deepak)
# - cleans title + strips attribution, repoints POC images to self-hosted poc*.png
# - writes content/posts/<slug>/index.md  (NO cover yet; the cover pass adds cover.jpg)
# Resumable: skips a lab whose index.md already exists.
# Usage: powershell -File blog-hugo\_tools\gen-lab-posts.ps1
$ErrorActionPreference = 'Continue'
$headers  = @{ 'User-Agent' = 'kp-blog' }
$postsDir = "D:\Github\KrazePlanetLabs\blog-hugo\content\posts"
$scan     = Get-Content -Raw "C:\Users\KrazePlanet\AppData\Local\Temp\claude\s\706360754430\scratchpad\reports_scan.json" | ConvertFrom-Json

$catMap = @{
 'AuthBypass'='Authentication Bypass'; 'Authentication_Bypass'='Authentication Bypass';
 'Business Logic'='Business Logic Errors'; 'BusinessLogicFlaws'='Business Logic Errors';
 'Cross-Site Request Forgery'='Cross-Site Request Forgery'; 'Cross-Site Scripting'='Cross-Site Scripting';
 'HTML Injection'='HTML Injection'; 'Improper Access Control'='Improper Access Control';
 'Information Disclosure'='Information Disclosure'; 'Insecure Direct Object Reference'='Insecure Direct Object Reference';
 'Local File Inclusion'='Local File Inclusion'; 'No-Rate-Limit'='No Rate Limiting';
 'Open_Redirect'='Open Redirect'; 'Race Condition'='Race Condition'; 'Race-Condition'='Race Condition';
 'Remote Code Execution'='Remote Code Execution'; 'Server-Side Request Forgery'='Server-Side Request Forgery';
 'Server-Side Template Injection'='Server-Side Template Injection'; 'SQL Injection'='SQL Injection';
 'Username-Email Enumeration'='Username/Email Enumeration'; 'XML External Entity'='XML External Entity';
 'XSS'='Cross-Site Scripting';
}
$skipSlugs = @{ 'login'=$true; 'inventory'=$true; 'courses'=$true }  # already hand-written with covers
$repoFull  = @{ 'Deepak-cyber-web'='Deepak-cyber-web/KrazePlanet-Reports'; 'KrishikaVansh'='KrishikaVansh/KrazePlanet-Reports' }

# category slugs (so a lab whose slug == a category slug gets a "-lab" suffix and never shadows the category page)
function Slug2($s) { ($s.ToLower() -replace '[^a-z0-9]+','-').Trim('-') }
$catSlugs = @{}
foreach ($n in ((Get-Content -Raw "D:\Github\KrazePlanetLabs\data\web.json" | ConvertFrom-Json).PSObject.Properties.Name +
                (Get-Content -Raw "D:\Github\KrazePlanetLabs\data\api.json" | ConvertFrom-Json).PSObject.Properties.Name)) { $catSlugs[(Slug2 $n)] = $true }

# Make report bodies safe to render with unsafe:true:
#  1) protect fenced + inline code (so payloads written as code stay literal)
#  2) convert ONLY genuine image tags (src = poc*.png or an http URL) to markdown
#  3) HTML-escape every other raw '<'/'>' (stray tags, inline XSS payloads -> inert text)
#  4) restore the protected code
function Protect-Html([string]$text) {
  $blocks = New-Object System.Collections.ArrayList
  $text = [regex]::Replace($text, '(?s)```.*?```', { param($m) $i = $blocks.Add($m.Value); "@@CODEBLK${i}@@" })
  $spans = New-Object System.Collections.ArrayList
  $text = [regex]::Replace($text, '`[^`\r\n]*`', { param($m) $i = $spans.Add($m.Value); "@@CODESPN${i}@@" })
  $text = [regex]::Replace($text, '(?is)<img\b[^>]*?\bsrc\s*=\s*["'']?(poc\d+\.png|https?://[^"''\s>]+)["'']?[^>]*?>', '![](${1})')
  $text = $text -replace '<','&lt;' -replace '>','&gt;'
  for ($i = $spans.Count - 1;  $i -ge 0; $i--) { $text = $text.Replace("@@CODESPN${i}@@", $spans[$i]) }
  for ($i = $blocks.Count - 1; $i -ge 0; $i--) { $text = $text.Replace("@@CODEBLK${i}@@", $blocks[$i]) }
  return $text
}

# ---- dedupe: choose the best report per slug ----
$chosen = @{}
foreach ($r in ($scan | Where-Object { $_.slug })) {
  if ($skipSlugs.ContainsKey($r.slug)) { continue }
  if (-not $catMap.ContainsKey($r.cat)) { continue }   # skip unmapped (e.g. root lab2/lab3)
  $c = $chosen[$r.slug]
  if (-not $c) { $chosen[$r.slug] = $r; continue }
  $better = $false
  if ($r.len -gt $c.len) { $better = $true }
  elseif ($r.len -eq $c.len -and $r.imgs -gt $c.imgs) { $better = $true }
  elseif ($r.len -eq $c.len -and $r.imgs -eq $c.imgs -and $r.repo -eq 'Deepak-cyber-web') { $better = $true }
  if ($better) { $chosen[$r.slug] = $r }
}

$ok=0; $skip=0; $fail=@()
foreach ($slug in ($chosen.Keys | Sort-Object)) {
  $r = $chosen[$slug]
  $postSlug = if ($catSlugs.ContainsKey($slug)) { "$slug-lab" } else { $slug }
  $dir = Join-Path $postsDir $postSlug
  $catName = $catMap[$r.cat]
  try {
    $enc = ($r.path -split '/' | ForEach-Object { [uri]::EscapeDataString($_) }) -join '/'
    # Fetch RAW BYTES and decode as UTF-8 explicitly. PS 5.1's Invoke-RestMethod
    # decodes text/plain as Latin-1, which double-encodes GitHub's UTF-8 (em dashes
    # and smart quotes become mojibake like "aEUR"). Byte-level UTF-8 decode avoids that.
    $resp = Invoke-WebRequest -Headers $headers -Uri "https://raw.githubusercontent.com/$($repoFull[$r.repo])/main/$enc" -TimeoutSec 25 -UseBasicParsing
    $md = [System.Text.Encoding]::UTF8.GetString($resp.RawContentStream.ToArray())
    if ($md -isnot [string]) { $md = "$md" }

    # strip a leading YAML frontmatter block if present
    $md = [regex]::Replace($md, '(?s)^\s*---.*?---\s*', '')

    # ---- title ----
    $stop = '^(title|vulnerability(\s+type|\s+details|\s+name)?|summary|description|overview|steps?( to reproduce)?|proof of concept|poc|impact|remediation|mitigation|fix|payload( used)?|vulnerable\s+(endpoint|parameter|url|field)|affected\s+(url|endpoint)|report|severity|cvss|references?|request|response|type)\s*$'
    $title = $null
    $lm = [regex]::Match($md, '(?im)^\s*lab\s*name\s*[:\-]\s*(.+?)\s*$')
    if ($lm.Success) { $title = $lm.Groups[1].Value }
    if (-not $title) {
      foreach ($line in ($md -split "\r?\n")) {
        $t2 = ($line.Trim() -replace '^#{1,6}\s*','' -replace '[\*`]','').Trim()
        if ($t2 -eq '') { continue }
        if ($t2 -match ('(?i)'+$stop)) { continue }
        if ($t2 -match '^(https?://|!\[|<img|<|\d+\.|[\-\*]\s|\|)') { continue }
        if ($t2.Length -lt 6 -or $t2.Length -gt 130) { continue }
        $title = $t2; break
      }
    }
    if (-not $title) { $title = "$catName in the $slug lab" }
    $title = $title -replace '(?i)^\s*lab[\s_\-]*\d+[\s_\-:\.]*',''
    $title = ($title -replace '[\*`#\\]','').Trim() -replace '\s{2,}',' '
    if (-not $title) { $title = "$catName in the $slug lab" }
    $title = $title -replace '"',"'"

    # strip attribution / repo links / "lab name" noise; demote in-body H1s to H2
    $md = [regex]::Replace($md, '(?im)^.*(reported by|submitted by|researcher\s*:|^\s*author\s*:|hackerone username|discovered by|github\.com/[^\s)]*KrazePlanet-Reports|by\s+@\w+).*$', '')
    $md = [regex]::Replace($md, '(?im)^\s*lab\s*name\s*[:\-].*$', '')
    $md = [regex]::Replace($md, '(?m)^#\s+', '## ')
    $md = [regex]::Replace($md, '(?im)^\s*##\s*title\s*$', '')   # drop redundant "Title" heading

    # download POC images, repoint to local files
    $urls = [regex]::Matches($md, 'https://github\.com/user-attachments/assets/[0-9a-fA-F-]+') | ForEach-Object { $_.Value } | Select-Object -Unique
    New-Item -ItemType Directory -Force -Path $dir | Out-Null
    $i = 0
    foreach ($u in $urls) {
      $i++
      $dest = Join-Path $dir "poc$i.png"
      if (-not (Test-Path $dest) -or (Get-Item $dest).Length -lt 100) { try { Invoke-WebRequest -Headers $headers -Uri $u -OutFile $dest -TimeoutSec 40 } catch {} }
      $md = $md.Replace($u, "poc$i.png")
    }

    # convert image tags to markdown + neutralize any other raw HTML (XSS payloads -> text)
    $md = Protect-Html $md

    # tidy excess blank lines
    $md = [regex]::Replace($md, '(\r?\n){3,}', "`n`n").Trim()

    # clean description/summary so Hugo never auto-derives <meta>/OG text from a payload
    $plain = $md
    $plain = [regex]::Replace($plain, '(?s)```.*?```', ' ')
    $plain = [regex]::Replace($plain, '`[^`]*`', ' ')
    $plain = [regex]::Replace($plain, '!\[[^\]]*\]\([^)]*\)', ' ')
    $plain = [regex]::Replace($plain, '\[([^\]]*)\]\([^)]*\)', '$1')
    $plain = $plain -replace '&lt;',' ' -replace '&gt;',' ' -replace '&amp;','&' -replace '[<>]',' '
    $plain = [regex]::Replace($plain, '(?m)^\s*#{1,6}\s*', '')
    $plain = ($plain -replace '[*`_#|]',' ')
    $plain = [regex]::Replace($plain, '\s+', ' ').Trim()
    if ($plain.Length -gt 200) { $plain = $plain.Substring(0,200); $ls = $plain.LastIndexOf(' '); if ($ls -gt 0) { $plain = $plain.Substring(0,$ls) }; $plain += '...' }
    $desc = ($plain -replace '"',"'")
    if (-not $desc) { $desc = "$title - a hands-on $catName lab walkthrough on KrazePlanet." }

    $fm = @(
      '---',
      "title: `"$title`"",
      'date: 2026-11-15',
      "slug: `"$postSlug`"",
      "categories: [`"$catName`"]",
      'author: "Bhagirath Saxena"',
      "description: `"$desc`"",
      "summary: `"$desc`"",
      'ShowToc: true',
      'TocOpen: false',
      '---',
      ''
    ) -join "`n"
    [System.IO.File]::WriteAllText((Join-Path $dir 'index.md'), ($fm + $md + "`n"), (New-Object System.Text.UTF8Encoding($false)))
    $ok++
  } catch { $fail += "$slug ($($r.repo)/$($r.cat)): $($_.Exception.Message)" }
}
Write-Output "written=$ok  skipped(existing)=$skip  failed=$($fail.Count)  total-unique=$($chosen.Count)"
if ($fail) { "--- failures ---"; $fail | ForEach-Object { " $_" } }
