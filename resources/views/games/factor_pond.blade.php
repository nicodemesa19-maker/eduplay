@extends('layouts.app')
@section('hide-nav', true)
@section('content')
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@700;800;900&family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
html,body{width:100%;height:100%;overflow:hidden;font-family:'Inter',sans-serif;}
button{-webkit-tap-highlight-color:transparent;}
#gw{position:fixed;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;overflow:hidden;z-index:10;background:linear-gradient(180deg,#0d5c63 0%,#0a4a52 40%,#052d33 100%);}
#gw::before{content:'';position:absolute;inset:0;pointer-events:none;z-index:0;background:repeating-linear-gradient(90deg,rgba(255,255,255,.025) 0px,rgba(255,255,255,.06) 20px,transparent 40px,transparent 80px);animation:shimmer 14s linear infinite;}
@keyframes shimmer{0%{transform:translateX(-80px)}100%{transform:translateX(80px)}}
.orb{position:absolute;border-radius:50%;pointer-events:none;filter:blur(70px);z-index:0;}
.orb1{width:450px;height:350px;background:radial-gradient(#00c9b1,transparent);top:-80px;left:-100px;opacity:.18;animation:orbD 22s ease-in-out infinite alternate;}
.orb2{width:380px;height:280px;background:radial-gradient(#0891b2,transparent);bottom:0;right:-80px;opacity:.2;animation:orbD 18s ease-in-out infinite alternate-reverse;}
.orb3{width:260px;height:200px;background:radial-gradient(#14b8a6,transparent);bottom:30%;left:10%;opacity:.12;animation:orbD 15s ease-in-out infinite alternate;}
@keyframes orbD{from{transform:translate(0,0)}to{transform:translate(24px,16px)}}

#gw>*:not(.orb):not(.overlay):not(.pause-overlay):not(#wrongOverlay){position:relative;z-index:1;}

@keyframes fadeUp{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
@keyframes flt{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
@keyframes popIn{from{transform:scale(0)}to{transform:scale(1)}}


/* ============================================================
   FLASH CARD SYSTEM — ALWAYS ON TOP
   ============================================================ */
.overlay, .fc-overlay {
    position: fixed !important;
    inset: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    background: rgba(2, 14, 20, 0.94) !important;
    backdrop-filter: blur(20px) !important;
    -webkit-backdrop-filter: blur(20px) !important;
    z-index: 999999 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 16px !important;
    animation: fadeUp 0.25s cubic-bezier(.34,1.56,.64,1);
    overflow: hidden !important;
}
.overlay.hidden, .fc-overlay.hidden {
    display: none !important;
}

.fc-deck {
    position: relative;
    width: 100%;
    max-width: 780px;
    margin: auto;
}

.fc-deck-stack-1 {
    position: absolute;
    inset: 10px 18px -10px;
    background: rgba(13, 148, 136, 0.22);
    border: 1.5px solid rgba(94, 234, 212, 0.22);
    border-radius: 26px;
    transform: rotate(-2.8deg);
    z-index: 1;
    pointer-events: none;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6);
}
.fc-deck-stack-2 {
    position: absolute;
    inset: 5px 8px -5px;
    background: rgba(5, 34, 42, 0.88);
    border: 1.5px solid rgba(94, 234, 212, 0.35);
    border-radius: 26px;
    transform: rotate(2deg);
    z-index: 2;
    pointer-events: none;
    box-shadow: 0 20px 45px rgba(0, 0, 0, 0.7);
}

.fc-card {
    position: relative;
    z-index: 3;
    background: linear-gradient(165deg, rgba(8, 38, 46, 0.98) 0%, rgba(4, 20, 26, 0.99) 100%);
    border: 2px solid rgba(94, 234, 212, 0.5);
    border-radius: 26px;
    padding: 30px 34px 26px;
    box-shadow: 0 25px 70px rgba(0, 0, 0, 0.85), 0 0 40px rgba(20, 184, 166, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.15);
    overflow: hidden;
    text-align: center;
}
.fc-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3.5px;
    background: linear-gradient(90deg, #5eead4 0%, #22d3ee 35%, #fbbf24 70%, #f43f5e 100%);
}

.fc-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 12px;
}
.fc-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(20, 184, 166, 0.18);
    border: 1px solid rgba(94, 234, 212, 0.4);
    border-radius: 99px;
    padding: 4px 12px;
    font-size: 1.0rem;
    font-weight: 800;
    color: #5eead4;
    letter-spacing: 1.2px;
    text-transform: uppercase;
}
.fc-quick-action-btn {
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: rgba(204, 251, 241, 0.9);
    border-radius: 99px;
    padding: 4px 12px;
    font-family: 'Space Grotesk', sans-serif;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all 0.2s ease;
    white-space: nowrap;
}
.fc-quick-action-btn:hover {
    background: rgba(13, 148, 136, 0.3);
    border-color: rgba(94, 234, 212, 0.5);
    color: #fff;
}
.fc-quick-action-btn.is-close {
    width: 32px;
    height: 32px;
    padding: 0;
    justify-content: center;
    font-size: 1.2rem;
    border-radius: 10px;
}
.fc-quick-action-btn.is-close:hover {
    background: rgba(239, 68, 68, 0.25);
    border-color: rgba(239, 68, 68, 0.5);
    color: #fff;
}

.fc-slide {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 300px;
    animation: fcSlideIn 0.25s cubic-bezier(.34,1.56,.64,1);
}
.fc-slide.hidden {
    display: none !important;
}
@keyframes fcSlideIn {
    from { opacity: 0; transform: scale(0.96) translateY(6px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

.fc-title {
    font-family: 'Space Grotesk', sans-serif !important;
    font-size: 1.65rem !important;
    font-weight: 900 !important;
    margin: 0 0 6px !important;
    letter-spacing: -0.3px;
    display: flex;
    align-items: center;
    gap: 8px;
    justify-content: center;
}
.fc-desc {
    font-size: 1.02rem;
    color: rgba(204, 251, 241, 0.85);
    line-height: 1.4;
    margin: 0 auto 12px;
    max-width: 440px;
}

.fc-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    width: 100%;
}

.fc-tip {
    background: rgba(20, 184, 166, 0.12);
    border: 1px solid rgba(94, 234, 212, 0.3);
    border-radius: 10px;
    padding: 6px 12px;
    font-size: 1.1rem;
    color: #ccfbf1;
    width: 100%;
    text-align: center;
    line-height: 1.35;
}
.fc-tip b { color: #5eead4; }
.fc-tip.touch-tip { display: none; }
@media (hover: none) and (pointer: coarse) {
    .fc-tip.kbd-tip { display: none; }
    .fc-tip.touch-tip { display: block; }
}

.fc-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-top: 14px;
    margin-top: 6px;
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    width: 100%;
}
.fc-nav-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255, 255, 255, 0.07);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: #fff;
    padding: 8px 16px;
    border-radius: 11px;
    font-family: 'Space Grotesk', sans-serif;
    font-size: 1.15rem;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.2s ease;
    touch-action: manipulation;
}
.fc-nav-btn:hover:not(:disabled) {
    background: rgba(255, 255, 255, 0.14);
    transform: translateY(-1px);
}
.fc-nav-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
}
.fc-nav-btn.primary {
    background: linear-gradient(135deg, #0d9488 0%, #0891b2 100%);
    border: none;
    box-shadow: 0 4px 14px rgba(13, 148, 136, 0.45);
}
.fc-nav-btn.primary:hover {
    box-shadow: 0 6px 20px rgba(13, 148, 136, 0.65);
    transform: translateY(-2px);
}

.fc-dots {
    display: flex;
    align-items: center;
    gap: 6px;
}
.fc-dot {
    width: 8px;
    height: 8px;
    border-radius: 99px;
    background: rgba(255, 255, 255, 0.22);
    border: none;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(.34,1.56,.64,1);
    padding: 0;
}
.fc-dot.active {
    width: 22px;
    background: #5eead4;
    box-shadow: 0 0 10px rgba(94, 234, 212, 0.7);
}

/* ===== Lean tutorial ===== */
.fc-big{font-size:3.2rem;line-height:1;animation:flt 2.4s ease-in-out infinite;}
.fc-short{font-size:1.25rem;font-weight:800;color:#fff;font-family:'Space Grotesk',sans-serif;}
.fc-tile{background:rgba(255,255,255,.05);border:2px solid rgba(94,234,212,.3);border-radius:16px;padding:16px 10px;text-align:center;}
.fc-tile .fc-big{font-size:2.4rem;margin-bottom:6px;animation:none;}
.fc-tile .fc-short{font-size:1.1rem;}
.fc-eg{margin-top:8px;font-family:'Space Grotesk',sans-serif;font-size:1.25rem;font-weight:900;color:#fbbf24;}
.try-strip{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin:10px 0;}
.try-fish{width:66px;height:66px;border-radius:50%;background:rgba(20,184,166,.18);border:2px solid rgba(94,234,212,.5);color:#67e8f9;font:900 26px 'Space Grotesk',sans-serif;cursor:pointer;transition:transform .15s;touch-action:manipulation;animation:flt 2.2s ease-in-out infinite;}
.try-fish:nth-child(even){animation-delay:-1s;}
.try-fish:hover{transform:scale(1.12);}
.try-fish.ok{background:rgba(52,211,153,.3);border-color:#34d399;color:#fff;animation:correctB .5s ease;}
.try-fish.no{background:rgba(248,113,113,.25);border-color:#f87171;color:#fff;animation:shakeF .4s ease;}
#tryMsg{min-height:34px;font-size:1.2rem;font-weight:800;color:#5eead4;text-align:center;}
.hearts-row{font-size:2rem;letter-spacing:4px;}

/* ============================================================
   GAME SCREEN & HUD
   ============================================================ */
#gameScreen{display:none;width:100%;height:100%;flex-direction:column;align-items:center;justify-content:center;padding:12px 18px;}
.gi{width:100%;max-width:1280px;display:flex;flex-direction:column;gap:10px;}

#hud {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    background: linear-gradient(135deg, rgba(8, 48, 56, 0.94), rgba(5, 28, 44, 0.94));
    border: 1.5px solid rgba(94, 234, 212, 0.32);
    border-radius: 18px;
    padding: 10px 20px;
    backdrop-filter: blur(22px);
    box-shadow: 0 10px 32px rgba(0,0,0,0.4), inset 0 1px 0 rgba(255,255,255,0.08);
    position: relative;
    overflow: hidden;
}
#hud::before{content:'';position:absolute;top:0;left:0;right:0;height:1.5px;background:linear-gradient(90deg,transparent,rgba(94,234,212,.7),transparent);opacity:.7;}

.hp{display:flex;flex-direction:column;gap:2px;}
.hl{font-size:13px;font-weight:800;letter-spacing:2px;text-transform:uppercase;background:linear-gradient(90deg,#5eead4,#22d3ee);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.hv{font-size:26px;font-weight:900;color:#fff;line-height:1;font-family:'Space Grotesk',sans-serif;letter-spacing:-.02em;}
.hv.rose{font-size:22px;letter-spacing:2px;line-height:1.2;}

.hc{display:flex;flex-direction:column;align-items:center;gap:3px;}
.lvlbadge{display:inline-flex;align-items:center;gap:6px;background:linear-gradient(135deg,rgba(20,184,166,.28),rgba(8,145,178,.22));border:1.5px solid rgba(94,234,212,.55);border-radius:99px;padding:4px 16px;font-size:16px;font-weight:900;color:#ccfbf1;font-family:'Space Grotesk',sans-serif;letter-spacing:.5px;box-shadow:0 4px 14px rgba(13,148,136,.3),inset 0 1px 0 rgba(255,255,255,.15);text-shadow:0 0 10px rgba(94,234,212,.6);}
.hs-sub{font-size:14px;color:rgba(204,251,241,.65);font-weight:700;letter-spacing:1px;text-transform:uppercase;}
.score-pill-chip{color:#fbbf24;font-weight:900;font-size:15px;margin-left:4px;}

.eduplay-game-nav {
    display: flex;
    gap: 7px;
    align-items: center;
    flex-shrink: 0;
}
.eduplay-nav-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 7px 12px;
    border-radius: 11px;
    font-size: 16px;
    font-weight: 700;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all .18s cubic-bezier(.34,1.56,.64,1);
    text-decoration: none;
    font-family: 'Inter', sans-serif;
    white-space: nowrap;
    touch-action: manipulation;
}
.eduplay-nav-btn:hover {
    transform: translateY(-2px);
}
.eduplay-nav-btn:active {
    transform: scale(.96);
}
.eduplay-btn-help {
    background: rgba(34, 211, 238, 0.15);
    color: #67e8f9;
    border-color: rgba(34, 211, 238, 0.35);
}
.eduplay-btn-help:hover {
    background: rgba(34, 211, 238, 0.28);
    box-shadow: 0 6px 18px rgba(34, 211, 238, 0.3);
    color: #fff;
}
.eduplay-btn-pause {
    background: rgba(20, 184, 166, 0.15);
    color: #5eead4;
    border-color: rgba(20, 184, 166, 0.35);
}
.eduplay-btn-pause:hover {
    background: rgba(20, 184, 166, 0.28);
    box-shadow: 0 6px 18px rgba(20, 184, 166, 0.3);
    color: #fff;
}
.eduplay-btn-pause.paused {
    background: rgba(251, 191, 36, 0.2);
    color: #fde68a;
    border-color: rgba(251, 191, 36, 0.45);
}
.eduplay-btn-fs {
    background: rgba(255, 255, 255, 0.08);
    color: rgba(255, 255, 255, 0.8);
    border-color: rgba(255, 255, 255, 0.16);
}
.eduplay-btn-fs:hover {
    background: rgba(255, 255, 255, 0.16);
    color: #fff;
}
.eduplay-btn-map {
    background: rgba(255, 255, 255, 0.08);
    color: rgba(255, 255, 255, 0.8);
    border-color: rgba(255, 255, 255, 0.16);
}
.eduplay-btn-map:hover {
    background: rgba(255, 255, 255, 0.16);
    color: #fff;
}
.eduplay-btn-exit {
    background: rgba(239, 68, 68, 0.15);
    color: #fca5a5;
    border-color: rgba(239, 68, 68, 0.35);
}
.eduplay-btn-exit:hover {
    background: rgba(239, 68, 68, 0.28);
    color: #fff;
    box-shadow: 0 6px 18px rgba(239, 68, 68, 0.3);
}

#ptrack{position:relative;width:100%;height:10px;background:rgba(0,0,0,.35);border-radius:99px;overflow:visible;border:1px solid rgba(94,234,212,.16);box-shadow:inset 0 2px 6px rgba(0,0,0,.5);}
#pfill{height:100%;width:0%;background:linear-gradient(90deg,#0d9488,#22d3ee,#67e8f9);border-radius:99px;transition:width .5s cubic-bezier(.34,1.56,.64,1);box-shadow:0 0 14px rgba(34,211,238,.7),inset 0 1px 0 rgba(255,255,255,.4);position:relative;}
#pfill::after{content:'';position:absolute;right:-1px;top:50%;transform:translateY(-50%);width:12px;height:12px;border-radius:50%;background:#67e8f9;box-shadow:0 0 10px rgba(103,232,249,1),0 0 20px rgba(34,211,238,.7);transition:opacity .3s;}
#pmeta{display:flex;justify-content:space-between;font-size:14px;color:rgba(255,255,255,.45);margin-top:4px;font-weight:700;letter-spacing:.5px;padding:0 4px;}

#mission{background:linear-gradient(135deg,rgba(8,48,56,.92),rgba(5,28,44,.92));border:1.5px solid rgba(94,234,212,.32);border-radius:16px;padding:11px 18px;display:flex;align-items:center;justify-content:space-between;gap:14px;backdrop-filter:blur(18px);box-shadow:0 10px 30px rgba(0,0,0,.35),inset 0 1px 0 rgba(255,255,255,.07);position:relative;overflow:hidden;}
#mission::before{content:'';position:absolute;left:0;top:0;bottom:0;width:4px;background:linear-gradient(180deg,#22d3ee,#0d9488);opacity:.85;}
.mission-info{display:flex;flex-direction:column;gap:2px;padding-left:6px;}
.mission-tag{font-size:13px;font-weight:800;letter-spacing:2px;text-transform:uppercase;color:#5eead4;}
.mission-txt{font-size:19px;font-weight:800;color:#fff;text-shadow:0 0 16px rgba(94,234,212,.45);font-family:'Space Grotesk',sans-serif;letter-spacing:-.01em;}
#castBtn{background:linear-gradient(135deg,#f97316,#ef4444);color:#fff;font-size:17px;font-weight:900;padding:10px 24px;border-radius:11px;border:none;cursor:pointer;box-shadow:0 5px 18px rgba(249,115,22,.5),inset 0 1px 0 rgba(255,255,255,.25);transition:transform .15s cubic-bezier(.34,1.56,.64,1),box-shadow .15s;font-family:'Space Grotesk',sans-serif;letter-spacing:.3px;white-space:nowrap;flex-shrink:0;touch-action:manipulation;}
#castBtn:hover{transform:translateY(-2px) scale(1.03);box-shadow:0 8px 24px rgba(249,115,22,.7),inset 0 1px 0 rgba(255,255,255,.3);}
#castBtn:active{transform:scale(.97);}
#castBtn:disabled{opacity:.5;cursor:not-allowed;transform:none;}

/* ============================================================
   POND & FISH
   ============================================================ */
#pond{position:relative;width:100%;height:clamp(340px, 60vh, 580px);border-radius:24px;overflow:hidden;background:radial-gradient(ellipse at 30% 22%,rgba(120,255,240,.10),transparent 55%),radial-gradient(ellipse at 78% 78%,rgba(0,220,220,.16),transparent 55%),linear-gradient(180deg,#0e9aa6 0%,#0a7682 30%,#065560 60%,#023a44 100%);border:2px solid rgba(94,234,212,.28);box-shadow:0 22px 60px rgba(0,30,30,.7),0 0 0 1px rgba(94,234,212,.08) inset,0 0 90px rgba(34,211,238,.14),inset 0 0 70px rgba(0,0,0,.28),inset 0 8px 30px rgba(255,255,255,.06);}
#pond::before{content:'';position:absolute;inset:0;z-index:0;pointer-events:none;background:radial-gradient(ellipse 160px 50px at 22% 42%,rgba(255,255,255,.09),transparent),radial-gradient(ellipse 110px 40px at 62% 26%,rgba(255,255,255,.07),transparent),radial-gradient(ellipse 140px 45px at 82% 62%,rgba(255,255,255,.09),transparent),radial-gradient(ellipse 130px 40px at 40% 82%,rgba(255,255,255,.06),transparent);animation:caustic 8s ease-in-out infinite alternate;}
@keyframes caustic{from{opacity:.6;transform:translateX(-10px)}to{opacity:1;transform:translateX(10px)}}
#pond::after{content:'';position:absolute;inset:0;z-index:1;pointer-events:none;background:radial-gradient(ellipse at 50% 120%,transparent 45%,rgba(0,10,18,.45) 100%);}

.pond-decor{position:absolute;inset:0;pointer-events:none;z-index:1;overflow:hidden;}
.pond-decor svg{display:block;}
.pond-decor .rays{position:absolute;inset:-10% -10% 0 -10%;background:linear-gradient(118deg, rgba(255,255,255,0) 34%, rgba(255,255,255,.055) 36%, rgba(255,255,255,0) 38%),linear-gradient(118deg, rgba(255,255,255,0) 52%, rgba(255,255,255,.04) 54%, rgba(255,255,255,0) 56%),linear-gradient(118deg, rgba(255,255,255,0) 68%, rgba(255,255,255,.05) 70%, rgba(255,255,255,0) 72%),linear-gradient(118deg, rgba(255,255,255,0) 82%, rgba(255,255,255,.03) 84%, rgba(255,255,255,0) 86%);animation:raysShift 11s ease-in-out infinite alternate;mix-blend-mode:screen;}
@keyframes raysShift{0%{opacity:.55;transform:translateX(-14px);}100%{opacity:1;transform:translateX(14px);}}
.reed{position:absolute;bottom:0;width:6px;border-radius:50% 50% 6px 6px / 40px 40px 2px 2px;transform-origin:bottom center;background:linear-gradient(to top,rgba(6,40,26,.9) 0%,rgba(20,80,48,.85) 40%,rgba(52,130,72,.75) 75%,rgba(90,170,100,.55) 100%);animation:reedSway var(--d,4s) ease-in-out infinite alternate;animation-delay:var(--dl,0s);filter:blur(.3px);pointer-events:none;}
@keyframes reedSway{from{transform:rotate(-7deg) skewX(3deg);}to{transform:rotate(7deg) skewX(-3deg);}}
.lily{position:absolute;pointer-events:none;animation:lilySway var(--ls,7s) ease-in-out infinite alternate;animation-delay:var(--ld,0s);filter:drop-shadow(0 5px 10px rgba(0,0,0,.45)) drop-shadow(0 0 4px rgba(0,0,0,.3));transform-origin:50% 50%;opacity:.97;}
@keyframes lilySway{from{transform:translateY(0) rotate(-3deg);}to{transform:translateY(-4px) rotate(3deg);}}
.pond-decor .rocks{position:absolute;left:0;right:0;bottom:0;width:100%;height:70px;opacity:.9;}

.turtle{position:absolute;width:86px;height:64px;pointer-events:none;z-index:2;opacity:.95;filter:drop-shadow(0 8px 16px rgba(0,0,0,.45)) drop-shadow(0 0 8px rgba(0,0,0,.25));animation:turtleSwim var(--tdur,44s) linear infinite;animation-delay:var(--tdelay,0s);will-change:left,transform;}
.turtle-svg{width:100%;height:100%;display:block;overflow:visible;}
.turtle-flipper{transform-box:fill-box;transform-origin:right center;animation:turtleFlap 2.6s ease-in-out infinite alternate;animation-delay:var(--flapDelay,0s);}
@keyframes turtleFlap{from{transform:rotate(-22deg) scale(.9,1);}to{transform:rotate(14deg) scale(1.05,1);}}
@keyframes turtleSwim{
    0%   {left:-110px;transform:translateY(0) scaleX(1);}
    25%  {transform:translateY(-10px) scaleX(1);}
    49.9%{left:calc(100% + 20px);transform:translateY(0) scaleX(1);}
    50%  {left:calc(100% + 20px);transform:translateY(0) scaleX(-1);}
    75%  {transform:translateY(-10px) scaleX(-1);}
    99.9%{left:-110px;transform:translateY(0) scaleX(-1);}
    100% {left:-110px;transform:translateY(0) scaleX(1);}
}
.dragonfly{position:absolute;width:38px;height:30px;pointer-events:none;z-index:4;filter:drop-shadow(0 4px 8px rgba(0,0,0,.4));animation:dragonflyHover var(--ddur,7s) ease-in-out infinite;animation-delay:var(--ddelay,0s);}
.dragonfly-svg{width:100%;height:100%;display:block;overflow:visible;}
.df-wing{transform-box:fill-box;transform-origin:50% 50%;animation:dfWing .1s linear infinite alternate;}
.df-wing-2,.df-wing-4{animation-delay:-.05s;}
@keyframes dfWing{from{transform:scaleY(.6) scaleX(.94);opacity:.65;}to{transform:scaleY(1.08) scaleX(1.02);opacity:1;}}
@keyframes dragonflyHover{
    0%,100%{transform:translate(0,0) rotate(0deg);}
    20%{transform:translate(28px,-15px) rotate(5deg);}
    40%{transform:translate(-18px,-22px) rotate(-6deg);}
    60%{transform:translate(22px,13px) rotate(7deg);}
    80%{transform:translate(-26px,9px) rotate(-5deg);}
}
.snail{position:absolute;width:48px;height:36px;pointer-events:none;z-index:2;filter:drop-shadow(0 4px 6px rgba(0,0,0,.55));}
.snail-svg{width:100%;height:100%;display:block;overflow:visible;}
.snail-ant{transform-box:fill-box;transform-origin:0% 100%;animation:antWiggle 2.2s ease-in-out infinite alternate;}
@keyframes antWiggle{from{transform:rotate(-8deg);}to{transform:rotate(8deg);}}

/* Fish (~125px desktop, ~96px on phones) */
.fish {
    position: absolute;
    left: -62px;
    top: -44px;
    width: 125px;
    height: 88px;
    z-index: 2;
    cursor: pointer;
    user-select: none;
    -webkit-user-select: none;
    touch-action: manipulation;
    -webkit-tap-highlight-color: transparent;
    will-change: transform;
    transition: opacity .3s ease;
}
.fish--sm {
    left: -48px;
    top: -34px;
    width: 96px;
    height: 68px;
}
.fish--decor {
    left: -36px;
    top: -26px;
    width: 72px;
    height: 52px;
    z-index: 1;
    cursor: default;
    pointer-events: none;
    opacity: .45;
}
.fish--decor .fish-svg {
    filter: drop-shadow(0 3px 6px rgba(0,0,0,.35)) saturate(.55) brightness(.85);
}
.fish--decor.hidden { display: none; }

.fish-flip {
    position: relative;
    width: 100%;
    height: 100%;
    will-change: transform;
    display: flex;
    align-items: center;
    justify-content: center;
}
.fish-svg {
    width: 100%;
    height: 100%;
    display: block;
    overflow: visible;
    filter: drop-shadow(0 6px 12px rgba(0,0,0,.45)) drop-shadow(0 0 14px rgba(255,255,255,.12));
    transition: filter .22s, transform .22s;
}
.fish:hover .fish-svg {
    filter: drop-shadow(0 10px 20px rgba(0,0,0,.55)) drop-shadow(0 0 24px rgba(255,255,255,.35));
    transform: scale(1.08);
}

.fish-num {
    position: absolute;
    top: 50%;
    left: 47%;
    transform: translate(-50%, -50%);
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 900;
    color: #ffffff;
    letter-spacing: -0.02em;
    pointer-events: none;
    z-index: 3;
    white-space: nowrap;
    line-height: 1;
    text-shadow: 
        0 0 5px #000,
        0 0 10px rgba(0,0,0,0.95),
        2px 2px 0 #000,
        -2px -2px 0 #000,
        2px -2px 0 #000,
        -2px 2px 0 #000,
        0 2px 0 #000,
        0 -2px 0 #000,
        2px 0 0 #000,
        -2px 0 0 #000;
}
.fish--sm .fish-num {
    font-size: 18px;
}

.fish.picked .fish-svg {
    filter: drop-shadow(0 0 18px rgba(251,191,36,1)) drop-shadow(0 0 10px rgba(251,191,36,.85));
    transform: scale(1.1);
}
.fish.picked .fish-num {
    color: #fef08a;
    text-shadow: 
        0 0 14px rgba(251,191,36,1),
        0 0 5px #000,
        2px 2px 0 #000,
        -2px -2px 0 #000,
        2px -2px 0 #000,
        -2px 2px 0 #000;
}
.fish.correctReveal .fish-svg {
    filter: drop-shadow(0 0 22px rgba(52,211,153,.95));
    animation: correctB .5s ease;
}
.fish.missedReveal  .fish-svg {
    filter: drop-shadow(0 0 18px rgba(239,68,68,.9));
    animation: shakeF .4s ease;
}
.fish.wrongPick     .fish-svg {
    filter: drop-shadow(0 0 18px rgba(239,68,68,.9)) grayscale(.5);
    animation: shakeF .4s ease;
}
@keyframes correctB{0%,100%{transform:translateY(0) scale(1)}40%{transform:translateY(-12px) scale(1.18)}70%{transform:translateY(-4px) scale(1.08)}}
@keyframes shakeF{0%,100%{transform:translateX(0)}25%{transform:translateX(-7px)}75%{transform:translateX(7px)}}

.f-tail{transform-box:fill-box;transform-origin:0% 50%;animation:tailWag var(--wagdur,.45s) cubic-bezier(.45,0,.55,1) infinite alternate;}
@keyframes tailWag{from{transform:rotate(-18deg) skewY(2deg);}to{transform:rotate(18deg) skewY(-2deg);}}
.f-dorsal{transform-box:fill-box;transform-origin:50% 100%;animation:dorsalWave var(--wagdur,.45s) ease-in-out infinite alternate;}
@keyframes dorsalWave{from{transform:rotate(-4deg) scaleY(.94);}to{transform:rotate(4deg) scaleY(1.10);}}
.f-pectoral{transform-box:fill-box;transform-origin:30% 0%;animation:finFlutter .85s ease-in-out infinite alternate;}
@keyframes finFlutter{from{transform:rotate(-14deg) scaleX(.92);}to{transform:rotate(20deg) scaleX(1.06);}}
.f-body{transform-box:fill-box;transform-origin:50% 50%;animation:bodyBreathe 1.4s ease-in-out infinite alternate;}
@keyframes bodyBreathe{from{transform:scaleY(1);}to{transform:scaleY(1.03);}}

.bubble{position:absolute;bottom:0;border-radius:50%;background:radial-gradient(circle at 35% 35%,rgba(255,255,255,.6),rgba(255,255,255,.15));border:1px solid rgba(255,255,255,.3);animation:rise linear infinite;z-index:1;pointer-events:none;}
@keyframes rise{0%{bottom:0;opacity:.7}100%{bottom:100%;opacity:0}}
.ripple{position:absolute;border-radius:50%;border:2.5px solid rgba(255,255,255,.55);width:20px;height:20px;transform:translate(-50%,-50%);animation:rippleO .8s ease forwards;pointer-events:none;z-index:5;}
@keyframes rippleO{0%{width:20px;height:20px;opacity:.8}100%{width:75px;height:75px;opacity:0}}
.splash{position:fixed;pointer-events:none;z-index:300;font-family:'Space Grotesk',sans-serif;font-size:26px;font-weight:900;color:#fbbf24;text-shadow:0 0 18px rgba(251,191,36,.8);animation:splashP .8s ease forwards;transform:translate(-50%,-50%);white-space:nowrap;}
@keyframes splashP{0%{opacity:1;transform:translate(-50%,-50%) scale(.5)}40%{opacity:1;transform:translate(-50%,-80%) scale(1.15)}100%{opacity:0;transform:translate(-50%,-140%) scale(.8)}}

/* Pause Overlay */
.pause-overlay {
    display: none; position: fixed !important; inset: 0 !important; background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    z-index: 9998 !important; align-items: center; justify-content: center; flex-direction: column;
    padding: 16px; overflow-y: auto;
}
.pause-overlay.active { display: flex !important; }
.pause-card {
    background: linear-gradient(135deg, #082833 0%, #03161c 100%);
    border: 1.5px solid rgba(94, 234, 212, 0.45); border-radius: 24px;
    padding: 32px 28px; text-align: center; max-width: 390px; width: 90%;
    box-shadow: 0 20px 60px rgba(0,0,0,0.7), 0 0 30px rgba(94, 234, 212, 0.2); color: #fff;
    margin: auto;
}
.pause-card h2 { color: #5eead4; font-size: 1.7rem; font-weight: 800; margin: 0 0 6px; font-family: 'Space Grotesk', sans-serif; }
.pause-card p { color: rgba(204, 251, 241, 0.7); margin: 0 0 16px; font-size: 1.1rem; }

/* ============================================================
   BURGER MENU
   ============================================================ */
.game-burger-btn { width:44px; height:44px; border-radius:12px; background:rgba(20,184,166,.15); border:2px solid rgba(94,234,212,.4); color:#5eead4; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:4px; cursor:pointer; transition:all .2s; position:relative; z-index:100; }
.game-burger-btn:hover { background:rgba(20,184,166,.25); transform:scale(1.05); }
.game-burger-line { width:22px; height:2.5px; background:currentColor; border-radius:2px; transition:all .3s; }
.game-burger-btn.active .game-burger-line:nth-child(1) { transform:translateY(6.5px) rotate(45deg); }
.game-burger-btn.active .game-burger-line:nth-child(2) { opacity:0; }
.game-burger-btn.active .game-burger-line:nth-child(3) { transform:translateY(-6.5px) rotate(-45deg); }

@media (max-width: 768px) {
  .game-burger-btn { position: fixed; top: 12px; right: 12px; width: 40px; height: 40px; border-radius: 10px; }
  .game-burger-line { width: 20px; }
}

@media (max-width: 480px) {
  .game-burger-btn { position: fixed; top: 10px; right: 10px; width: 36px; height: 36px; border-radius: 8px; gap: 3px; }
  .game-burger-line { width: 18px; height: 2px; }
}

.game-burger-menu { position:fixed; top:0; right:-100%; width:min(320px, 85vw); height:100vh; height:100dvh; background:linear-gradient(160deg,rgba(8,40,51,0.98),rgba(3,22,28,0.98)); border-left:2px solid rgba(94,234,212,.4); backdrop-filter:blur(20px); z-index:10000; transition:right .35s ease; box-shadow:-10px 0 40px rgba(0,0,0,.8); display:flex; flex-direction:column; padding:20px; padding-top:70px; }
.game-burger-menu.active { right:0; }
.game-burger-overlay { position:fixed; inset:0; background:rgba(0,0,0,.75); backdrop-filter:blur(4px); z-index:9999; opacity:0; pointer-events:none; transition:opacity .3s; }
.game-burger-overlay.active { opacity:1; pointer-events:all; }

.game-burger-header { margin-bottom:24px; padding-bottom:16px; border-bottom:1px solid rgba(255,255,255,.1); }
.game-burger-title { font-size:1.3rem; font-weight:900; color:white; display:flex; align-items:center; gap:10px; font-family:'Space Grotesk',sans-serif; }
.game-burger-subtitle { font-size:.8rem; color:#64748b; margin-top:6px; font-weight:700; text-transform:uppercase; letter-spacing:1px; }

.game-burger-nav { display:flex; flex-direction:column; gap:12px; }
.game-burger-nav .eduplay-nav-btn { width:100%; padding:16px 20px; min-height:56px; display:flex !important; align-items:center; gap:12px; font-size:1rem; font-weight:700; border-radius:14px; text-decoration:none; transition:all .2s; justify-content:flex-start; }
.game-burger-nav .eduplay-btn-help { background:rgba(56,189,248,.15); border:2px solid rgba(56,189,248,.4); color:#38bdf8; }
.game-burger-nav .eduplay-btn-help:hover { background:rgba(56,189,248,.25); transform:translateX(4px); }
.game-burger-nav .eduplay-btn-pause { background:rgba(251,191,36,.15); border:2px solid rgba(251,191,36,.4); color:#fbbf24; }
.game-burger-nav .eduplay-btn-pause:hover { background:rgba(251,191,36,.25); transform:translateX(4px); }
.game-burger-nav .eduplay-btn-map { background:rgba(52,211,153,.15); border:2px solid rgba(52,211,153,.4); color:#34d399; }
.game-burger-nav .eduplay-btn-map:hover { background:rgba(52,211,153,.25); transform:translateX(4px); }
.game-burger-nav .eduplay-btn-exit { background:rgba(239,68,68,.15); border:2px solid rgba(239,68,68,.4); color:#ef4444; }
.game-burger-nav .eduplay-btn-exit:hover { background:rgba(239,68,68,.25); transform:translateX(4px); }
.game-burger-nav .eduplay-nav-btn i { font-size:1.3rem; }
.game-burger-nav .eduplay-nav-btn span { flex:1; text-align:left; display:inline !important; }

/* Inline music row in burger nav */
#game-music-controls { display:none !important; }
.game-burger-music-row { display:flex; align-items:center; gap:10px; padding:12px 16px; background:rgba(20,184,166,.1); border:1.5px solid rgba(94,234,212,.35); border-radius:14px; }
.game-mute-btn { width:40px; height:40px; border-radius:10px; background:rgba(20,184,166,.2); border:1.5px solid rgba(94,234,212,.5); color:#5eead4; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:1.1rem; flex-shrink:0; transition:all .2s; }
.game-mute-btn:hover { background:rgba(20,184,166,.35); }
.game-mute-btn.muted { background:rgba(239,68,68,.15); border-color:rgba(239,68,68,.45); color:#f87171; }
.game-vol-slider { flex:1; height:5px; border-radius:3px; background:rgba(255,255,255,.12); appearance:none; cursor:pointer; accent-color:#14b8a6; }
.game-vol-slider::-webkit-slider-thumb { appearance:none; width:15px; height:15px; border-radius:50%; background:#14b8a6; cursor:pointer; }
.game-vol-slider::-moz-range-thumb { width:15px; height:15px; border-radius:50%; background:#14b8a6; cursor:pointer; border:none; }
.game-vol-value { font-size:.8rem; font-weight:700; color:#5eead4; min-width:34px; text-align:right; }

/* Hide original inline nav */
.eduplay-game-nav { display:none !important; }

/* End Banner */
#endBanner{display:none;width:100%;}
#endBanner.show{display:block;animation:bannerDrop .5s cubic-bezier(.34,1.56,.64,1);}
@keyframes bannerDrop{from{opacity:0;transform:translateY(-20px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}
.bnr-box{background:linear-gradient(135deg,rgba(5,35,40,.96),rgba(5,25,50,.96));border:1.5px solid rgba(20,184,166,.5);border-radius:18px;padding:14px 18px;display:flex;align-items:center;gap:14px;box-shadow:0 8px 40px rgba(0,0,0,.7),inset 0 1px 0 rgba(255,255,255,.06);position:relative;overflow:hidden;}
.bnr-box::before{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(13,148,136,.08),transparent 40%,rgba(34,211,238,.06) 100%);pointer-events:none;}
.bnr-left{display:flex;flex-direction:column;align-items:center;gap:2px;flex-shrink:0;}
.bnr-ico{font-size:32px;line-height:1;animation:popIn .4s cubic-bezier(.34,1.56,.64,1);}
.bnr-stars{font-size:15px;letter-spacing:3px;}
.bnr-mid{flex:1;min-width:0;}
.bnr-title{font-family:'Space Grotesk',sans-serif;font-size:1.02rem;font-weight:900;color:#fff;margin-bottom:2px;text-shadow:0 0 14px rgba(94,234,212,.6);}
.bnr-msg{font-size:.76rem;color:rgba(255,255,255,.6);line-height:1.4;}
.bnr-btns{display:flex;gap:8px;flex-shrink:0;}
.bbtn{padding:8px 14px;border-radius:10px;font-size:.76rem;font-weight:700;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:all .2s;text-decoration:none;white-space:nowrap;touch-action:manipulation;}
.bbtn:active{transform:scale(.97);}
.bbtn-p{background:linear-gradient(135deg,#0d9488,#0891b2);color:#fff;box-shadow:0 4px 14px rgba(13,148,136,.5);}
.bbtn-p:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(13,148,136,.7);}

/* Wrong Answer Modal */
#wrongOverlay{display:none;position:fixed !important;inset:0 !important;background:rgba(2,15,18,.68);z-index:99990 !important;align-items:center;justify-content:center;padding:20px;overflow-y:auto;}
#wrongOverlay.show{display:flex !important;animation:fadeIn .25s ease;}
@keyframes fadeIn{from{opacity:0}to{opacity:1}}
.wrong-box{background:linear-gradient(135deg,rgba(28,14,14,.97),rgba(40,18,18,.97));border:1.5px solid rgba(248,113,113,.55);border-radius:24px;padding:22px 24px 18px;text-align:center;max-width:440px;width:100%;margin:auto;box-shadow:0 0 80px rgba(120,20,20,.55),inset 0 1px 0 rgba(255,255,255,.08);animation:wrongPop .42s cubic-bezier(.34,1.56,.64,1);position:relative;overflow:hidden;}
@keyframes wrongPop{from{opacity:0;transform:translateY(-20px) scale(.94)}to{opacity:1;transform:translateY(0) scale(1)}}
.wrong-box::before{content:'';position:absolute;top:0;left:0;right:0;height:2px;background:linear-gradient(90deg,transparent,rgba(248,113,113,.9),transparent);}
.wrong-ico{font-size:44px;line-height:1;margin-bottom:4px;animation:wrongShake .55s ease;}
@keyframes wrongShake{0%,100%{transform:translateX(0);}20%{transform:translateX(-8px) rotate(-6deg);}40%{transform:translateX(8px) rotate(6deg);}60%{transform:translateX(-5px) rotate(-3deg);}80%{transform:translateX(5px) rotate(3deg);}}
.wrong-title{font-family:'Space Grotesk',sans-serif;font-size:1.35rem;font-weight:900;color:#fecaca;letter-spacing:-.01em;margin-bottom:3px;text-shadow:0 0 16px rgba(239,68,68,.6);}
.wrong-sub{font-size:11.5px;color:rgba(254,202,202,.6);margin-bottom:12px;}
.wrong-reason{display:flex;flex-direction:column;gap:7px;margin-bottom:16px;text-align:left;}
.wr-line{font-size:12.5px;line-height:1.45;padding:9px 12px;border-radius:11px;display:flex;gap:8px;align-items:flex-start;}
.wr-line.wr-bad{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.32);color:rgba(254,202,202,.92);}
.wr-line.wr-miss{background:rgba(251,191,36,.11);border:1px solid rgba(251,191,36,.32);color:rgba(254,243,199,.92);}
.wr-line.wr-info{background:rgba(20,184,166,.10);border:1px solid rgba(20,184,166,.32);color:rgba(204,251,241,.92);}
.wr-line strong{color:#fff;font-weight:900;}
.wr-line em{font-style:normal;color:#5eead4;font-weight:800;}
.wrong-progress{height:4px;width:100%;background:rgba(255,255,255,.08);border-radius:99px;overflow:hidden;margin-bottom:12px;}
.wrong-progress-bar{height:100%;width:100%;background:linear-gradient(90deg,#f87171,#fca5a5);border-radius:99px;box-shadow:0 0 10px rgba(248,113,113,.7);}
.wrong-continue{background:linear-gradient(135deg,#0d9488,#0891b2);color:#fff;font-size:17px;font-weight:900;padding:10px 26px;border-radius:11px;border:none;cursor:pointer;box-shadow:0 6px 22px rgba(13,148,136,.55),inset 0 1px 0 rgba(255,255,255,.25);transition:transform .18s cubic-bezier(.34,1.56,.64,1),box-shadow .18s;font-family:'Space Grotesk',sans-serif;letter-spacing:.3px;width:100%;touch-action:manipulation;}
.wrong-continue:hover{transform:translateY(-2px);box-shadow:0 10px 30px rgba(13,148,136,.75),inset 0 1px 0 rgba(255,255,255,.3);}
.wrong-continue:active{transform:scale(.97);}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 900px) {
    #hud { padding: 8px 12px; gap: 8px; }
    .hv.rose { font-size: 17px; }
    .lvlbadge { font-size: 14px; padding: 4px 12px; }
    .eduplay-nav-btn { padding: 6px 9px; font-size: 14px; }
    .mission-txt { font-size: 17px; }
}

@media (max-width: 680px), (max-height: 560px) and (pointer: coarse) {
    #gw {
        display: block;
        overflow-y: auto;
        overflow-x: hidden;
        -webkit-overflow-scrolling: touch;
        overscroll-behavior: contain;
    }
    #gameScreen {
        min-height: 100%;
        height: auto;
        justify-content: flex-start;
        padding: calc(8px + env(safe-area-inset-top, 0px)) 10px calc(96px + env(safe-area-inset-bottom, 0px));
    }
    .gi { gap: 8px; }

    #hud {
        flex-wrap: wrap;
        padding: 8px 12px;
        gap: 8px 10px;
        border-radius: 16px;
    }
    .hp { order: 1; }
    .hc { order: 2; align-items: flex-end; }
    .eduplay-game-nav {
        order: 3;
        width: 100%;
        justify-content: space-between;
        gap: 6px;
    }
    #hud .eduplay-nav-btn {
        flex: 1;
        justify-content: center;
        padding: 9px 6px;
        font-size: 17px;
    }
    #hud .eduplay-nav-btn span { display: none; }
    .eduplay-btn-fs { display: none !important; }
    .hl { font-size: 11px; letter-spacing: 1.5px; }
    .hv.rose { font-size: 16px; letter-spacing: 1px; }
    .lvlbadge { font-size: 13px; padding: 3px 12px; }
    .hs-sub { font-size: 11px; letter-spacing: .5px; }
    .score-pill-chip { font-size: 12px; margin-left: 2px; }

    #pmeta { font-size: 12px; margin-top: 3px; }
    #ptrack { height: 9px; }

    #mission {
        position: fixed;
        left: 0; right: 0; bottom: 0;
        z-index: 60;
        border-radius: 18px 18px 0 0;
        border-bottom: none;
        padding: 10px 14px calc(10px + env(safe-area-inset-bottom, 0px));
        gap: 10px;
    }
    .mission-info { flex: 1; min-width: 0; padding-left: 4px; }
    .mission-tag { font-size: 11px; letter-spacing: 1.2px; }
    .mission-txt { font-size: 15px; line-height: 1.2; }
    #castBtn { padding: 14px 18px; font-size: 16px; border-radius: 13px; }

    #pond {
        height: min(58vh, 440px);
        height: clamp(300px, calc(100dvh - 310px), 560px);
        border-radius: 20px;
    }
    .fish { width: 96px; height: 68px; left: -48px; top: -34px; }
    .fish--decor { width: 60px; height: 43px; left: -30px; top: -22px; }
    .fish-num { font-size: 20px; }
    .turtle { width: 64px; height: 48px; }
    .turtle + .turtle { display: none; }
    .dragonfly + .dragonfly { display: none; }
    .lily { max-width: 54px; }
    .pond-decor .rocks { height: 44px; }
    .reed { width: 5px; }

    .pause-card { padding: 24px 18px; }
    .pause-card .eduplay-game-nav { flex-wrap: wrap; }
    .pause-card .eduplay-nav-btn { flex: 1; justify-content: center; padding: 9px 10px; font-size: 14px; }
    .bnr-box { flex-wrap: wrap; justify-content: center; text-align: center; padding: 14px; gap: 10px; }
    .bnr-mid { flex: 1 1 100%; order: 2; }
    .bnr-left { order: 1; flex-direction: row; gap: 10px; }
    .bnr-btns { order: 3; flex-wrap: wrap; justify-content: center; width: 100%; }
    .bnr-btns .bbtn { flex: 1 1 100%; justify-content: center; padding: 12px 14px; font-size: .9rem; }
    .bnr-btns .eduplay-nav-btn { flex: 1; justify-content: center; font-size: 14px; }

    #wrongOverlay { padding: 12px; align-items: flex-start; }
    .wrong-box { padding: 18px 16px 14px; border-radius: 20px; }
    .wrong-ico { font-size: 36px; }
    .wrong-title { font-size: 1.2rem; }
    .wr-line { font-size: 13px; }
    .wrong-continue { padding: 13px 20px; font-size: 16px; }

    .overlay, .fc-overlay {
        height: 100dvh !important;
        padding: 10px !important;
        align-items: flex-start !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch;
    }
    .fc-deck-stack-1, .fc-deck-stack-2 { display: none; }
    .fc-card { padding: 18px 16px 16px; border-radius: 22px; }
    .fc-top { flex-wrap: wrap; gap: 8px; }
    .fc-badge { font-size: .68rem; letter-spacing: .6px; padding: 4px 10px; text-align: left; }
    .fc-quick-action-btn { font-size: .8rem; padding: 5px 12px; }
    .fc-slide { min-height: 0; }
    .fc-title { font-size: 1.25rem !important; }
    .fc-desc { font-size: .92rem; }
    .fc-tip { font-size: .9rem; }
    .fc-nav-btn { padding: 10px 12px; font-size: .95rem; }
    .fc-footer { gap: 8px; }
    .fc-dots { gap: 4px; }
    .fc-dot { width: 7px; height: 7px; }
    .fc-dot.active { width: 16px; }
    .fc-tile { padding: 12px 6px; }
    .fc-tile .fc-big { font-size: 2rem; }
    .fc-tile .fc-short { font-size: .95rem; }
    .fc-eg { font-size: 1rem; }
    .hearts-row { font-size: 1.4rem; letter-spacing: 2px; }
    .try-fish { width: 54px; height: 54px; font-size: 22px; }
    #tryMsg { font-size: 1rem; }
}

@media (max-width: 380px) {
    .hv.rose { font-size: 14px; }
    .mission-txt { font-size: 14px; }
    #castBtn { padding: 13px 14px; font-size: 15px; }
    .fish { width: 88px; height: 62px; left: -44px; top: -31px; }
    .fish-num { font-size: 18px; }
}

/* Confetti Animation */
.confetti-piece {
    position: fixed;
    width: 10px;
    height: 10px;
    top: -10px;
    z-index: 10000;
    animation: confettiFall 3s linear forwards;
    pointer-events: none;
    border-radius: 2px;
}
@keyframes confettiFall {
    to { transform: translateY(105vh) rotate(720deg); opacity: 0; }
}
</style>

<div id="gw">
  <div class="orb orb1"></div><div class="orb orb2"></div><div class="orb orb3"></div>

  <div id="gameScreen">
    <div class="gi">
      <div id="hud">
        <div class="hp">
          <span class="hl">Lives</span>
          <span class="hv rose" id="livesVal">&#x2764;&#xFE0F;&#x2764;&#xFE0F;&#x2764;&#xFE0F;&#x2764;&#xFE0F;&#x2764;&#xFE0F;</span>
        </div>

        <div class="hc">
          <div class="lvlbadge">🌊 <span id="lvlBadge">LVL {{ $progress->current_level }}</span></div>
          <div class="hs-sub">Best: <span id="hsVal">{{ $progress->high_score ?? 0 }}</span> <span class="score-pill-chip">⭐ Score: <span id="scoreVal">0</span>/10</span></div>
        </div>

        <button type="button" class="game-burger-btn" id="burgerBtn" onclick="toggleBurgerMenu()" aria-label="Open menu">
          <div class="game-burger-line"></div>
          <div class="game-burger-line"></div>
          <div class="game-burger-line"></div>
        </button>
      </div>

      <div>
        <div id="ptrack"><div id="pfill"></div></div>
        <div id="pmeta"><span id="plabel">0 / 10 catches</span><span id="ppct">0%</span></div>
      </div>

      <div class="pause-overlay" id="pauseOverlay">
        <div class="pause-card">
          <div style="font-size:2.8rem;margin-bottom:0.4rem;">⏸️</div>
          <h2>Pond Paused</h2>
          <p>Fish are resting! When you're ready, jump back into the pond.</p>
          <button class="bbtn bbtn-p" style="width:100%;padding:11px 24px;font-size:1rem;justify-content:center;" onclick="togglePause()">▶️ Resume Fishing</button>
          <div class="eduplay-game-nav" style="margin-top:14px;display:flex;gap:8px;justify-content:center;">
            <button type="button" class="eduplay-nav-btn eduplay-btn-help" onclick="openTut(true)"><i class="bi bi-question-circle-fill"></i> <span>Tutorial</span></button>
            <a href="{{ route('student.map', $game->name) }}" class="eduplay-nav-btn eduplay-btn-map"><i class="bi bi-map-fill"></i> <span>Game Map</span></a>
            <a href="{{ route('student.games') }}" class="eduplay-nav-btn eduplay-btn-exit"><i class="bi bi-box-arrow-right"></i> <span>Exit</span></a>
          </div>
        </div>
      </div>

      <div id="endBanner">
        <div class="bnr-box">
          <div class="bnr-left"><div class="bnr-ico" id="bnrIco">🏆</div><div class="bnr-stars" id="bnrStars"></div></div>
          <div class="bnr-mid"><h2 class="bnr-title" id="bnrTitle"></h2><p class="bnr-msg" id="bnrMsg"></p></div>
          <div class="bnr-btns" style="display:flex;align-items:center;gap:8px;">
            <button class="bbtn bbtn-p" id="bnrPlayBtn">Play Again</button>
            <a href="{{ route('student.map', $game->name) }}" class="eduplay-nav-btn eduplay-btn-map"><i class="bi bi-map-fill"></i> <span>Game Map</span></a>
            <a href="{{ route('student.games') }}" class="eduplay-nav-btn eduplay-btn-exit"><i class="bi bi-box-arrow-right"></i> <span>Exit</span></a>
          </div>
        </div>
      </div>

      <div id="mission">
        <div class="mission-info">
          <div class="mission-tag" id="missionMode">🎯 Factors Mission</div>
          <div class="mission-txt" id="missionText">Catch every FACTOR of 12</div>
        </div>
        <button id="castBtn">🪝 Cast Net!</button>
      </div>

      <div id="pond"></div>
    </div>
  </div>

  <div id="overlay" class="fc-overlay" role="dialog" aria-modal="true" aria-label="Factor Pond Flash Cards">
    <div class="fc-deck">
      <div class="fc-deck-stack-1"></div>
      <div class="fc-deck-stack-2"></div>

      <div class="fc-card">
        <div class="fc-top">
          <span class="fc-badge" id="fcBadge">🃏 HOW TO PLAY • CARD 1 OF 3</span>
          <button class="fc-quick-action-btn" id="fcQuickActionBtn" type="button" onclick="closeTut(true)" title="Skip to Play">
            <span>Skip to Play</span> <i class="bi bi-arrow-right-short"></i>
          </button>
        </div>

        <div id="fcSlide1" class="fc-slide">
          <h3 class="fc-title" style="color:#5eead4;"><span>🎣</span> Catch the Right Fish!</h3>
          <p class="fc-desc">Check the banner. What's the mission?</p>
          <div class="fc-row-2" style="margin-bottom:12px;">
            <div class="fc-tile">
              <div class="fc-big">🔢</div>
              <div class="fc-short">FACTORS</div>
              <div class="fc-eg">12 ÷ 4 = 3 ✅</div>
            </div>
            <div class="fc-tile">
              <div class="fc-big">✖️</div>
              <div class="fc-short">MULTIPLES</div>
              <div class="fc-eg">5 · 10 · 15 · 20</div>
            </div>
          </div>
          <div class="fc-tip">💡 No leftover = factor. Skip count = multiple.</div>
        </div>

        <div id="fcSlide2" class="fc-slide hidden">
          <h3 class="fc-title" style="color:#fbbf24;"><span>👆</span> Try It!</h3>
          <p class="fc-desc">Tap the <b>FACTORS of 6</b></p>
          <div class="try-strip" id="tryStrip">
            <button type="button" class="try-fish" data-ok="1">1</button>
            <button type="button" class="try-fish" data-ok="1">2</button>
            <button type="button" class="try-fish" data-ok="1">3</button>
            <button type="button" class="try-fish" data-ok="0">4</button>
            <button type="button" class="try-fish" data-ok="0">5</button>
            <button type="button" class="try-fish" data-ok="1">6</button>
          </div>
          <div id="tryMsg">Tap a fish! 🐟</div>
        </div>

        <div id="fcSlide3" class="fc-slide hidden">
          <h3 class="fc-title" style="color:#f43f5e;"><span>🏆</span> Ready to Win?</h3>
          <div class="fc-row-2" style="margin:10px 0 12px;">
            <div class="fc-tile">
              <div class="hearts-row">❤️❤️❤️❤️❤️</div>
              <div class="fc-short">5 Lives</div>
            </div>
            <div class="fc-tile">
              <div class="hearts-row">🐟 × 10</div>
              <div class="fc-short">Perfect Casts</div>
            </div>
          </div>
          <div class="fc-tip">Pick fish, then tap <b>🪝 Cast Net!</b></div>
          <div class="fc-tip kbd-tip" style="margin-top:6px;">⌨️ <b>Space</b> = Cast &nbsp;•&nbsp; <b>P</b> = Pause</div>
        </div>

        <div class="fc-footer">
          <button class="fc-nav-btn" id="fcPrevBtn" type="button" onclick="stepFlashCard(-1)">
            <i class="bi bi-arrow-left"></i> Prev
          </button>
          <div class="fc-dots" id="fcDots" role="tablist" aria-label="Flash Cards">
            <button class="fc-dot active" type="button" onclick="goFlashCard(1)" title="Card 1"></button>
            <button class="fc-dot" type="button" onclick="goFlashCard(2)" title="Card 2"></button>
            <button class="fc-dot" type="button" onclick="goFlashCard(3)" title="Card 3"></button>
          </div>
          <button class="fc-nav-btn primary" id="fcNextBtn" type="button" onclick="stepFlashCard(1)">
            <span>Next</span> <i class="bi bi-arrow-right"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- BURGER MENU OVERLAY -->
<div class="game-burger-overlay" id="burgerOverlay" onclick="toggleBurgerMenu()"></div>

<!-- BURGER MENU -->
<div class="game-burger-menu" id="burgerMenu">
  <div class="game-burger-header">
    <div class="game-burger-title">
      <i class="bi bi-menu-button-wide-fill"></i>
      Game Menu
    </div>
    <div class="game-burger-subtitle">Factor Pond</div>
  </div>
  
  <nav class="game-burger-nav">
    <!-- Music Settings Button (with collapsible controls) -->
    <button type="button" class="eduplay-nav-btn eduplay-btn-help" onclick="openTut(true); toggleBurgerMenu();" title="How to Play & Tutorial">
      <i class="bi bi-question-circle-fill"></i> <span>Tutorial</span>
    </button>
    <button type="button" class="eduplay-nav-btn eduplay-btn-pause" id="pauseBtnBurger" onclick="toggleBurgerMenu();" title="Resume Game">
      <i class="bi bi-play-fill"></i> <span>Resume</span>
    </button>
    <a href="{{ route('student.map', $game->name) }}" class="eduplay-nav-btn eduplay-btn-map" title="Game Map">
      <i class="bi bi-map-fill"></i> <span>Game Map</span>
    </a>
    <div class="game-burger-music-row">
      <button type="button" class="game-mute-btn" id="muteBtn" onclick="toggleMute()" title="Mute / Unmute">
        <i class="bi bi-volume-up-fill" id="muteIcon"></i>
      </button>
      <input type="range" class="game-vol-slider" id="volumeSlider" min="0" max="100" value="50" oninput="setVolume(this.value)">
      <span class="game-vol-value" id="volumeValue">50%</span>
    </div>
    <a href="{{ route('student.games') }}" class="eduplay-nav-btn eduplay-btn-exit" title="Exit to Game Arena">
      <i class="bi bi-box-arrow-right"></i> <span>Exit</span>
    </a>
  </nav>
</div>

<div id="wrongOverlay">
  <div class="wrong-box">
    <div class="wrong-ico">🤔</div>
    <h2 class="wrong-title">Not Quite!</h2>
    <p class="wrong-sub">Here's what went wrong with your cast…</p>
    <div class="wrong-reason" id="wrongReason"></div>
    <div class="wrong-progress"><div class="wrong-progress-bar" id="wrongProgress"></div></div>
    <button class="wrong-continue" id="wrongContinueBtn">Got it — Continue ➔</button>
  </div>
</div>

<script src="{{ asset('js/game-feedback.js') }}"></script>
<script src="{{ asset('js/game-music-player.js') }}"></script>
<script>
// Initialize music player
let musicPlayer;
if (window.GameMusicPlayer) {
    musicPlayer = new window.GameMusicPlayer("{{ asset('sounds/Joystick_Rhapsody.mp3') }}");
}

// Burger menu toggle — auto-pause on open, auto-resume on close
function toggleBurgerMenu() {
  const burgerBtn = document.getElementById('burgerBtn');
  const burgerMenu = document.getElementById('burgerMenu');
  const burgerOverlay = document.getElementById('burgerOverlay');
  if (!burgerMenu) return;
  const opening = !burgerMenu.classList.contains('active');

  if (burgerBtn) burgerBtn.classList.toggle('active');
  burgerMenu.classList.toggle('active');
  if (burgerOverlay) burgerOverlay.classList.toggle('active');

  if (opening) {
    document.body.style.overflow = 'hidden';
    if (typeof togglePause === 'function') togglePause();
  } else {
    document.body.style.overflow = '';
    if (typeof togglePause === 'function') togglePause();
  }
}

// Toggle music settings panel
function toggleMusicSettings() {}

// Music controls
function toggleMute() {
  if (!musicPlayer) return;
  const btn = document.getElementById('muteBtn');
  const icon = document.getElementById('muteIcon');
  if (musicPlayer.isPlaying) {
    musicPlayer.pause();
    if (icon) icon.className = 'bi bi-volume-mute-fill';
    if (btn) btn.classList.add('muted');
  } else {
    musicPlayer.play();
    if (icon) icon.className = 'bi bi-volume-up-fill';
    if (btn) btn.classList.remove('muted');
  }
}

function setVolume(val) {
  const v = document.getElementById('volumeValue');
  if (v) v.textContent = val + '%';
  if (musicPlayer) musicPlayer.setVolume(val / 100);
}

// Volume control
document.addEventListener('DOMContentLoaded', function() {
  const volumeSlider = document.getElementById('volumeSlider');
  if (volumeSlider) volumeSlider.addEventListener('input', function() { setVolume(this.value); });

  if (musicPlayer) {
    setTimeout(function() {
      const icon = document.getElementById('muteIcon');
      const btn = document.getElementById('muteBtn');
      if (musicPlayer.isPlaying) {
        if (icon) icon.className = 'bi bi-volume-up-fill';
        if (btn) btn.classList.remove('muted');
      }
    }, 500);
  }
});
</script>
<script>
(function(){
'use strict';
const CURR_LVL={{ $progress->current_level }};
const GAME_ID={{ $game->id }};
const GRADE={{ auth()->user()->grade_level ?? 4 }};
const GRADE_NUM = Math.max(4, Math.min(6, Number(GRADE) || 4));
const MAX_LVL={{ $game->total_levels }};
const CSRF='{{ csrf_token() }}';
const MAX_LIVES=5,WIN_POINTS=10;
const WRONG_MODAL_MS=5000;

const mobileMQ = window.matchMedia('(max-width: 680px), (max-height: 560px) and (pointer: coarse)');
function isMobile(){ return mobileMQ.matches; }

const overlay=document.getElementById('overlay');
const gameScreen=document.getElementById('gameScreen');
const wrongOverlay=document.getElementById('wrongOverlay');
const wrongReasonEl=document.getElementById('wrongReason');
const wrongProgressEl=document.getElementById('wrongProgress');
const wrongContinueBtn=document.getElementById('wrongContinueBtn');
const startBtn=document.getElementById('startBtn');
const castBtn=document.getElementById('castBtn');
const pondEl=document.getElementById('pond');
const lvlBadgeEl=document.getElementById('lvlBadge');
const hsValEl=document.getElementById('hsVal');
const livesEl=document.getElementById('livesVal');
const scoreValEl=document.getElementById('scoreVal');
const pfillEl=document.getElementById('pfill');
const plabelEl=document.getElementById('plabel');
const ppctEl=document.getElementById('ppct');
const missionMode=document.getElementById('missionMode');
const missionText=document.getElementById('missionText');
const endBanner=document.getElementById('endBanner');
const bnrIco=document.getElementById('bnrIco');
const bnrStars=document.getElementById('bnrStars');
const bnrTitle=document.getElementById('bnrTitle');
const bnrMsg=document.getElementById('bnrMsg');
const bnrPlayBtn=document.getElementById('bnrPlayBtn');

function rand(a,b){return Math.floor(Math.random()*(b-a+1))+a;}
function shuffle(a){const r=a.slice();for(let i=r.length-1;i>0;i--){const j=rand(0,i);[r[i],r[j]]=[r[j],r[i]];}return r;}
function getFactors(n){const f=[];for(let i=1;i<=n;i++)if(n%i===0)f.push(i);return f;}

const PAL=[
    ['#ffb84d','#ff8a3d','#ffd9a0','#c96a1f','#ffe6bd'],
    ['#7fd8ff','#3fa8e0','#c7f0ff','#2d7baa','#ddf3ff'],
    ['#ff9ecb','#ff6fa3','#ffd3e6','#cc4f7e','#ffe3ee'],
    ['#c4f26a','#8fd63f','#e2fbb0','#6ba524','#ecffc9'],
    ['#f6d94a','#e8b827','#fcefa3','#c29118','#fff5b8'],
    ['#b8a3ff','#8b6fff','#e0d6ff','#6448d9','#eae0ff']
];

function fishSVG(paletteIdx){
    const [body, fin, hi, dark, finLight] = PAL[paletteIdx % PAL.length];
    const uid = 'f' + paletteIdx + Math.random().toString(36).slice(2,7);
    return `
<svg class="fish-svg" viewBox="0 0 100 60" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <linearGradient id="${uid}b" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%"   stop-color="${hi}"/>
      <stop offset="45%"  stop-color="${body}"/>
      <stop offset="100%" stop-color="${dark}"/>
    </linearGradient>
    <linearGradient id="${uid}f" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%"   stop-color="${finLight}"/>
      <stop offset="100%" stop-color="${fin}"/>
    </linearGradient>
  </defs>
  <g class="f-tail"><path d="M77,30 Q84,14 90,10 Q86,30 90,50 Q84,46 77,30 Z" fill="url(#${uid}f)"/></g>
  <g class="f-dorsal"><path d="M34,13 Q46,1 60,12 Q48,16 34,13 Z" fill="url(#${uid}f)"/></g>
  <g class="f-body">
    <path d="M10,30 C12,17 26,9 44,9 C64,9 76,19 80,30 C76,41 64,51 44,51 C26,51 12,43 10,30 Z" fill="url(#${uid}b)"/>
    <ellipse cx="42" cy="21" rx="22" ry="6.5" fill="rgba(255,255,255,0.30)"/>
    <ellipse cx="46" cy="42" rx="20" ry="5" fill="rgba(0,0,0,0.10)"/>
    <path d="M32,17 Q27,30 32,43" stroke="rgba(0,0,0,0.18)" stroke-width="1.4" fill="none" stroke-linecap="round"/>
  </g>
  <g class="f-pectoral"><path d="M46,38 Q40,52 54,48 Q50,42 46,38 Z" fill="url(#${uid}f)" opacity="0.92"/></g>
  <circle cx="24" cy="24" r="6.6" fill="#fff"/>
  <circle cx="23" cy="24" r="3.8" fill="#111"/>
  <circle cx="21.5" cy="22.5" r="1.5" fill="#fff" opacity="0.95"/>
  <path d="M11,31 Q14,34 18,33" stroke="#5a2d00" stroke-width="1.5" fill="none" stroke-linecap="round"/>
</svg>`;
}

function turtleSVG(){
    return `
<svg class="turtle-svg" viewBox="0 0 120 80" xmlns="http://www.w3.org/2000/svg">
  <ellipse cx="30" cy="60" rx="13" ry="6" fill="#3d6e2a" transform="rotate(-30 30 60)"/>
  <ellipse cx="92" cy="60" rx="13" ry="6" fill="#3d6e2a" transform="rotate(30 92 60)"/>
  <ellipse cx="62" cy="46" rx="40" ry="27" fill="#3d6e2a"/>
  <ellipse cx="62" cy="44" rx="36" ry="23" fill="#7a9e4c"/>
  <g stroke="#4a6e28" stroke-width="1.8" fill="none" opacity="0.55">
    <path d="M62,22 L62,66"/>
    <path d="M28,44 L96,44"/>
    <path d="M40,30 L84,58"/>
    <path d="M84,30 L40,58"/>
  </g>
  <ellipse cx="62" cy="44" rx="9" ry="6" fill="#8fb35a" opacity="0.95"/>
  <ellipse cx="48" cy="34" rx="18" ry="4.5" fill="rgba(255,255,255,0.25)"/>
  <ellipse cx="100" cy="46" rx="9" ry="8" fill="#5a8a3a"/>
  <ellipse cx="108" cy="46" rx="9" ry="8" fill="#5a8a3a"/>
  <circle cx="111" cy="43" r="2.2" fill="#111"/>
  <circle cx="111.5" cy="42.3" r="0.8" fill="#fff"/>
  <path d="M114,50 Q111,52 108,51" stroke="#3d5a22" stroke-width="1.1" fill="none" stroke-linecap="round"/>
  <ellipse class="turtle-flipper" cx="28" cy="48" rx="15" ry="7.5" fill="#5a8a3a"/>
</svg>`;
}

function dragonflySVG(){
    return `
<svg class="dragonfly-svg" viewBox="0 0 60 50" xmlns="http://www.w3.org/2000/svg">
  <ellipse class="df-wing df-wing-1" cx="16" cy="14" rx="14" ry="5" fill="rgba(200,230,255,.55)" stroke="rgba(120,190,230,.85)" stroke-width="0.7" transform="rotate(-22 16 14)"/>
  <ellipse class="df-wing df-wing-2" cx="44" cy="14" rx="14" ry="5" fill="rgba(200,230,255,.55)" stroke="rgba(120,190,230,.85)" stroke-width="0.7" transform="rotate(22 44 14)"/>
  <ellipse class="df-wing df-wing-3" cx="18" cy="24" rx="12" ry="4" fill="rgba(180,220,250,.45)" stroke="rgba(120,190,230,.75)" stroke-width="0.7" transform="rotate(-12 18 24)"/>
  <ellipse class="df-wing df-wing-4" cx="42" cy="24" rx="12" ry="4" fill="rgba(180,220,250,.45)" stroke="rgba(120,190,230,.75)" stroke-width="0.7" transform="rotate(12 42 24)"/>
  <ellipse cx="30" cy="20" rx="4" ry="6" fill="#3d7a9a"/>
  <ellipse cx="30" cy="33" rx="2.6" ry="10" fill="#3d7a9a"/>
  <ellipse cx="30" cy="33" rx="1.6" ry="8" fill="#5aa8c8"/>
  <line x1="28" y1="28" x2="32" y2="28" stroke="#1e4a6a" stroke-width="1"/>
  <line x1="28" y1="33" x2="32" y2="33" stroke="#1e4a6a" stroke-width="1"/>
  <line x1="28" y1="38" x2="32" y2="38" stroke="#1e4a6a" stroke-width="1"/>
  <ellipse cx="30" cy="11" rx="5" ry="4" fill="#3d7a9a"/>
  <circle cx="27" cy="10" r="2" fill="#111"/>
  <circle cx="33" cy="10" r="2" fill="#111"/>
  <circle cx="26.5" cy="9.5" r="0.7" fill="#fff"/>
  <circle cx="32.5" cy="9.5" r="0.7" fill="#fff"/>
</svg>`;
}

function snailSVG(){
    return `
<svg class="snail-svg" viewBox="0 0 60 45" xmlns="http://www.w3.org/2000/svg">
  <path d="M4,38 Q4,32 12,32 L46,32 Q54,32 54,38 Q54,42 46,42 L12,42 Q4,42 4,38 Z" fill="#a08060"/>
  <path d="M4,38 Q4,34 12,34 L46,34 Q54,34 54,38" stroke="rgba(255,255,255,0.22)" stroke-width="1" fill="none"/>
  <circle cx="22" cy="24" r="14" fill="#c9a05a"/>
  <circle cx="22" cy="24" r="11" fill="#b08840"/>
  <path d="M22,14 A10,10 0 0,1 32,24 A8,8 0 0,1 24,32 A6,6 0 0,1 18,26 A4,4 0 0,1 22,22 A2,2 0 0,1 24,24" stroke="#8a6a30" stroke-width="1.3" fill="none" stroke-linecap="round"/>
  <ellipse cx="16" cy="18" rx="5" ry="3" fill="rgba(255,255,255,0.3)" transform="rotate(-30 16 18)"/>
  <ellipse cx="48" cy="34" rx="6" ry="5" fill="#a08060"/>
  <g class="snail-ant">
    <path d="M48,32 Q50,20 54,15" stroke="#a08060" stroke-width="1.5" fill="none" stroke-linecap="round"/>
    <circle cx="54" cy="15" r="1.8" fill="#5a3a1a"/>
  </g>
  <g class="snail-ant" style="animation-delay:-0.7s">
    <path d="M50,34 Q54,24 57,20" stroke="#a08060" stroke-width="1.5" fill="none" stroke-linecap="round"/>
    <circle cx="57" cy="20" r="1.8" fill="#5a3a1a"/>
  </g>
  <circle cx="50" cy="33" r="1.2" fill="#111"/>
</svg>`;
}

function createFishEl(num, paletteIdx, small){
    const div = document.createElement('div');
    div.className = 'fish' + (small ? ' fish--sm' : '');
    div.dataset.val = num;
    const inner = document.createElement('div');
    inner.className = 'fish-flip';
    inner.innerHTML = fishSVG(paletteIdx);
    div.appendChild(inner);
    const numEl = document.createElement('span');
    numEl.className = 'fish-num';
    numEl.textContent = num;
    div.appendChild(numEl);
    return div;
}
function createDecorFishEl(paletteIdx){
    const div = document.createElement('div');
    div.className = 'fish fish--decor';
    const inner = document.createElement('div');
    inner.className = 'fish-flip';
    inner.innerHTML = fishSVG(paletteIdx);
    div.appendChild(inner);
    return div;
}

function buildPondDecorHTML(){
    const defs = `
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
      <defs>
        <radialGradient id="lilyGrad" cx="35%" cy="30%">
          <stop offset="0%"   stop-color="#9bd96f"/>
          <stop offset="60%"  stop-color="#4a9038"/>
          <stop offset="100%" stop-color="#2d5a20"/>
        </radialGradient>
        <radialGradient id="lilyGrad2" cx="35%" cy="30%">
          <stop offset="0%"   stop-color="#84c95c"/>
          <stop offset="60%"  stop-color="#3d7f2e"/>
          <stop offset="100%" stop-color="#255019"/>
        </radialGradient>
        <radialGradient id="lilyGrad3" cx="35%" cy="30%">
          <stop offset="0%"   stop-color="#a6df7a"/>
          <stop offset="60%"  stop-color="#559a40"/>
          <stop offset="100%" stop-color="#346226"/>
        </radialGradient>
      </defs>
    </svg>`;
    const lily = (style, grad, withFlower, rot) => `
      <svg class="lily" style="${style};--ls:${(6+Math.random()*3).toFixed(1)}s;--ld:${(Math.random()*3).toFixed(1)}s;transform:rotate(${rot}deg)"
           viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
        <path d="M50,50 L90.8,31 A45,45 0 1,0 90.8,69 Z" fill="url(#${grad})"/>
        <path d="M50,50 L90.8,31 A45,45 0 1,0 90.8,69 Z" fill="none" stroke="rgba(0,0,0,.25)" stroke-width="1.2"/>
        <path d="M50,5 A45,45 0 0,0 20,20" fill="none" stroke="rgba(255,255,255,.28)" stroke-width="2.5" stroke-linecap="round"/>
        <g stroke="rgba(0,0,0,.13)" stroke-width="1" fill="none">
          <line x1="50" y1="50" x2="50" y2="6"/>
          <line x1="50" y1="50" x2="6"  y2="50"/>
          <line x1="50" y1="50" x2="50" y2="94"/>
          <line x1="50" y1="50" x2="14" y2="20"/>
          <line x1="50" y1="50" x2="14" y2="80"/>
          <line x1="50" y1="50" x2="72" y2="8"/>
        </g>
        ${withFlower ? `<g transform="translate(38,32)"><circle r="8" fill="#ffd3e6" opacity=".9"/><circle r="5" fill="#fff"/><circle r="2.4" fill="#ffd966"/></g>` : ''}
      </svg>`;
    const reeds = `
      <div class="reed" style="left:3%;height:74px;--d:4.4s;--dl:0s"></div>
      <div class="reed" style="left:4.8%;height:54px;--d:3.8s;--dl:.5s"></div>
      <div class="reed" style="left:6.4%;height:88px;--d:5.1s;--dl:.2s"></div>
      <div class="reed" style="left:8%;height:60px;--d:4.1s;--dl:.9s"></div>
      <div class="reed" style="right:3.4%;height:70px;--d:4.7s;--dl:.3s"></div>
      <div class="reed" style="right:5.2%;height:92px;--d:5.3s;--dl:.6s"></div>
      <div class="reed" style="right:7%;height:58px;--d:3.9s;--dl:.1s"></div>
      <div class="reed" style="right:8.6%;height:76px;--d:4.5s;--dl:.8s"></div>`;
    const rocks = `
      <svg class="rocks" viewBox="0 0 1000 70" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
        <path d="M0,70 L0,40 Q55,22 130,36 Q185,48 250,30 Q320,14 400,34 Q460,48 530,30 Q600,14 680,34 Q750,50 820,32 Q890,16 950,34 L1000,38 L1000,70 Z" fill="rgba(0,12,20,.55)"/>
        <path d="M0,70 L0,52 Q70,40 150,50 Q230,60 310,46 Q390,32 470,48 Q550,62 630,48 Q710,34 790,50 Q870,62 950,48 L1000,52 L1000,70 Z" fill="rgba(0,8,14,.72)"/>
      </svg>`;
    const snails = `
      <div class="snail" style="left:9%;bottom:8px">${snailSVG()}</div>
      <div class="snail" style="right:16%;bottom:12px;transform:scaleX(-1)">${snailSVG()}</div>`;
    const turtles = `
      <div class="turtle" style="top:58%;--tdur:48s;--tdelay:0s;--flapDelay:0s">${turtleSVG()}</div>
      <div class="turtle" style="top:30%;--tdur:62s;--tdelay:-18s;--flapDelay:-1.2s">${turtleSVG()}</div>`;
    const dragonflies = `
      <div class="dragonfly" style="top:6%;left:14%;--ddur:7s;--ddelay:0s">${dragonflySVG()}</div>
      <div class="dragonfly" style="top:11%;left:52%;--ddur:9s;--ddelay:-2s">${dragonflySVG()}</div>
      <div class="dragonfly" style="top:4%;left:78%;--ddur:8s;--ddelay:-4.5s">${dragonflySVG()}</div>`;

    return `
      ${defs}
      <div class="rays"></div>
      ${reeds}
      ${rocks}
      ${snails}
      ${turtles}
      ${lily('left:4%;top:8%;width:78px',  'lilyGrad',  true,  -18)}
      ${lily('left:14%;bottom:14%;width:56px', 'lilyGrad2', false, 32)}
      ${lily('right:5%;top:14%;width:68px', 'lilyGrad3', true,  22)}
      ${lily('right:11%;bottom:10%;width:60px', 'lilyGrad',  false, -46)}
      ${lily('left:44%;top:5%;width:52px',   'lilyGrad2', false, 12)}
      ${lily('right:42%;bottom:6%;width:48px','lilyGrad3', false, -8)}
      ${dragonflies}
    `;
}

function setupPondDecor(container){
    if (container.querySelector('.pond-decor')) return;
    const decor = document.createElement('div');
    decor.className = 'pond-decor';
    decor.innerHTML = buildPondDecorHTML();
    container.insertBefore(decor, container.firstChild);
}

let fishList = [];
let fishRAF = null;
let lastFrameT = 0;
const pondBounds = { w: 1280, h: 480 };

function padX(){ return isMobile() ? 50 : 65; }
function padY(){ return isMobile() ? 44 : 60; }

function refreshBounds(){
    if (pondEl){
        const r = pondEl.getBoundingClientRect();
        if (r.width > 0)  pondBounds.w = r.width;
        if (r.height > 0) pondBounds.h = r.height;
    }
}
window.addEventListener('resize', refreshBounds);
window.addEventListener('orientationchange', () => setTimeout(refreshBounds, 250));
if (mobileMQ.addEventListener) mobileMQ.addEventListener('change', refreshBounds);
else if (mobileMQ.addListener) mobileMQ.addListener(refreshBounds);

function getFishBounds(container){
    return { w: pondEl.clientWidth || 1280, h: pondEl.clientHeight || 480 };
}

function computeSpawnPositions(count, bw, bh){
    const maxCols = bw < 520 ? 3 : 5;
    const cols = Math.min(maxCols, Math.ceil(count / 2));
    const rows = Math.ceil(count / cols);
    const cellW = bw / cols;
    const cellH = bh / rows;
    const px = padX() + 5, py = padY();
    const out = [];
    for (let i = 0; i < count; i++){
        const c = i % cols;
        const r = Math.floor(i / cols);
        const cx = cellW * (c + 0.5);
        const cy = cellH * (r + 0.5);
        const jx = (Math.random() - 0.5) * cellW * 0.4;
        const jy = (Math.random() - 0.5) * cellH * 0.4;
        out.push({
            x: Math.max(px, Math.min(bw - px, cx + jx)),
            y: Math.max(py, Math.min(bh - py, cy + jy))
        });
    }
    return shuffle(out);
}

function registerFish(el, container, opts){
    opts = opts || {};
    const bounds = getFishBounds(container);
    const speedMul = isMobile() ? 0.78 : 1;
    const cruiseSpeed = (opts.speed || (24 + Math.random() * 18)) * speedMul;
    const initialDir  = Math.random() < 0.5 ? 1 : -1;
    const px = padX(), py = padY();
    const sp = opts.spawn || {
        x: (px + 5) + Math.random() * Math.max(40, bounds.w - (px + 5) * 2),
        y: py + Math.random() * Math.max(40, bounds.h - py * 2)
    };
    const f = {
        el,
        inner: el.querySelector('.fish-flip'),
        container,
        isDecor: !!opts.isDecor,
        x: sp.x,
        y: sp.y,
        dirX: initialDir,
        cruiseSpeed,
        baseSpeed: cruiseSpeed,
        face: initialDir > 0 ? -1 : 1,
        tilt: 0,
        bobPhase: Math.random() * Math.PI * 2,
        bobAmp: 1.2 + Math.random() * 1.8,
        scale: 0.95 + Math.random() * 0.12,
        homeY: sp.y,
        wanderPhase: Math.random() * Math.PI * 2,
        wanderSpeed: 0.45 + Math.random() * 0.55,
        wanderAmp: (isMobile() ? 12 : 15) + Math.random() * (isMobile() ? 16 : 24),
        sepRadius: opts.sepRadius || 68
    };
    el.style.opacity = '0';
    el.style.transform = `translate3d(${f.x}px, ${f.y}px, 0)`;
    el.style.setProperty('--wagdur', (0.34 + Math.random() * 0.22).toFixed(2) + 's');
    fishList.push(f);
    return f;
}

function stepFish(f, dt, now){
    const bounds = getFishBounds(f.container);
    const bw = bounds.w, bh = bounds.h;
    const mob = isMobile();
    const px = padX(), py = padY();
    const sepX = mob ? 56 : 70, sepY = mob ? 42 : 52;

    f.x += f.dirX * f.cruiseSpeed * dt;
    f.wanderPhase += dt * f.wanderSpeed;
    let targetY = f.homeY + Math.sin(f.wanderPhase) * f.wanderAmp;

    let pushY = 0;
    for (let i = 0; i < fishList.length; i++){
        const o = fishList[i];
        if (o === f || o.container !== f.container) continue;
        const dx = f.x - o.x;
        const dy = targetY - o.y;
        if (Math.abs(dx) < sepX && Math.abs(dy) < sepY){
            pushY += (dy > 0 ? 22 : -22);
        }
    }
    targetY += pushY;
    targetY = Math.max(py, Math.min(bh - py, targetY));
    f.y += (targetY - f.y) * Math.min(1, dt * 2.4);

    if (f.x < px){
        f.x = px;
        f.dirX = 1;
        f.homeY = py + Math.random() * Math.max(20, bh - py * 2);
    } else if (f.x > bw - px){
        f.x = bw - px;
        f.dirX = -1;
        f.homeY = py + Math.random() * Math.max(20, bh - py * 2);
    }

    const targetFace = f.dirX > 0 ? -1 : 1;
    f.face += (targetFace - f.face) * Math.min(1, dt * 5);

    const bobY = Math.sin(now * 0.0022 + f.bobPhase) * f.bobAmp;
    const targetTilt = Math.max(-10, Math.min(10, (targetY - f.y) * 0.45));
    f.tilt += (targetTilt - f.tilt) * Math.min(1, dt * 3.5);

    f.el.style.transform = `translate3d(${f.x}px, ${f.y + bobY}px, 0)`;
    if (f.inner){
        f.inner.style.transform = `scaleX(${f.face.toFixed(2)}) rotate(${f.tilt.toFixed(1)}deg) scale(${f.scale.toFixed(2)})`;
    }
}

function fishLoop(t){
    if (!lastFrameT) lastFrameT = t;
    const dt = Math.min(0.05, (t - lastFrameT) / 1000);
    lastFrameT = t;
    if (!isPaused){
        for (let i = 0; i < fishList.length; i++){
            stepFish(fishList[i], dt, t);
        }
    }
    fishRAF = requestAnimationFrame(fishLoop);
}

function startFishEngine(){
    if (!fishRAF){
        lastFrameT = 0;
        fishRAF = requestAnimationFrame(fishLoop);
    }
}
function clearPond(container){
    fishList = fishList.filter(f => f.container !== container);
    container.querySelectorAll('.fish, .bubble').forEach(el => el.remove());
}
function revealFish(delayStep){
    fishList.forEach((f, idx) => {
        setTimeout(() => { f.el.style.opacity = f.isDecor ? '0.45' : '1'; }, idx * (delayStep || 35));
    });
}

function spawnBubbles(container){
    const count = isMobile() ? 4 : 7;
    for (let i = 0; i < count; i++){
        const b = document.createElement('div');
        b.className = 'bubble';
        const sz = 7 + Math.random() * 12;
        b.style.width = sz + 'px';
        b.style.height = sz + 'px';
        b.style.left = (Math.random() * 92 + 4) + '%';
        b.style.animationDuration = (4.5 + Math.random() * 4) + 's';
        b.style.animationDelay = (Math.random() * 3) + 's';
        container.appendChild(b);
    }
}

function spawnRipple(e, el, container){
    const r = document.createElement('div');
    r.className = 'ripple';
    const rect = container.getBoundingClientRect();
    const x = e ? (e.clientX - rect.left) : (parseFloat(el.style.left) || 0);
    const y = e ? (e.clientY - rect.top)  : (parseFloat(el.style.top)  || 0);
    r.style.left = x + 'px';
    r.style.top  = y + 'px';
    container.appendChild(r);
    setTimeout(() => r.remove(), 800);
}

function spawnSplashText(text, x, y){
    const s = document.createElement('div');
    s.className = 'splash';
    s.textContent = text;
    s.style.left = x + 'px';
    s.style.top  = y + 'px';
    document.body.appendChild(s);
    setTimeout(() => s.remove(), 800);
}

/* ============================================================
   MISSION ENGINE
   ============================================================ */
let targetNumber = 12;
let currentMissionMode = 'factors';
let correctSet = new Set();
let selected = new Set();
let lives = MAX_LIVES;
let score = 0;
let highScore = {{ $progress->high_score ?? 0 }};
let currentLevel = CURR_LVL;
let pondLocked = false;
let isPaused = false;
let gameOn = false;
let wrongModalActive = false;
let wrongTimer = null;
let lastMissionTarget = null;
let lastMissionMode = null;

/* ============================================================
   EXPANDED TARGET POOLS — many more distinct missions per grade
   ============================================================ */
const FACTOR_TARGETS = {
    4: [6, 8, 9, 10, 12, 14, 15, 16, 18, 20, 21, 22, 24, 25, 26, 27, 28, 30, 32, 33, 34, 35, 36],
    5: [12, 16, 18, 20, 21, 24, 25, 27, 28, 30, 32, 35, 36, 40, 42, 44, 45, 48, 49, 50, 54, 56, 60, 63, 64],
    6: [24, 27, 30, 32, 35, 36, 40, 42, 45, 48, 50, 54, 56, 60, 63, 64, 66, 70, 72, 78, 80, 84, 88, 90, 96, 100, 108]
};
const MULTIPLE_TARGETS = {
    4: [2, 3, 4, 5, 6, 7, 8, 9],
    5: [3, 4, 5, 6, 7, 8, 9, 11, 12, 13],
    6: [4, 6, 7, 8, 9, 11, 12, 13, 14, 15, 16, 17, 18]
};

/* Full-cycle tracking: a mission may not repeat until every mission
   in the current grade/boost tier has been played at least once. */
let recentMissionKeys = [];

function missionKey(m){ return m.mode + '|' + m.target; }

/* Build a single mission. `forcedTarget` bypasses random target selection
   so we can drive selection from the anti-repeat logic above. */
function buildMission(mode, boost, forcedTarget){
    const effGrade = Math.min(6, Math.max(4, GRADE_NUM + (boost ? 1 : 0)));
    const MIN_TOTAL_FISH = 10;
    const MAX_TOTAL_FISH = 13;
    const MAX_FACTORS = 10;

    if (mode === 'factors'){
        const pool = FACTOR_TARGETS[effGrade] || FACTOR_TARGETS[4];
        const target = forcedTarget !== undefined ? forcedTarget : pool[rand(0, pool.length - 1)];
        const allF = getFactors(target);
        if (allF.length < 2 || allF.length > MAX_FACTORS) return null;

        // Educational correctness: include ALL factors as correct answers.
        const correct = allF.slice();
        const distractors = [];
        let attempts = 0;
        const maxDist = Math.max(target + 16, 36);
        const targetTotal = Math.min(MAX_TOTAL_FISH, Math.max(MIN_TOTAL_FISH, correct.length + 4));
        while ((correct.length + distractors.length) < targetTotal && attempts < 400){
            attempts++;
            const d = rand(2, maxDist);
            if (!allF.includes(d) && !distractors.includes(d)) distractors.push(d);
        }
        return { mode: 'factors', target, correctSet: new Set(correct), nums: correct.concat(distractors) };
    } else {
        const pool = MULTIPLE_TARGETS[effGrade] || MULTIPLE_TARGETS[4];
        const target = forcedTarget !== undefined ? forcedTarget : pool[rand(0, pool.length - 1)];
        const multCount = rand(3, 5);
        const correct = [];
        let multAttempts = 0;
        while (correct.length < multCount && multAttempts < 100){
            multAttempts++;
            const m = target * rand(1, 10);
            if (!correct.includes(m)) correct.push(m);
        }
        const distractors = [];
        let attempts = 0;
        const maxDist = target * 10 + 12;
        const targetTotal = Math.max(MIN_TOTAL_FISH, correct.length + rand(3, 5));
        while ((correct.length + distractors.length) < targetTotal && attempts < 400){
            attempts++;
            const d = rand(target + 1, maxDist);
            if (d % target !== 0 && !distractors.includes(d)) distractors.push(d);
        }
        return { mode: 'multiples', target, correctSet: new Set(correct), nums: correct.concat(distractors) };
    }
}

function generateMission(){
    selected.clear();
    correctSet.clear();

    const boost = (currentLevel - 1) >= 4;
    const effGrade = Math.min(6, Math.max(4, GRADE_NUM + (boost ? 1 : 0)));

    const fPool = FACTOR_TARGETS[effGrade] || FACTOR_TARGETS[4];
    const mPool = MULTIPLE_TARGETS[effGrade] || MULTIPLE_TARGETS[4];

    // Filter factor targets that would produce a mission with too many/few factors
    const validFactorTargets = fPool.filter(t => {
        const c = getFactors(t).length;
        return c >= 2 && c <= 10;
    });
    const validMultipleTargets = mPool.slice();

    // Prune stale keys so grade/boost changes don't starve the new pool
    const validKeySet = new Set();
    validFactorTargets.forEach(t => validKeySet.add('factors|' + t));
    validMultipleTargets.forEach(t => validKeySet.add('multiples|' + t));
    recentMissionKeys = recentMissionKeys.filter(k => validKeySet.has(k));

    // Determine which targets remain unseen in this cycle
    let unseenF = validFactorTargets.filter(t => !recentMissionKeys.includes('factors|' + t));
    let unseenM = validMultipleTargets.filter(t => !recentMissionKeys.includes('multiples|' + t));

    // If every mission has been played, reset the cycle
    if (unseenF.length === 0 && unseenM.length === 0){
        recentMissionKeys = [];
        unseenF = validFactorTargets.slice();
        unseenM = validMultipleTargets.slice();
    }

    let mission = null;

    // Preferred path: pick from unseen missions, biased to alternate modes
    for (let attempt = 0; attempt < 40; attempt++){
        let mode;
        if (lastMissionMode && Math.random() < 0.65){
            mode = lastMissionMode === 'factors' ? 'multiples' : 'factors';
        } else {
            mode = Math.random() < 0.5 ? 'factors' : 'multiples';
        }
        if (mode === 'factors' && unseenF.length === 0) mode = 'multiples';
        if (mode === 'multiples' && unseenM.length === 0) mode = 'factors';

        const pool = mode === 'factors' ? unseenF : unseenM;
        if (pool.length === 0) continue;

        const target = pool[rand(0, pool.length - 1)];
        const m = buildMission(mode, boost, target);
        if (!m) continue;
        mission = m;
        break;
    }

    // Fallback: if the preferred cycle was exhausted for other reasons,
    // do one full reset and try once more (never repeating the last mission).
    if (!mission){
        recentMissionKeys = [];
        for (let attempt = 0; attempt < 60; attempt++){
            const useFactors = Math.random() < 0.5;
            const pool = useFactors ? validFactorTargets : validMultipleTargets;
            if (pool.length === 0) continue;
            const target = pool[rand(0, pool.length - 1)];
            const m = buildMission(useFactors ? 'factors' : 'multiples', boost, target);
            if (!m) continue;
            if (lastMissionMode && m.mode === lastMissionMode && m.target === lastMissionTarget) continue;
            mission = m;
            break;
        }
    }

    // Absolute last-resort fallback
    if (!mission){
        mission = buildMission('factors', boost) || buildMission('multiples', boost);
    }
    if (!mission) return;

    recentMissionKeys.push(missionKey(mission));

    lastMissionMode = mission.mode;
    lastMissionTarget = mission.target;
    targetNumber = mission.target;
    currentMissionMode = mission.mode;
    mission.correctSet.forEach(v => correctSet.add(v));

    if (mission.mode === 'factors'){
        missionMode.textContent = '🎯 Factors Mission';
        missionText.textContent = 'Catch every FACTOR of ' + targetNumber;
    } else {
        missionMode.textContent = '✖️ Multiples Mission';
        missionText.textContent = 'Catch every MULTIPLE of ' + targetNumber;
    }
    renderPond(shuffle(mission.nums));
    castBtn.disabled = false;
}

function renderPond(nums){
    clearPond(pondEl);
    spawnBubbles(pondEl);
    refreshBounds();
    const b = getFishBounds(pondEl);
    const spawns = computeSpawnPositions(nums.length, b.w, b.h);
    nums.forEach((n, i) => {
        const el = createFishEl(n, rand(0, PAL.length - 1), false);
        el.addEventListener('click', e => { toggleFish(el, n); spawnRipple(e, el, pondEl); });
        pondEl.appendChild(el);
        registerFish(el, pondEl, { spawn: spawns[i] });
    });
    const decorCount = isMobile() ? 1 : 2;
    for (let i = 0; i < decorCount; i++){
        const el = createDecorFishEl(rand(0, PAL.length - 1));
        pondEl.appendChild(el);
        registerFish(el, pondEl, { speed: 20 + Math.random() * 14, isDecor: true, sepRadius: 68 });
    }
    revealFish(35);
}

function toggleFish(el, n){
    if (!gameOn || pondLocked || isPaused) return;
    if (selected.has(n)){ selected.delete(n); el.classList.remove('picked'); }
    else                { selected.add(n);    el.classList.add('picked'); }
}

function joinList(arr){
    arr = arr.slice().sort((a,b) => a - b);
    if (arr.length === 1) return String(arr[0]);
    if (arr.length === 2) return arr[0] + ' and ' + arr[1];
    return arr.slice(0, -1).join(', ') + ', and ' + arr[arr.length - 1];
}

function buildWrongExplanation(){
    const modeWord      = currentMissionMode === 'factors' ? 'factor'  : 'multiple';
    const modeWordPlural= currentMissionMode === 'factors' ? 'factors' : 'multiples';
    const correct = Array.from(correctSet).sort((a,b) => a - b);
    const wrongPicks = Array.from(selected).filter(v => !correctSet.has(v)).sort((a,b) => a - b);
    const missed = correct.filter(v => !selected.has(v));
    let html = '';
    if (wrongPicks.length > 0){
        const verb = wrongPicks.length === 1 ? 'is' : 'are';
        html += `<div class="wr-line wr-bad">❌ <span><strong>${joinList(wrongPicks)}</strong> ${verb} not a ${modeWord} of <strong>${targetNumber}</strong>.</span></div>`;
    }
    if (missed.length > 0){
        const verb = missed.length === 1 ? 'is a' : 'are';
        html += `<div class="wr-line wr-miss">⚠️ <span>You missed <strong>${joinList(missed)}</strong> • ${verb === 'is a' ? 'it' : 'they'} <em>${verb} ${modeWord}${missed.length === 1 ? '' : 's'}</em> of ${targetNumber}.</span></div>`;
    }
    html += `<div class="wr-line wr-info">💡 <span>Correct ${modeWordPlural}: <strong>${joinList(correct)}</strong></span></div>`;
    return html;
}

function showWrongModal(){
    wrongModalActive = true;
    wrongReasonEl.innerHTML = buildWrongExplanation();
    wrongOverlay.classList.add('show');
    wrongOverlay.scrollTop = 0;
    wrongProgressEl.style.transition = 'none';
    wrongProgressEl.style.width = '100%';
    void wrongProgressEl.offsetWidth;
    wrongProgressEl.style.transition = 'width ' + (WRONG_MODAL_MS/1000) + 's linear';
    wrongProgressEl.style.width = '0%';
    clearTimeout(wrongTimer);
    wrongTimer = setTimeout(proceedAfterWrong, WRONG_MODAL_MS);
}
function proceedAfterWrong(){
    if (!wrongModalActive) return;
    wrongModalActive = false;
    clearTimeout(wrongTimer);
    wrongOverlay.classList.remove('show');
    if (lives <= 0){ endGame(false); return; }
    pondLocked = false;
    generateMission();
}
wrongContinueBtn.addEventListener('click', proceedAfterWrong);

function castNet(){
    if (!gameOn || pondLocked || isPaused) return;
    pondLocked = true;
    castBtn.disabled = true;
    const fishEls = pondEl.querySelectorAll('.fish:not(.fish--decor)');
    const wrongPicks = [];
    const missed = [];
    fishEls.forEach(el => {
        const val = parseInt(el.dataset.val, 10);
        const isCorrect = correctSet.has(val);
        const isPicked  = selected.has(val);
        if (isPicked && isCorrect)  el.classList.add('correctReveal');
        if (isPicked && !isCorrect){ el.classList.add('wrongPick'); wrongPicks.push(val); }
        if (!isPicked && isCorrect){ el.classList.add('missedReveal'); missed.push(val); }
    });
    const isPerfect = (wrongPicks.length === 0 && missed.length === 0);
    const rect = pondEl.getBoundingClientRect();
    const cx = rect.left + rect.width / 2;
    const cy = Math.max(80, Math.min(window.innerHeight - 140, rect.top + rect.height / 2));
    if (isPerfect){
        score++;
        
        // Small confetti burst for correct catch!
        fireConfetti(5);
        
        spawnSplashText('🎯 Perfect Catch! +1', cx, cy);
        // Show success feedback with Continue button
        if (window.showGameFeedback) {
            const nextAction = () => {
                pondLocked = false;
                if (score >= WIN_POINTS){ endGame(true); }
                else { generateMission(); }
            };
            window.showGameFeedback(true, null, 2000, nextAction, null, '🐟');
        }
        updateHUD();
        // Feedback replaces the setTimeout
    } else {
        lives--;
        updateHUD();
        spawnSplashText('💔 -1 Life', cx, cy);
        // Show encouraging feedback for wrong answer with Continue button
        const correct = Array.from(correctSet).sort((a,b) => a - b);
        const correctAnswer = joinList(correct);
        if (window.showGameFeedback) {
            const nextAction = () => {
                if (lives <= 0) { 
                    endGame(false); 
                } else {
                    pondLocked = false;
                    generateMission();
                }
            };
            window.showGameFeedback(false, correctAnswer, 3000, nextAction, null, '🐟');
        }
        // Fallback if showGameFeedback doesn't exist
        if (!window.showGameFeedback) {
            setTimeout(() => {
                if (lives <= 0) { 
                    endGame(false); 
                } else {
                    pondLocked = false;
                    generateMission();
                }
            }, 3000);
        }
    }
}

function updateHUD(){
    livesEl.innerHTML = '&#x2764;&#xFE0F;'.repeat(Math.max(0, lives)) + '&#x1F5A4;'.repeat(Math.max(0, MAX_LIVES - lives));
    scoreValEl.textContent = score;
    const pct = Math.round((score / WIN_POINTS) * 100);
    pfillEl.style.width = pct + '%';
    plabelEl.textContent = score + ' / ' + WIN_POINTS + ' catches';
    ppctEl.textContent = pct + '%';
    lvlBadgeEl.textContent = 'LVL ' + currentLevel;
}

function endGame(won){
    gameOn = false;
    const st = score >= 9 ? 3 : score >= 6 ? 2 : 1;
    bnrStars.textContent = '⭐'.repeat(st);
    if (won){
        // Fire confetti!
        fireConfetti(currentLevel >= MAX_LVL ? 50 : 30);
        
        if (currentLevel < MAX_LVL){
            currentLevel++;
            saveProgress(currentLevel);
            bnrIco.textContent = '🏆';
            bnrTitle.textContent = 'Level ' + (currentLevel - 1) + ' Complete!';
            bnrMsg.textContent = '10 perfect catches! Moving to Level ' + currentLevel + '.';
            bnrPlayBtn.textContent = '▶ Play Level ' + currentLevel;
        } else {
            saveProgress(currentLevel);
            bnrIco.textContent = '🎉';
            bnrTitle.textContent = 'Master Angler!';
            bnrMsg.textContent = 'You cleared all ' + MAX_LVL + ' levels!';
            bnrPlayBtn.textContent = '🔄 Play Again';
        }
    } else {
        bnrIco.textContent = '😔';
        bnrTitle.textContent = 'Out of Bait!';
        bnrMsg.textContent = 'Scored ' + score + ' catches. Try again!';
        bnrPlayBtn.textContent = '🔄 Try Again';
    }
    endBanner.classList.add('show');
    if (isMobile()){
        const gw = document.getElementById('gw');
        if (gw) gw.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function saveProgress(lvl){
    const passed = score >= WIN_POINTS; // Need 10 catches to win
    if (score > highScore){ highScore = score; hsValEl.textContent = highScore; }
    const totalQ = Math.max(1, score + (MAX_LIVES - lives));
    const base40Score = Math.round(40 + (Math.min(score, totalQ) / totalQ) * 60);
    
    const params = {
        game_id: GAME_ID,
        level: lvl,
        score: base40Score,
        passed: passed ? 1 : 0,
        // No question-level tracking in this game
        correct_count: score, // Each catch counts as a correct answer
        total_questions: totalQ, // Attempts = catches + missed
        _token: CSRF
    };
    
    fetch('/student/update-progress', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': CSRF },
        body: new URLSearchParams(params)
    });
}

function startGame(){
    lives = MAX_LIVES;
    score = 0;
    gameOn = true;
    isPaused = false;
    const pauseOv = document.getElementById('pauseOverlay');
    if (pauseOv) pauseOv.classList.remove('active');
    const pauseBtn = document.getElementById('pauseBtn');
    if (pauseBtn){
        pauseBtn.classList.remove('paused');
        pauseBtn.innerHTML = '<i class="bi bi-pause-fill"></i> <span>Pause</span>';
    }
    pondLocked = false;
    wrongModalActive = false;
    clearTimeout(wrongTimer);
    wrongOverlay.classList.remove('show');
    endBanner.classList.remove('show');
    castBtn.disabled = false;
    updateHUD();
    refreshBounds();
    setupPondDecor(pondEl);
    generateMission();
    startFishEngine();
}

if (startBtn){
    startBtn.addEventListener('click', () => {
        overlay.classList.add('hidden');
        gameScreen.style.display = 'flex';
        refreshBounds();
        startGame();
    });
}

bnrPlayBtn.addEventListener('click', () => {
    endBanner.classList.remove('show');
    if (currentLevel > MAX_LVL) currentLevel = CURR_LVL;
    startGame();
});

castBtn.addEventListener('click', castNet);

window.togglePause = function(){
    if (!gameOn) return;
    if (overlay && !overlay.classList.contains('hidden')) return;

    isPaused = !isPaused;
    const pauseOv = document.getElementById('pauseOverlay');
    const btn = document.getElementById('pauseBtn');
    if (isPaused){
        if (pauseOv) pauseOv.classList.add('active');
        if (btn){
            btn.classList.add('paused');
            btn.innerHTML = '<i class="bi bi-play-fill"></i> <span>Resume</span>';
        }
    } else {
        if (pauseOv) pauseOv.classList.remove('active');
        if (btn){
            btn.classList.remove('paused');
            btn.innerHTML = '<i class="bi bi-pause-fill"></i> <span>Pause</span>';
        }
    }
};

window.addEventListener('keydown', (e) => {
    if (e.key === 'p' || e.key === 'P' || e.key === 'Escape'){
        if (gameOn && !endBanner.classList.contains('show')){
            if (overlay && !overlay.classList.contains('hidden')){
                window.closeTut();
            } else {
                window.togglePause();
            }
        }
    }
    if ((e.key === ' ' || e.key === 'Enter') && gameOn && !pondLocked && !isPaused){
        if (document.activeElement && document.activeElement.tagName === 'BUTTON') return;
        e.preventDefault();
        castNet();
    }
});

let tutOpenedFromGame = false;
let currentFcCard = 1;
const TOTAL_FC_CARDS = 3;

window.openTut = function(fromGame = false){
    tutOpenedFromGame = fromGame;
    const ov = document.getElementById('overlay');
    const topActionBtn = document.getElementById('fcQuickActionBtn');

    if (fromGame){
        isPaused = true;
        const pauseOv = document.getElementById('pauseOverlay');
        if (pauseOv) pauseOv.classList.remove('active');
        if (topActionBtn){
            topActionBtn.className = 'fc-quick-action-btn is-close';
            topActionBtn.innerHTML = '&times;';
            topActionBtn.title = 'Close Tutorial';
            topActionBtn.onclick = () => closeTut(false);
        }
    } else {
        if (topActionBtn){
            topActionBtn.className = 'fc-quick-action-btn';
            topActionBtn.innerHTML = '<span>Skip to Play</span> <i class="bi bi-arrow-right-short"></i>';
            topActionBtn.title = 'Skip Instructions';
            topActionBtn.onclick = () => closeTut(true);
        }
    }

    if (ov){
        ov.classList.remove('hidden');
        ov.scrollTop = 0;
    }
    resetTry();
    goFlashCard(1);
};

window.goFlashCard = function(cardNum){
    if (cardNum < 1) cardNum = 1;
    if (cardNum > TOTAL_FC_CARDS) cardNum = TOTAL_FC_CARDS;
    currentFcCard = cardNum;

    for (let i = 1; i <= TOTAL_FC_CARDS; i++){
        const slide = document.getElementById('fcSlide' + i);
        if (slide) slide.classList.toggle('hidden', i !== currentFcCard);
    }

    const dots = document.querySelectorAll('#fcDots .fc-dot');
    dots.forEach((dot, idx) => {
        dot.classList.toggle('active', idx === currentFcCard - 1);
    });

    const badge = document.getElementById('fcBadge');
    if (badge){
        const tags = ['THE MISSION', 'TRY IT', 'LET\'S GO'];
        const prefix = tutOpenedFromGame ? 'TUTORIAL' : 'HOW TO PLAY';
        badge.textContent = '🃏 ' + prefix + ' • CARD ' + currentFcCard + ' OF ' + TOTAL_FC_CARDS + ' • ' + tags[currentFcCard - 1];
    }

    const prevBtn = document.getElementById('fcPrevBtn');
    if (prevBtn){
        prevBtn.disabled = (currentFcCard === 1);
    }

    const nextBtn = document.getElementById('fcNextBtn');
    if (nextBtn){
        if (currentFcCard === TOTAL_FC_CARDS){
            if (tutOpenedFromGame){
                nextBtn.innerHTML = '<span>🎮 Return to Game</span>';
            } else {
                nextBtn.innerHTML = '<span>🎣 Start Fishing!</span>';
            }
        } else {
            nextBtn.innerHTML = '<span>Next</span> <i class="bi bi-arrow-right"></i>';
        }
    }
};

window.stepFlashCard = function(delta){
    if (currentFcCard === TOTAL_FC_CARDS && delta > 0){
        closeTut(true);
        return;
    }
    goFlashCard(currentFcCard + delta);
};

window.closeTut = function(andStartGame = false){
    const ov = document.getElementById('overlay');
    if (ov) ov.classList.add('hidden');

    if (tutOpenedFromGame){
        isPaused = false;
        const pauseBtn = document.getElementById('pauseBtn');
        if (pauseBtn){
            pauseBtn.classList.remove('paused');
            pauseBtn.innerHTML = '<i class="bi bi-pause-fill"></i> <span>Pause</span>';
        }
    } else {
        if (andStartGame){
            gameScreen.style.display = 'flex';
            refreshBounds();
            startGame();
        }
    }
};

/* ============================================================
   TUTORIAL "TRY IT" MINI GAME
   ============================================================ */
const tryMsgEl = document.getElementById('tryMsg');
function resetTry(){
    document.querySelectorAll('#tryStrip .try-fish').forEach(b => b.classList.remove('ok', 'no'));
    if (tryMsgEl) tryMsgEl.textContent = 'Tap a fish! 🐟';
}
document.querySelectorAll('#tryStrip .try-fish').forEach(btn => {
    btn.addEventListener('click', () => {
        const ok = btn.dataset.ok === '1';
        btn.classList.remove('ok', 'no');
        void btn.offsetWidth;
        btn.classList.add(ok ? 'ok' : 'no');
        tryMsgEl.textContent = ok
            ? '🎉 Yes! 6 ÷ ' + btn.textContent + ' has no leftover!'
            : '❌ Oops! ' + btn.textContent + ' leaves a leftover.';
        if (document.querySelectorAll('#tryStrip .try-fish.ok').length === 4){
            tryMsgEl.textContent = '🌟 You found them all! 1, 2, 3, 6!';
        }
    });
});

(function init(){
    openTut(false);
    setupPondDecor(pondEl);
    startFishEngine();
})();

})();

// Confetti function
function fireConfetti(n) {
    const colors = ['#6366f1', '#34d399', '#f43f5e', '#fbbf24', '#38bdf8', '#a855f7'];
    for (let i = 0; i < n; i++) {
        setTimeout(() => {
            const piece = document.createElement('div');
            piece.className = 'confetti-piece';
            piece.style.left = Math.random() * 100 + 'vw';
            piece.style.background = colors[Math.floor(Math.random() * colors.length)];
            piece.style.animationDuration = (2.5 + Math.random()) + 's';
            document.body.appendChild(piece);
            setTimeout(() => piece.remove(), 3500);
        }, i * 25);
    }
}
</script>
@endsection