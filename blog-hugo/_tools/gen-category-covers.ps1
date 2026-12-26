# Generate illustrated cover images for every web category (local HTML/SVG -> PNG via headless Edge).
# Each category: unique palette (hue-rotated) + a bespoke hero scene + rich environment (glows, particles, grid).
# Output: scratchpad out\<stem>.png  (wiring into bundles is done by apply-category-covers.ps1)
$ErrorActionPreference = 'Stop'
$dir  = "C:\Users\KrazePlanet\AppData\Local\Temp\claude\s\468485835362\scratchpad\covergen"
$out  = Join-Path $dir "out"; New-Item -ItemType Directory -Force -Path $out | Out-Null
$edge = "C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe"
$prof = Join-Path $dir "edgeprof"

function HslHex($h,$s,$l){
  $h=(($h%360)+360)%360; $s=$s/100.0; $l=$l/100.0
  $c=(1-[math]::Abs(2*$l-1))*$s; $x=$c*(1-[math]::Abs((($h/60.0)%2)-1)); $m=$l-$c/2
  switch([math]::Floor($h/60)){0{$r=$c;$g=$x;$b=0}1{$r=$x;$g=$c;$b=0}2{$r=0;$g=$c;$b=$x}3{$r=0;$g=$x;$b=$c}4{$r=$x;$g=0;$b=$c}default{$r=$c;$g=0;$b=$x}}
  '#{0:x2}{1:x2}{2:x2}' -f [int][math]::Round((($r+$m)*255)),[int][math]::Round((($g+$m)*255)),[int][math]::Round((($b+$m)*255))
}

$tmpl = @'
<!doctype html><html><head><meta charset="utf-8">
<style>
@import url('https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;700&display=swap');
*{margin:0;padding:0;box-sizing:border-box}
html,body{width:1600px;height:900px;overflow:hidden;background:#07060b}
.cover{position:relative;width:1600px;height:900px;font-family:'Space Grotesk',system-ui,sans-serif;overflow:hidden;
  background:radial-gradient(1200px 900px at 72% 44%, __BG1__ 0%, __BG2__ 42%, #07060b 78%)}
.blob{position:absolute;border-radius:50%;filter:blur(95px);opacity:.5;mix-blend-mode:screen}
.b1{width:720px;height:720px;left:820px;top:80px;background:__ACC__}
.b2{width:560px;height:560px;left:1090px;top:380px;background:__ACC2__}
.b3{width:430px;height:430px;left:720px;top:430px;background:__ACC__}
#fx{position:absolute;inset:0}
.hero{position:absolute;inset:0}
.veil{position:absolute;inset:0;background:linear-gradient(90deg,#07060b 0%, #07060bcc 35%, #07060b22 57%, transparent 73%)}
.vig{position:absolute;inset:0;box-shadow:inset 0 0 300px 80px #05040aee}
.brand{position:absolute;left:84px;top:74px;display:flex;align-items:center;gap:16px;color:#fff;z-index:5}
.logo{width:52px;height:52px;border-radius:14px;background:linear-gradient(135deg,__ACC__,__ACC2__);display:flex;align-items:center;justify-content:center;font-weight:700;color:#06121a;font-size:24px;box-shadow:0 8px 30px __ACC__66}
.wm{font-weight:700;font-size:28px;letter-spacing:.3px;color:#fff}.wm span{color:__ACC__}
.tag{position:absolute;right:84px;top:90px;color:#fff;font-weight:500;font-size:21px;letter-spacing:5px;z-index:5;opacity:.72}
.title{position:absolute;left:84px;bottom:172px;max-width:880px;color:#fff;font-weight:700;font-size:__FS__px;line-height:.98;z-index:5;text-shadow:0 8px 40px rgba(0,0,0,.65)}
.rule{position:absolute;left:88px;bottom:122px;width:140px;height:9px;border-radius:5px;background:linear-gradient(90deg,__ACC__,__ACC2__);z-index:5}
.kicker{position:absolute;left:84px;bottom:74px;color:#fff;opacity:.66;font-weight:500;font-size:25px;z-index:5}
</style></head>
<body><div class="cover">
  <div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div>
  <canvas id="fx" width="1600" height="900"></canvas>
  <svg class="hero" viewBox="0 0 1600 900">
    <defs>
      <linearGradient id="rim" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="__ACC__"/><stop offset="1" stop-color="__ACC2__"/></linearGradient>
      <linearGradient id="cyl" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="__ACC__" stop-opacity="0.24"/><stop offset="1" stop-color="#0a1420" stop-opacity="0.95"/></linearGradient>
      <radialGradient id="node"><stop offset="0" stop-color="#ffffff"/><stop offset="0.45" stop-color="__ACC__"/><stop offset="1" stop-color="__ACC__" stop-opacity="0"/></radialGradient>
      <filter id="glow" x="-60%" y="-60%" width="220%" height="220%"><feGaussianBlur stdDeviation="7" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
    </defs>
    __HERO__
  </svg>
  <div class="veil"></div><div class="vig"></div>
  <div class="brand"><div class="logo">KZ</div><div class="wm">Kraze<span>Planet</span></div></div>
  <div class="tag">WEB SECURITY</div>
  <div class="title">__NAME__</div>
  <div class="rule"></div>
  <div class="kicker">Vulnerability guide &amp; hands-on labs</div>
<script>
const c=document.getElementById('fx'),x=c.getContext('2d');
let s=__SEED__; const rnd=()=>{s=(s*1103515245+12345)&0x7fffffff;return s/0x7fffffff;};
x.strokeStyle='rgba(180,210,230,0.05)';x.lineWidth=1;
for(let i=0;i<=22;i++){let gx=560+i*52;x.beginPath();x.moveTo(gx,540);x.lineTo(720+i*44,900);x.stroke();}
for(let j=0;j<7;j++){let gy=560+j*56;x.beginPath();x.moveTo(560,gy);x.lineTo(1600,gy+j*8);x.stroke();}
for(let i=0;i<160;i++){let px=540+rnd()*1060,py=rnd()*900,r=rnd()*2.6+0.4,a=rnd()*0.5+0.08;
  x.fillStyle='rgba(210,235,245,'+a+')';x.beginPath();x.arc(px,py,r,0,7);x.fill();}
x.font='22px Space Grotesk, monospace';
for(let i=0;i<34;i++){let px=560+rnd()*640,py=240+rnd()*470,a=rnd()*0.38+0.08;
  x.fillStyle='rgba(200,230,250,'+a+')';x.fillText(rnd()>0.5?'1':'0',px,py);}
</script>
</body></html>
'@

# ---- hero scenes (centered on the right, ~x 560-1360, y 260-660) ----
$H = [ordered]@{}
$H['authentication-bypass'] = @'
<g filter="url(#glow)">
  <rect x="980" y="430" width="300" height="230" rx="28" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7"/>
  <path d="M1025 430 V360 a105 105 0 0 1 205 -18" fill="none" stroke="url(#rim)" stroke-width="7"/>
  <circle cx="1130" cy="520" r="26" fill="none" stroke="__ACC__" stroke-width="7"/>
  <path d="M1130 542 V602" stroke="__ACC__" stroke-width="7" stroke-linecap="round"/>
  <g stroke="url(#rim)" stroke-width="7" fill="none" stroke-linecap="round"><circle cx="630" cy="545" r="36"/><path d="M664 556 H905"/><path d="M860 556 v28 M905 556 v28"/></g>
</g>
<circle cx="1130" cy="520" r="10" fill="url(#node)"/>
'@
$H['business-logic-errors'] = @'
<g fill="none" stroke="url(#rim)" stroke-width="7" filter="url(#glow)" stroke-linejoin="round">
  <circle cx="1080" cy="430" r="92"/><circle cx="1080" cy="430" r="34" fill="url(#cyl)"/>
  <g stroke-width="26" stroke="url(#rim)"><path d="M1080 320 v34 M1080 506 v34 M970 430 h34 M1156 430 h34 M1002 352 l24 24 M1134 484 l24 24 M1002 508 l24 -24 M1134 376 l24 -24"/></g>
  <circle cx="1270" cy="590" r="58"/><circle cx="1270" cy="590" r="22" fill="url(#cyl)"/>
</g>
<g fill="none" stroke="__ACC__" stroke-width="7" stroke-linecap="round" filter="url(#glow)"><path d="M620 470 H900"/><path d="M860 440 l40 30 -40 30"/><path d="M760 470 q60 90 150 110" stroke-dasharray="4 16"/></g>
'@
$H['content-discovery'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <path d="M980 400 h110 l26 30 h150 v180 h-286 z"/>
  <path d="M1000 470 h300 v150 h-300 z" fill="url(#cyl)"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="6" stroke-dasharray="3 14" stroke-linecap="round"><path d="M1020 505 h170 M1020 545 h240 M1020 585 h120"/></g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="8" stroke-linecap="round"><circle cx="700" cy="470" r="58"/><path d="M742 512 L820 590"/></g>
'@
$H['csrf'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="600" y="360" width="250" height="190" rx="16"/><path d="M600 398 h250" stroke="url(#rim)" stroke-width="5"/>
  <rect x="1050" y="470" width="250" height="190" rx="16"/><path d="M1050 508 h250" stroke="url(#rim)" stroke-width="5"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round"><path d="M855 470 C 960 470, 960 560, 1045 565"/><path d="M1010 540 l40 25 -40 25"/></g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="6"><circle cx="945" cy="505" r="34"/><path d="M930 505 l12 12 22 -26" stroke="__ACC__"/></g>
'@
$H['exploiting-default-credentials'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="980" y="400" width="320" height="220" rx="20"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="7" stroke-linecap="round"><path d="M1015 470 h150 M1015 520 h210 M1015 570 h120"/></g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="8" stroke-linecap="round"><circle cx="660" cy="500" r="40"/><path d="M700 512 H900"/><path d="M856 512 v30 M900 512 v30"/></g>
<circle cx="1230" cy="560" r="9" fill="url(#node)"/>
'@
$H['file-upload'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="990" y="470" width="300" height="180" rx="16"/><path d="M990 650 v34 h300 v-34" fill="none"/>
  <circle cx="1045" cy="560" r="9" fill="__ACC__" stroke="none"/><circle cx="1085" cy="560" r="9" fill="__ACC__" stroke="none"/>
</g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <path d="M1095 250 h120 l50 50 v130 h-170 z"/><path d="M1215 250 v50 h50" fill="none"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"><path d="M1140 500 V360"/><path d="M1095 405 l45 -45 45 45"/></g>
'@
$H['hidden-parameter-fuzzing'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="640" y="380" width="680" height="90" rx="45"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="6" stroke-linecap="round"><path d="M690 425 h170"/><circle cx="905" cy="425" r="4" fill="__ACC__"/><path d="M940 425 h120" stroke-dasharray="4 14"/></g>
<text x="1085" y="438" fill="__ACC__" font-family="monospace" font-size="42" font-weight="700" filter="url(#glow)">?=???</text>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="6" stroke-linecap="round"><path d="M700 540 h420 M700 590 h330 M700 640 h470"/></g>
<circle cx="905" cy="425" r="9" fill="url(#node)"/>
'@
$H['html-injection'] = @'
<text x="1120" y="500" fill="url(#rim)" font-family="monospace" font-size="230" font-weight="700" text-anchor="middle" filter="url(#glow)">&lt;/&gt;</text>
<g filter="url(#glow)" fill="url(#cyl)" stroke="__ACC__" stroke-width="6" stroke-dasharray="10 10"><rect x="980" y="540" width="280" height="110" rx="12"/></g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="6" stroke-linecap="round"><path d="M1005 580 h150 M1005 615 h210"/></g>
'@
$H['http-request-smuggling'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="620" y="400" width="130" height="150" rx="14"/><rect x="1230" y="340" width="110" height="130" rx="12"/><rect x="1230" y="520" width="110" height="130" rx="12"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round"><path d="M750 455 H1000"/><path d="M1000 455 C 1120 455, 1120 405, 1228 405"/><path d="M1000 455 C 1120 455, 1120 585, 1228 585"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="6"><rect x="960" y="425" width="80" height="60" rx="8"/></g>
<circle cx="1000" cy="455" r="9" fill="url(#node)"/>
'@
$H['improper-access-control'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <path d="M1130 310 l150 55 v150 c0 110 -80 170 -150 205 c-70 -35 -150 -95 -150 -205 v-150 z"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="12" stroke-linecap="round"><path d="M1070 440 l120 120 M1190 440 l-120 120"/></g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="7" stroke-linecap="round"><circle cx="650" cy="470" r="34"/><path d="M650 510 v70 M650 525 l-45 40 M650 525 l45 40"/><path d="M720 470 H880"/><path d="M845 452 l35 18 -35 18"/></g>
'@
$H['information-disclosure'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <path d="M960 470 h120 l26 -30 h150 v40 h-296 z"/><path d="M960 470 h296 l40 150 h-376 z"/>
</g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="__ACC__" stroke-width="5"><rect x="1030" y="360" width="120" height="150" rx="8" transform="rotate(10 1090 435)"/></g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="7" stroke-linecap="round"><path d="M560 470 q120 -110 240 0 q-120 110 -240 0z"/><circle cx="680" cy="470" r="34" fill="url(#cyl)"/><circle cx="680" cy="470" r="13" fill="__ACC__" stroke="none"/></g>
'@
$H['insecure-direct-object-reference'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="6" stroke-linejoin="round">
  <rect x="980" y="330" width="330" height="90" rx="12"/><rect x="980" y="440" width="330" height="90" rx="12"/><rect x="980" y="550" width="330" height="90" rx="12" stroke="__ACC__" stroke-width="8"/>
</g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="5" stroke-linecap="round"><path d="M1010 375 h40 M1090 375 h190 M1010 485 h40 M1090 485 h190 M1010 595 h40 M1090 595 h190" stroke="__ACC__"/></g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round"><path d="M640 595 H960"/><path d="M920 575 l40 20 -40 20"/></g>
<text x="620" y="500" fill="__ACC__" font-family="monospace" font-size="46" font-weight="700" filter="url(#glow)">id=</text>
'@
$H['local-file-inclusion'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <path d="M1080 420 h120 l26 30 h150 v180 h-296 z"/>
</g>
<text x="620" y="470" fill="__ACC__" font-family="monospace" font-size="60" font-weight="700" filter="url(#glow)">../../</text>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round" stroke-dasharray="2 18"><path d="M840 455 C 980 455, 1000 520, 1090 520"/></g>
<text x="1095" y="545" fill="url(#rim)" font-family="monospace" font-size="34" font-weight="700" filter="url(#glow)">/etc/passwd</text>
<circle cx="1090" cy="520" r="9" fill="url(#node)"/>
'@
$H['rate-limit'] = @'
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="7" stroke-linecap="round">
  <path d="M970 560 a180 180 0 1 1 320 0"/>
  <path d="M1000 540 l-18 -10 M1130 430 v-22 M1260 540 l18 -10"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="10" stroke-linecap="round"><path d="M1130 560 L1230 470"/></g>
<circle cx="1130" cy="560" r="16" fill="__ACC__" stroke="none" filter="url(#glow)"/>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="8" stroke-linecap="round"><path d="M600 420 H760 M600 470 H800 M600 520 H740 M600 570 H820"/><path d="M760 420 l30 0 0 0 M820 570 l0 0"/><path d="M780 395 l34 25 -34 25 M820 445 l34 25 -34 25 M760 495 l34 25 -34 25 M840 545 l34 25 -34 25" stroke="__ACC__"/></g>
'@
$H['oauth-misconfiguration'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="610" y="400" width="170" height="170" rx="20"/><rect x="1180" y="400" width="170" height="170" rx="20"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round"><path d="M780 485 H1180"/><circle cx="980" cy="485" r="40" fill="url(#cyl)"/><path d="M962 485 l14 16 26 -34" /></g>
<text x="980" y="600" fill="__ACC__" font-family="monospace" font-size="34" font-weight="700" text-anchor="middle" filter="url(#glow)">token</text>
<circle cx="1180" cy="485" r="9" fill="url(#node)"/>
'@
$H['open-redirect'] = @'
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="9" stroke-linecap="round" stroke-linejoin="round">
  <path d="M600 460 H980"/>
  <path d="M980 460 C 1120 460, 1120 600, 1280 600"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"><path d="M1230 570 l55 30 -55 30"/></g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="5" stroke-dasharray="4 18"><path d="M980 460 H1300"/></g>
<circle cx="980" cy="460" r="12" fill="url(#node)"/>
<path d="M1300 345 l28 48 -56 0 z" fill="__ACC__" stroke="none" filter="url(#glow)"/>
'@
$H['privilege-escalation'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="640" y="580" width="140" height="80"/><rect x="780" y="500" width="140" height="160"/><rect x="920" y="420" width="140" height="240"/><rect x="1060" y="330" width="140" height="330"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"><path d="M700 560 L850 480 L990 400 L1130 310"/><path d="M1090 310 h40 v40"/></g>
<path d="M1130 250 l20 44 46 6 -33 33 8 46 -41 -22 -41 22 8 -46 -33 -33 46 -6 z" fill="__ACC__" stroke="none" filter="url(#glow)"/>
'@
$H['race-condition'] = @'
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="9" stroke-linecap="round"><path d="M600 440 H1180"/><path d="M1130 410 l55 30 -55 30"/></g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="9" stroke-linecap="round"><path d="M600 560 H1180"/><path d="M1130 530 l55 30 -55 30"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7"><circle cx="1290" cy="500" r="92"/><path d="M1290 500 V445 M1290 500 l40 26" stroke="__ACC__" stroke-linecap="round"/><path d="M1290 398 v-26" stroke="url(#rim)"/></g>
<circle cx="1180" cy="440" r="8" fill="url(#node)"/><circle cx="1180" cy="560" r="8" fill="url(#node)"/>
'@
$H['remote-code-execution'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="820" y="330" width="500" height="340" rx="22"/><path d="M820 398 h500" stroke="url(#rim)" stroke-width="5"/>
  <circle cx="860" cy="364" r="9" fill="__ACC__" stroke="none"/><circle cx="892" cy="364" r="9" fill="__ACC__" stroke="none"/><circle cx="924" cy="364" r="9" fill="__ACC__" stroke="none"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="10" stroke-linecap="round" stroke-linejoin="round"><path d="M870 470 l70 60 -70 60"/><path d="M980 560 h150"/></g>
'@
$H['remote-file-inclusion'] = @'
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="6"><circle cx="680" cy="470" r="92"/><path d="M588 470 h184 M680 378 v184 M612 415 q68 40 136 0 M612 525 q68 -40 136 0" stroke-width="4"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round"><rect x="1120" y="400" width="210" height="190" rx="14"/><circle cx="1160" cy="440" r="8" fill="__ACC__" stroke="none"/><circle cx="1190" cy="440" r="8" fill="__ACC__" stroke="none"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="__ACC__" stroke-width="6" stroke-linejoin="round"><path d="M860 420 h70 l24 26 v120 h-94 z"/></g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round"><path d="M960 490 H1118"/><path d="M1078 468 l40 22 -40 22"/></g>
'@
$H['server-side-request-forgery'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7" stroke-linejoin="round">
  <rect x="640" y="390" width="200" height="220" rx="16"/><path d="M640 450 h200 M640 540 h200" stroke="url(#rim)" stroke-width="4"/>
  <circle cx="676" cy="420" r="7" fill="__ACC__" stroke="none"/><circle cx="676" cy="500" r="7" fill="__ACC__" stroke="none"/>
</g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="8" stroke-linecap="round"><path d="M840 500 C 1020 500, 1020 420, 1180 420"/><path d="M1140 398 l40 22 -40 22"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="6"><circle cx="1240" cy="420" r="44"/><circle cx="1240" cy="580" r="44"/><circle cx="1120" cy="600" r="40"/><path d="M1240 464 v72 M1240 580 l-80 10" stroke="__ACC__" stroke-width="4"/></g>
'@
$H['server-side-template-injection'] = @'
<text x="1130" y="520" fill="url(#rim)" font-family="monospace" font-size="240" font-weight="700" text-anchor="middle" filter="url(#glow)">{{ }}</text>
<text x="1130" y="505" fill="__ACC__" font-family="monospace" font-size="70" font-weight="700" text-anchor="middle" filter="url(#glow)">7*7</text>
<text x="1130" y="650" fill="__ACC__" font-family="monospace" font-size="44" font-weight="700" text-anchor="middle" filter="url(#glow)">= 49</text>
<path d="M700 470 l18 40 42 4 -30 30 8 44 -38 -22 -38 22 8 -44 -30 -30 42 -4 z" fill="__ACC__" stroke="none" filter="url(#glow)"/>
'@
$H['sql-injection'] = @'
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="3" opacity="0.85"><path d="M560 300 C 780 300, 900 380, 1120 390"/><path d="M520 470 C 760 470, 900 450, 1120 450"/><path d="M560 660 C 790 660, 920 530, 1120 510"/></g>
<g filter="url(#glow)"><g transform="translate(1120,300)"><ellipse cx="0" cy="0" rx="200" ry="62" fill="#0b2a2f" stroke="url(#rim)" stroke-width="4"/><path d="M-200 0 V300 a200 62 0 0 0 400 0 V0" fill="url(#cyl)" stroke="url(#rim)" stroke-width="4"/><path d="M-200 100 a200 62 0 0 0 400 0" fill="none" stroke="url(#rim)" stroke-width="3" opacity="0.7"/><path d="M-200 200 a200 62 0 0 0 400 0" fill="none" stroke="url(#rim)" stroke-width="3" opacity="0.7"/></g></g>
<g fill="url(#node)"><circle cx="1120" cy="390" r="9"/><circle cx="1120" cy="450" r="9"/><circle cx="1120" cy="510" r="9"/></g>
'@
$H['subdomain-takeovers'] = @'
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="6"><circle cx="1120" cy="470" r="120"/><path d="M1000 470 h240 M1120 350 v240 M1035 395 q85 55 170 0 M1035 545 q85 -55 170 0" stroke-width="4"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="6"><circle cx="760" cy="380" r="40"/><circle cx="700" cy="560" r="40"/><circle cx="930" cy="610" r="40"/></g>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="5" stroke-dasharray="3 14"><path d="M800 380 H1010 M740 560 L1010 500 M965 600 L1030 540"/></g>
<g filter="url(#glow)" fill="__ACC__" stroke="none"><path d="M700 560 v-70 l70 22 -70 22z" transform="translate(-6,-4)"/></g><path d="M700 490 v140" stroke="url(#rim)" stroke-width="6" stroke-linecap="round" filter="url(#glow)"/>
'@
$H['username-email-enumeration'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="6" stroke-linejoin="round">
  <rect x="980" y="330" width="340" height="90" rx="12"/><rect x="980" y="440" width="340" height="90" rx="12"/><rect x="980" y="550" width="340" height="90" rx="12"/>
</g>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="5"><circle cx="1025" cy="375" r="17"/><circle cx="1025" cy="485" r="17"/><circle cx="1025" cy="595" r="17"/><path d="M1070 370 h200 M1070 390 h150 M1070 480 h200 M1070 500 h150 M1070 590 h200 M1070 610 h150" stroke="__ACC__" stroke-width="4"/></g>
<path d="M1280 360 l14 14 26 -30" stroke="__ACC__" stroke-width="7" fill="none" stroke-linecap="round" filter="url(#glow)"/>
<path d="M1280 580 l34 34 M1314 580 l-34 34" stroke="__ACC__" stroke-width="6" fill="none" stroke-linecap="round" filter="url(#glow)"/>
<g filter="url(#glow)" fill="none" stroke="url(#rim)" stroke-width="8" stroke-linecap="round"><circle cx="680" cy="470" r="52"/><path d="M718 508 L800 590"/></g>
'@
$H['web-cache-poisoning'] = @'
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="7"><ellipse cx="1080" cy="380" rx="150" ry="46"/><path d="M930 380 V520 a150 46 0 0 0 300 0 V380" fill="url(#cyl)"/><path d="M930 450 a150 46 0 0 0 300 0" fill="none" stroke="url(#rim)" stroke-width="3"/></g>
<path d="M1080 540 c -26 36 -26 60 0 60 c 26 0 26 -24 0 -60z" fill="__ACC__" stroke="none" filter="url(#glow)"/>
<g filter="url(#glow)" fill="none" stroke="__ACC__" stroke-width="7" stroke-linecap="round"><path d="M1080 640 V700 M1080 700 L930 760 M1080 700 L1230 760 M1080 700 V770"/></g>
<g filter="url(#glow)" fill="url(#cyl)" stroke="url(#rim)" stroke-width="5"><rect x="890" y="760" width="80" height="60" rx="8"/><rect x="1040" y="770" width="80" height="60" rx="8"/><rect x="1190" y="760" width="80" height="60" rx="8"/></g>
'@

# ---- render loop ----
$keys = @($H.Keys)
$n = $keys.Count
for ($i=0; $i -lt $n; $i++) {
  $stem = $keys[$i]
  $name = (Get-Culture).TextInfo.ToTitleCase(($stem -replace '-',' '))
  # friendly display names
  $disp = @{ 'csrf'='Cross-Site Request Forgery'; 'file-upload'='File Upload Vulnerabilities'; 'rate-limit'='No Rate Limiting';
    'authentication-bypass'='Authentication Bypass';'business-logic-errors'='Business Logic Errors';'content-discovery'='Content Discovery';
    'exploiting-default-credentials'='Exploiting Default Credentials';'hidden-parameter-fuzzing'='Hidden Parameter Fuzzing';'html-injection'='HTML Injection';
    'http-request-smuggling'='HTTP Request Smuggling';'improper-access-control'='Improper Access Control';'information-disclosure'='Information Disclosure';
    'insecure-direct-object-reference'='Insecure Direct Object Reference';'local-file-inclusion'='Local File Inclusion';'oauth-misconfiguration'='OAuth Misconfiguration';
    'open-redirect'='Open Redirect';'privilege-escalation'='Privilege Escalation';'race-condition'='Race Condition';'remote-code-execution'='Remote Code Execution';
    'remote-file-inclusion'='Remote File Inclusion';'server-side-request-forgery'='Server-Side Request Forgery';'server-side-template-injection'='Server-Side Template Injection';
    'sql-injection'='SQL Injection';'subdomain-takeovers'='Subdomain Takeovers';'username-email-enumeration'='Username / Email Enumeration';'web-cache-poisoning'='Web Cache Poisoning' }
  if ($disp.ContainsKey($stem)) { $name = $disp[$stem] }
  $len = $name.Length
  $fs = if ($len -le 15) {104} elseif ($len -le 22) {86} elseif ($len -le 30) {70} else {60}
  $hue = [int]($i * (360.0/$n))
  $acc  = HslHex $hue 85 62
  $acc2 = HslHex ($hue+34) 85 66
  $bg1  = HslHex $hue 52 13
  $bg2  = HslHex ($hue+40) 46 8
  $seed = 10000 + $i*777 + 13

  $html = $tmpl.Replace('__HERO__', $H[$stem])
  $html = $html.Replace('__NAME__',$name).Replace('__FS__',"$fs").Replace('__SEED__',"$seed").Replace('__ACC2__',$acc2).Replace('__ACC__',$acc).Replace('__BG1__',$bg1).Replace('__BG2__',$bg2)
  $hf = Join-Path $out "$stem.html"
  [System.IO.File]::WriteAllText($hf, $html, (New-Object System.Text.UTF8Encoding($false)))
  $png = Join-Path $out "$stem.png"
  if (Test-Path $png) { Remove-Item $png -Force }
  $a = "--headless=new --disable-gpu --hide-scrollbars --no-sandbox --window-size=1600,900 --force-device-scale-factor=1 --virtual-time-budget=9000 --user-data-dir=`"$prof`" --screenshot=`"$png`" `"file:///$($hf -replace '\\','/')`""
  $p = Start-Process -FilePath $edge -ArgumentList $a -PassThru -WindowStyle Hidden
  if (-not $p.WaitForExit(30000)) { $p.Kill() }
  Start-Sleep -Milliseconds 250
  if (Test-Path $png) { "OK  $stem  ($([math]::Round((Get-Item $png).Length/1kb)) KB)" } else { "FAIL $stem" }
}
"DONE: $n covers -> $out"
