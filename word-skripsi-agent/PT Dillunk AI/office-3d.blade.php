<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PT DILLUNK AI — 3-Floor Isometric HQ</title>

  <!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Alpine.js -->
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>

  <!-- Three.js r160 ES Module Import Map -->
  <script type="importmap">
  {
    "imports": {
      "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
      "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
    }
  }
  </script>

  <style>
    *, *::before, *::after { box-sizing: border-box; }
    html, body {
      width: 100%;
      height: 100%;
      margin: 0;
      padding: 0;
      overflow: hidden;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background: #eadcc7;
      user-select: none;
    }

    #canvas-wrap {
      position: fixed;
      inset: 0;
      z-index: 0;
      overflow: hidden;
    }
    #three-canvas {
      display: block;
      width: 100% !important;
      height: 100% !important;
      touch-action: none;
    }

    #badges-layer {
      position: fixed;
      inset: 0;
      z-index: 8;
      pointer-events: none;
      overflow: hidden;
    }

    .char-pill {
      position: absolute;
      transform: translate(-50%, -100%);
      background: rgba(13, 17, 29, 0.72);
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 9999px;
      padding: 2px 7px 2px 5px;
      display: flex;
      align-items: center;
      gap: 4px;
      white-space: nowrap;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.22);
      transition: border-color 0.25s ease, box-shadow 0.25s ease, opacity 0.2s ease, transform 0.2s ease;
      max-width: 96px;
      opacity: 0.75;
    }
    .char-pill.is-active {
      background: rgba(10, 14, 24, 0.94);
      padding: 2px 8px 2px 6px;
      max-width: 110px;
      opacity: 1;
      z-index: 12;
      box-shadow: 0 5px 14px rgba(0, 0, 0, 0.35);
    }
    .char-pill-dot {
      width: 5px;
      height: 5px;
      border-radius: 9999px;
      flex-shrink: 0;
    }
    .char-pill.is-active .char-pill-dot {
      width: 6px;
      height: 6px;
    }
    .char-pill-dot.pulse {
      animation: badgePulse 1.1s ease-in-out infinite;
    }
    .boss-pill {
      max-width: 132px;
      padding: 2.5px 8px 2.5px 6px;
      background: rgba(12, 10, 26, 0.88);
      opacity: 0.95;
    }
    .ceo-pill {
      max-width: 240px;
      border-color: #fbbf24;
      background: rgba(35, 25, 8, 0.94);
      box-shadow: 0 0 18px rgba(251, 191, 36, 0.35), 0 5px 14px rgba(0, 0, 0, 0.35);
    }
    .ceo-pill .char-pill-role,
    .ceo-pill .char-pill-status { max-width: 214px; }
    .special-agent-pill { max-width: 210px; }
    .special-agent-pill .char-pill-role,
    .special-agent-pill .char-pill-status { max-width: 184px; }
    .ceo-pill.special-agent-pill { max-width: 240px; }
    .ceo-pill.special-agent-pill .char-pill-role,
    .ceo-pill.special-agent-pill .char-pill-status { max-width: 214px; }
    .boss-pill .char-pill-role { max-width: 112px; font-size: 9px; }
    .boss-pill .char-pill-status { max-width: 112px; font-size: 8px; }
    .boss-react-pill {
      position: absolute;
      transform: translate(-50%, -100%);
      background: rgba(15, 10, 30, 0.94);
      border: 1.5px solid #a855f7;
      border-radius: 9999px;
      padding: 2px 9px;
      font-size: 10px;
      font-weight: 800;
      color: #ffffff;
      white-space: nowrap;
      pointer-events: none;
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
      animation: bossPop 0.9s ease-in-out infinite alternate;
      z-index: 16;
    }
    @keyframes bossPop {
      0% { transform: translate(-50%, -100%) scale(0.98); }
      100% { transform: translate(-50%, -108%) scale(1.04); }
    }
    .char-pill-text {
      display: flex;
      flex-direction: column;
      line-height: 1.08;
      min-width: 0;
    }
    .char-pill-role {
      font-size: 9px;
      font-weight: 700;
      color: #e2e8f0;
      letter-spacing: 0.01em;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 78px;
    }
    .char-pill.is-active .char-pill-role {
      font-size: 9.5px;
      font-weight: 800;
      color: #ffffff;
      max-width: 92px;
    }
    .char-pill.fasum-pill { max-width: 210px; opacity: 0.96; }
    .char-pill.fasum-pill .char-pill-role,
    .char-pill.fasum-pill .char-pill-status { max-width: 184px; }
    .char-pill-status {
      font-size: 8.5px;
      font-weight: 600;
      color: #cbd5e1;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 92px;
    }
    .chat-bubble {
      position: absolute;
      transform: translate(-50%, -100%);
      z-index: 15;
      padding: 2px 5px;
      border: 1px solid rgba(255, 255, 255, 0.25);
      border-radius: 9999px;
      background: rgba(15, 23, 42, 0.92);
      font-size: 12px;
      line-height: 1;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.35);
    }

    @media (max-width: 640px) {
      .char-pill {
        padding: 1.5px 6px 1.5px 4px;
        max-width: 78px;
        gap: 3px;
      }
      .char-pill.is-active {
        max-width: 102px;
      }
      .char-pill.fasum-pill { max-width: 150px; }
      .char-pill.fasum-pill .char-pill-role,
      .char-pill.fasum-pill .char-pill-status { max-width: 124px; font-size: 7.5px; }
      .ceo-pill.special-agent-pill { max-width: 180px; }
      .ceo-pill.special-agent-pill .char-pill-role,
      .ceo-pill.special-agent-pill .char-pill-status { max-width: 154px; font-size: 7.5px; }
      .char-pill-role { font-size: 7.5px; max-width: 62px; }
      .char-pill.is-active .char-pill-role { font-size: 8px; max-width: 84px; }
      .char-pill-status { font-size: 7.5px; max-width: 84px; }
    }

    @keyframes badgePulse {
      0%, 100% { transform: scale(1); opacity: 0.85; }
      50% { transform: scale(1.35); opacity: 1; }
    }

    .hud-glass {
      background: rgba(14, 19, 33, 0.82);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      border: 1px solid rgba(255, 255, 255, 0.14);
      box-shadow: 0 12px 32px rgba(10, 14, 26, 0.30);
    }

    .hud-scroll::-webkit-scrollbar { width: 4px; }
    .hud-scroll::-webkit-scrollbar-thumb {
      background: rgba(148, 163, 184, 0.35);
      border-radius: 9999px;
    }
    @media (max-width: 640px) {
      #office-status-banner { top: 3.25rem; }
      #camera-boss-hud { bottom: 3.25rem; }
    }
  </style>
</head>
<body x-data="dioramaHq()" x-init="init()">

  <!-- ───────── 3D CANVAS ───────── -->
  <div id="canvas-wrap">
    <canvas id="three-canvas"></canvas>
  </div>

  <!-- ───────── FLOATING PILL BADGES (15 SPECIALISTS + 3 BOSSES + QA + MAINTENANCE) ───────── -->
  <div id="badges-layer">
    <template x-for="spec in specialists" :key="spec.id">
      <div :id="'badge-' + spec.id"
           class="char-pill"
           :class="roleStates[spec.id]?.active ? 'is-active' : ''"
           :title="displayEmployeeName(spec)"
           :style="badgeStyle(spec)"
           style="display:none;">
        <span class="char-pill-dot"
              :class="roleStates[spec.id]?.active ? 'pulse' : ''"
              :style="`background:${spec.hex}; box-shadow: 0 0 8px ${spec.hex};`"></span>
        <div class="char-pill-text">
          <span class="char-pill-role" x-text="displayEmployeeName(spec)"></span>
          <span class="char-pill-status"
                x-show="roleStates[spec.id]?.active || roleStates[spec.id]?.statusText !== 'Istirahat / Siap perintah'"
                x-text="roleStates[spec.id]?.file || roleStates[spec.id]?.statusText"></span>
        </div>
      </div>
      <div :id="'chat-' + spec.id" class="chat-bubble" style="display:none;"></div>
    </template>

    <!-- Boss Antigravity Badge -->
    <div id="badge-boss-antigravity" class="char-pill boss-pill" style="display:none; border-color:#a855f7;">
      <span id="boss-ag-dot" class="char-pill-dot" style="background:#a855f7; box-shadow:0 0 8px #a855f7;"></span>
      <div class="char-pill-text">
        <span class="char-pill-role" style="color:#e9d5ff;">👑 Antigravity</span>
        <span class="char-pill-status" id="boss-ag-status">Santai VIP ☕</span>
      </div>
    </div>
    <!-- Boss Kilo Code Badge -->
    <div id="badge-boss-kilocode" class="char-pill boss-pill" style="display:none; border-color:#f97316;">
      <span id="boss-kc-dot" class="char-pill-dot" style="background:#f97316; box-shadow:0 0 8px #f97316;"></span>
      <div class="char-pill-text">
        <span class="char-pill-role" style="color:#fed7aa;">👑 Kilo Code</span>
        <span class="char-pill-status" id="boss-kc-status">Santai VIP ☕</span>
      </div>
    </div>
    <div id="badge-boss-copilot" class="char-pill boss-pill" style="display:none; border-color:#58a6ff;">
      <span id="boss-copilot-dot" class="char-pill-dot" style="background:#58a6ff; box-shadow:0 0 8px #58a6ff;"></span>
      <div class="char-pill-text">
        <span class="char-pill-role" style="color:#f0f6fc;">👑 Boss Copilot</span>
        <span class="char-pill-status" id="boss-copilot-status">Santai VIP ☕</span>
      </div>
    </div>
    <div id="badge-senior-qa" class="char-pill boss-pill special-agent-pill" style="display:none; border-color:#39d353;">
      <span id="senior-qa-dot" class="char-pill-dot" style="background:#39d353; box-shadow:0 0 8px #39d353;"></span>
      <div class="char-pill-text">
        <span class="char-pill-role" style="color:#b7f7c5;">Senior QA Agent</span>
        <span class="char-pill-status" id="senior-qa-status">Tidur / Standby Audit</span>
      </div>
    </div>
    <div id="badge-git-courier" class="char-pill boss-pill special-agent-pill" style="display:none; border-color:#58a6ff;">
      <span id="git-courier-dot" class="char-pill-dot" style="background:#58a6ff; box-shadow:0 0 8px #58a6ff;"></span>
      <div class="char-pill-text">
        <span class="char-pill-role" style="color:#dbeafe;">Git Courier</span>
        <span class="char-pill-status" id="git-courier-status">Siap Push ke GitHub</span>
      </div>
    </div>
    <div id="badge-office-maintenance" class="char-pill" style="display:none; border-color:#f59e0b;">
      <span class="char-pill-dot" id="office-maintenance-dot" style="background:#fbbf24; box-shadow:0 0 8px #fbbf24;"></span>
      <div class="char-pill-text">
        <span class="char-pill-role" style="color:#fde68a;">Teknisi Kantor</span>
        <span class="char-pill-status" id="office-maintenance-status">Standby Bengkel</span>
      </div>
    </div>
    <div id="badge-ceo" class="char-pill ceo-pill special-agent-pill" style="display:none;">
      <span class="char-pill-dot pulse" style="background:#fbbf24; box-shadow:0 0 10px #fbbf24;"></span>
      <div class="char-pill-text">
        <span id="ceo-badge-name" class="char-pill-role" style="color:#fde68a;">👑 CEO Muhammad Fadhil Mumin • Founder & CEO</span>
        <span id="ceo-badge-status" class="char-pill-status">Owner Mode • Santai</span>
      </div>
    </div>
    <div id="boss-pill-antigravity" class="boss-react-pill" style="display:none; border-color:#22d3ee;"></div>
    <div id="boss-pill-kilocode" class="boss-react-pill" style="display:none; border-color:#fbbf24;"></div>
    <div id="boss-pill-copilot" class="boss-react-pill" style="display:none; border-color:#58a6ff;"></div>
  </div>

  <!-- ───────── TOP-RIGHT: STATUS BANNER (KEEP) ───────── -->
  <div id="office-status-banner" x-show="window.innerWidth >= 640 || !showControls"
       class="fixed top-4 right-4 z-20 max-w-[calc(100vw-24px)] flex flex-col items-end gap-1.5 pointer-events-none">
    <div class="hud-glass rounded-full px-3.5 py-1.5 flex items-center gap-2.5 text-white pointer-events-auto max-w-full text-right">
      <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shrink-0 animate-pulse shadow-[0_0_10px_#34d399]"></span>
      <span class="text-[11px] sm:text-xs font-semibold tracking-tight truncate">
        PT DILLUNK AI <span class="text-amber-300 mx-0.5">•</span>
        <span x-text="'Proyek: ' + projectName"></span>
      </span>
      <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
            :class="activeCount > 0 ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-slate-700/60 text-slate-300 border border-white/10'"
            x-text="activeCount > 0 ? activeCount + '/15 Kerja' : '15 Idle'"></span>
    </div>
  </div>

  <!-- ───────── BOTTOM-RIGHT: COLLAPSIBLE CAMERA + BOSS HUD ───────── -->
  <div id="camera-boss-hud" class="fixed bottom-4 right-4 z-20 pointer-events-none">
    <div x-show="showCameraControls" x-transition
         class="absolute bottom-full right-0 mb-2 hud-glass rounded-2xl p-2 flex flex-col gap-1.5 pointer-events-auto w-[420px] max-w-[calc(100vw-32px)]">
      <div class="rounded-xl p-1 flex flex-wrap items-center justify-end gap-1">
        <button @click="setCameraView('overview')"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer"
                :class="cameraView === 'overview' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-300 hover:bg-white/10'">
          🏢 Overview
        </button>
        <button @click="setCameraView('floor1')"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer"
                :class="cameraView === 'floor1' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-300 hover:bg-white/10'">
          1️⃣ Lantai 1
        </button>
        <button @click="setCameraView('floor2')"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer"
                :class="cameraView === 'floor2' ? 'bg-amber-500 text-slate-950 shadow' : 'text-slate-300 hover:bg-white/10'">
          2️⃣ Lantai 2
        </button>
        <button @click="setCameraView('floor3')"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer"
                :class="cameraView === 'floor3' ? 'bg-violet-500 text-white shadow' : 'text-slate-300 hover:bg-white/10'">
          3 Lantai 3D
        </button>
        <button @click="setCameraView('fasum')"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer"
                :class="cameraView === 'fasum' ? 'bg-emerald-500 text-slate-950 shadow' : 'text-slate-300 hover:bg-white/10'">
          🌳 Area Fasum
        </button>
        <button @click="resetCamera()"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer text-slate-200 hover:bg-white/10">
          ↩ Reset Kamera
        </button>
        <button @click="toggleXray()"
                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition cursor-pointer"
                :class="xrayMode ? 'bg-cyan-500 text-slate-950 shadow' : 'text-slate-200 hover:bg-white/10'">
          <span x-text="xrayMode ? '👁 Tembus Pandang: ON' : '👁 Mode Tembus Pandang'"></span>
        </button>
      </div>
      <div class="rounded-xl p-1 flex items-center gap-1 pointer-events-auto flex-wrap justify-end">
        <span class="text-[10px] text-amber-300 px-2 font-bold">Boss Aktif:</span>
        <template x-for="m in [{k:'antigravity',l:'🟣 Antigravity'},{k:'kilocode',l:'🟠 Kilo Code'},{k:'copilot',l:'🔵 Copilot'},{k:'all',l:'⚡ Semua'},{k:'auto',l:'🤖 Otomatis'}]" :key="m.k">
          <button @click="setBossMode(m.k)"
                  class="px-2 py-0.5 rounded-full text-[10px] font-bold transition cursor-pointer"
                  :class="bossMode === m.k ? (m.k === 'copilot' ? 'bg-blue-600 text-white shadow' : 'bg-violet-500 text-white shadow') : 'text-slate-300 hover:bg-white/10'"
                  x-text="m.l"></button>
        </template>
      </div>
    </div>
    <button @click="showCameraControls = !showCameraControls"
            :aria-expanded="showCameraControls.toString()"
            class="hud-glass text-white text-[11px] font-bold px-3 py-1.5 rounded-full flex items-center gap-2 hover:bg-slate-800/90 transition cursor-pointer pointer-events-auto">
      <span>🎥 Kamera & Boss</span>
      <span class="text-[9px] font-semibold text-slate-300" x-text="cameraBossSummary"></span>
      <span class="text-slate-400 text-[10px]" x-text="showCameraControls ? '▲' : '▼'"></span>
    </button>
  </div>

  <!-- ───────── TOP-LEFT: MARKAS & SIMULASI ───────── -->
  <div class="fixed top-4 left-4 z-20 flex flex-col gap-2 w-[276px] max-w-[calc(100vw-24px)]">
    <div class="flex items-center gap-1.5">
      <button @click="showControls = !showControls"
              class="hud-glass text-white text-[11px] font-bold px-3 py-1.5 rounded-full flex items-center gap-1.5 hover:bg-slate-800/90 transition cursor-pointer">
        <span>🎛️</span>
        <span>Markas & Simulasi</span>
        <span class="text-slate-400 text-[10px]" x-text="showControls ? '▲' : '▼'"></span>
      </button>
    </div>

    <div x-show="showControls" x-transition
         class="hud-glass rounded-2xl p-3 text-white flex flex-col gap-2.5 max-h-[calc(100vh-72px)] overflow-y-auto hud-scroll">

      <!-- Simulate All 15 Specialists Button -->
      <button @click="toggleSimulateAll()"
              class="w-full py-2 px-3 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5 cursor-pointer shadow-lg"
              :class="simAllActive
                ? 'bg-gradient-to-r from-rose-500 to-amber-500 text-white hover:opacity-90'
                : 'bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 text-white hover:opacity-90'">
        <span x-text="simAllActive ? '🛌 Kembalikan Semua Istirahat' : '⚡ Tes 15 Karyawan Kerja'"></span>
      </button>
      <button @click="window._office?.celebrateTests()"
              class="w-full py-1.5 px-3 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1.5 cursor-pointer bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 hover:bg-emerald-500/30">
        🎉 Rayakan Test Lolos
      </button>
      <button @click="window._office?.triggerSecurityAudit()"
              class="w-full py-1.5 px-3 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1.5 cursor-pointer bg-cyan-500/20 text-cyan-100 border border-cyan-400/30 hover:bg-cyan-500/30">
        🛡️ Tes Audit Bareng Bos
      </button>
      <button @click="window._office?.triggerGitSync('Tes upload GitHub dari HUD')"
              class="w-full py-1.5 px-3 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1.5 cursor-pointer bg-blue-500/20 text-blue-100 border border-blue-400/30 hover:bg-blue-500/30">
        ☁️ Tes Upload GitHub
      </button>
      <button @click="window._office?.dispatchOfficeMaintenance('office-3d.blade.php', 'general')"
              class="w-full py-1.5 px-3 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1.5 cursor-pointer bg-amber-500/20 text-amber-100 border border-amber-400/30 hover:bg-amber-500/30">
        🦺 Tes Renovasi Kantor
      </button>

      <details class="rounded-xl border border-amber-300/20 bg-slate-950/35">
        <summary class="cursor-pointer px-2.5 py-2 text-[10px] font-bold text-amber-200">👥 Mode HRD · Nama & Seragam</summary>
        <div class="hud-scroll max-h-56 overflow-y-auto px-2.5 pb-2.5 flex flex-col gap-2">
          <label class="flex items-center justify-between gap-2 text-[9px] text-slate-300">
            <span>Nama CEO</span>
            <input x-model="ceoName" @input.debounce.300ms="updateCeoName()"
                   maxlength="48" class="w-36 rounded-md border border-white/10 bg-slate-900 px-2 py-1 text-[9px] text-white outline-none">
          </label>
          <label class="flex items-center justify-between gap-2 text-[9px] text-slate-300">
            <span>Warna seragam divisi</span>
            <input type="color" x-model="uniformColor" @input="saveHrdSettings(); window._office?.setUniformColor(uniformColor)"
                   class="h-7 w-10 cursor-pointer rounded border border-white/20 bg-transparent">
          </label>
          <div class="flex flex-col gap-1 border-t border-white/10 pt-2">
            <span class="text-[9px] font-bold uppercase tracking-wide text-slate-400">Nama 15 karyawan</span>
            <template x-for="spec in specialists" :key="'hrd-' + spec.id">
              <label class="flex items-center justify-between gap-2 text-[9px] text-slate-300">
                <span class="w-20 shrink-0 truncate" x-text="spec.short"></span>
                <input x-model="employeeNames[spec.id]" @input.debounce.300ms="saveHrdSettings(); window._office?.setEmployeeName(spec.id, employeeNames[spec.id])"
                       :aria-label="'Nama ' + spec.label" maxlength="32"
                       class="min-w-0 flex-1 rounded-md border border-white/10 bg-slate-900 px-2 py-1 text-[9px] text-white outline-none">
              </label>
            </template>
          </div>
          <span x-show="hrdSaveError" x-text="hrdSaveError" class="text-[9px] text-rose-300"></span>
        </div>
      </details>

      <!-- 15 Specialist Quick-Test Grid -->
      <div>
        <div class="flex items-center justify-between mb-1.5">
          <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">15 Spesialis (L1 & L2)</span>
          <span class="text-[9.5px] text-amber-300 font-semibold" x-text="activeCount + '/15 aktif'"></span>
        </div>
        <div class="hud-scroll max-h-44 overflow-y-auto grid grid-cols-3 gap-1 pr-0.5">
          <template x-for="spec in specialists" :key="'chip-' + spec.id">
            <button @click="simulateRole(spec.id)"
                    :title="spec.label + ' (Lantai ' + spec.floor + ')'"
                    class="flex items-center gap-1 px-1.5 py-1.5 rounded-lg text-left text-[9.5px] font-semibold transition border cursor-pointer"
                    :class="roleStates[spec.id]?.active
                      ? 'bg-white/20 text-white border-white/35'
                      : 'bg-slate-900/55 text-slate-300 border-white/10 hover:bg-white/10'">
              <span class="w-1.5 h-1.5 rounded-full shrink-0"
                    :class="roleStates[spec.id]?.active ? 'animate-ping' : ''"
                    :style="`background:${spec.hex}`"></span>
              <span class="truncate" x-text="spec.short"></span>
            </button>
          </template>
        </div>
      </div>

      <!-- Day / Night & Sound Toggles -->
      <div class="grid grid-cols-2 gap-1.5 pt-1 border-t border-white/10">
        <button @click="toggleDayNight()"
                class="py-1.5 px-2 rounded-xl text-[11px] font-semibold bg-white/10 hover:bg-white/20 text-slate-100 transition cursor-pointer flex items-center justify-center gap-1">
          <span x-text="isDark ? '☀️ Siang' : '🌙 Malam'"></span>
        </button>
        <button @click="toggleSound()"
                class="py-1.5 px-2 rounded-xl text-[11px] font-semibold transition cursor-pointer flex items-center justify-center gap-1"
                :class="soundOn ? 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30 hover:bg-emerald-500/30' : 'bg-white/10 text-slate-300 hover:bg-white/20'">
          <span x-text="soundOn ? '🔊 Efek Kerja' : '🔇 Mute'"></span>
        </button>
      </div>
        <label class="flex items-center gap-2 text-[10px] font-semibold text-slate-300">
          <span class="shrink-0">Suasana</span>
          <select x-model="weatherMode" @change="setWeatherMode(weatherMode)"
                  class="min-w-0 flex-1 rounded-lg border border-white/10 bg-slate-900/80 px-2 py-1.5 text-[10px] text-white outline-none">
            <option value="sunny">☀️ Cerah</option>
            <option value="sunset">🌅 Senja</option>
            <option value="rain">🌧️ Hujan</option>
          </select>
        </label>
        <button @click="toggleAllHands()"
                class="w-full py-1.5 px-3 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1.5 cursor-pointer bg-violet-500/20 text-violet-100 border border-violet-400/30 hover:bg-violet-500/30">
          <span x-text="meetingActive ? '✅ Akhiri Rapat Besar' : '📢 Panggil Rapat Besar'"></span>
        </button>
      <label class="flex items-center gap-2 text-[10px] font-semibold text-slate-300">
        <span class="shrink-0">Ikuti karakter</span>
        <select x-model="selectedFollowTarget" @change="followCharacter($event.target.value)"
                class="min-w-0 flex-1 rounded-lg border border-white/10 bg-slate-900/80 px-2 py-1.5 text-[10px] text-white outline-none">
          <option value="">Pilih karakter...</option>
          <template x-for="target in followTargets" :key="'follow-' + target.id">
            <option :value="target.id" x-text="target.label"></option>
          </template>
        </select>
      </label>
    </div>
  </div>

  <!-- ───────── BOTTOM-LEFT: LIVE ACTIVITY LOG ───────── -->
  <div class="fixed bottom-4 left-4 z-20 flex flex-col items-start gap-1.5 w-[332px] max-w-[calc(100vw-24px)]">
    <button @click="showLog = !showLog"
            class="hud-glass text-white text-[11px] font-bold px-3 py-1.5 rounded-full flex items-center gap-2 hover:bg-slate-800/90 transition cursor-pointer">
      <span class="w-2 h-2 rounded-full"
            :class="laravelLog.active ? 'bg-rose-400 animate-ping' : 'bg-sky-400'"></span>
      <span>Live Activity Log</span>
      <span class="text-[10px] px-1.5 rounded-full bg-white/10 text-slate-300" x-text="logs.length"></span>
      <span class="text-slate-400 text-[10px]" x-text="showLog ? '▲' : '▼'"></span>
    </button>

    <div x-show="showLog" x-transition
         class="hud-glass rounded-2xl p-3 text-white w-full flex flex-col gap-2 bottom-full mb-2">
      <div class="flex items-center justify-between text-[10px]">
        <span class="font-bold uppercase tracking-wider text-slate-400">Scan Universal (≤ 30d)</span>
        <div class="flex items-center gap-1.5">
          <span class="px-1.5 py-0.5 rounded-md font-semibold"
                :class="laravelLog.active ? 'bg-rose-500/25 text-rose-300 border border-rose-400/40' : 'bg-emerald-500/15 text-emerald-300'"
                x-text="laravelLog.active ? '🔥 Error Log Baru!' : 'Log Stabil'"></span>
          <span x-show="loading" class="w-2.5 h-2.5 rounded-full border border-amber-300 border-t-transparent animate-spin"></span>
        </div>
      </div>

      <div class="hud-scroll max-h-40 overflow-y-auto flex flex-col gap-1 pr-0.5">
        <template x-if="logs.length === 0">
          <div class="text-center text-slate-400 text-[11px] py-3">
            Belum ada file berubah dalam 30 detik.<br>
            <span class="text-[10px] text-slate-500">Semua 15 karyawan bersantai di Asrama Lantai 1.</span>
          </div>
        </template>
        <template x-for="(item, idx) in logs" :key="item.path + '-' + idx">
          <div class="flex items-center gap-1.5 text-[10px] py-1 px-2 rounded-lg border"
               :class="item.active ? 'bg-white/10 border-white/15' : 'bg-slate-900/35 border-white/5 opacity-70'">
            <span class="w-2 h-2 rounded-full shrink-0" :style="`background:${roleHex(item.role)}`"></span>
            <span class="text-[8.5px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-black/35 text-slate-200 shrink-0"
                  x-text="roleShort(item.role)"></span>
            <span class="text-slate-200 truncate flex-1" x-text="item.path" :title="item.path"></span>
            <span class="text-[9px] text-amber-300 shrink-0 font-mono" x-text="item.ts"></span>
          </div>
        </template>
      </div>

      <div class="flex items-center justify-between text-[9.5px] text-slate-400 border-t border-white/10 pt-1.5">
        <span>Auto-detect · 15 Spesialis</span>
        <span x-text="'Poll: ' + lastPoll"></span>
      </div>
    </div>
  </div>


  <script>
  const INITIAL_PROJECT_NAME = @js($initialProjectName ?? 'Laravel App');
  const HRD_STORAGE_KEY = 'pt-dillunk-ai-office-hrd-v1';
  const CEO_DEFAULT_NAME = 'Muhammad Fadhil Mumin';

  function readHrdSettings() {
    try {
      const saved = localStorage.getItem(HRD_STORAGE_KEY);
      return saved ? JSON.parse(saved) : {};
    } catch (error) {
      console.error('Tidak dapat membaca pengaturan HRD dari localStorage.', error);
      return {};
    }
  }

  const SPECIALIST_META = [
    { id: 'ui_architect',      short: 'UI Arch',   label: 'UI Layout Architect',           action: 'Menyusun Layout',  floor: 2, hex: '#f97316', sampleFile: 'welcome.blade.php' },
    { id: 'css_artist',        short: 'CSS Art',   label: 'CSS & Styling Artist',          action: 'Melukis Gaya',     floor: 2, hex: '#ec4899', sampleFile: 'app.css' },
    { id: 'frontend_dev',      short: 'FE Dev',    label: 'Frontend Interactivity Dev',    action: 'Mengatur Skrip',   floor: 2, hex: '#0ea5e9', sampleFile: 'app.js' },
    { id: 'media_curator',     short: 'Media',     label: 'Media & Asset Curator',         action: 'Mengkurasi Aset',  floor: 2, hex: '#fb7185', sampleFile: 'hero-banner.webp' },
    { id: 'backend_engineer',  short: 'Backend',   label: 'Core Controller Engineer',      action: 'Memperbaiki Mesin',floor: 1, hex: '#3b82f6', sampleFile: 'AppController.php' },
    { id: 'model_specialist',  short: 'ORM Model', label: 'Data Model & ORM Specialist',   action: 'Merakit Model',    floor: 1, hex: '#06b6d4', sampleFile: 'User.php' },
    { id: 'api_integrator',    short: 'API Sync',  label: 'API & Webhook Integrator',      action: 'Sinkronisasi API', floor: 2, hex: '#6366f1', sampleFile: 'routes/api.php' },
    { id: 'migration_builder', short: 'Migrasi',   label: 'Database Migration Builder',    action: 'Migrasi Struktur', floor: 1, hex: '#10b981', sampleFile: '2026_create_table.php' },
    { id: 'storage_keeper',    short: 'Storage',   label: 'Database Seeder & Storage',     action: 'Menyimpan Data',   floor: 1, hex: '#22c55e', sampleFile: 'database.sqlite' },
    { id: 'system_architect',  short: 'Architect', label: 'System Architect & Router',     action: 'Merancang Alur',   floor: 1, hex: '#8b5cf6', sampleFile: 'routes/web.php' },
    { id: 'security_guard',    short: 'Security',  label: 'Auth & Security Guard',         action: 'Mengamankan Akses',floor: 1, hex: '#ef4444', sampleFile: 'AuthMiddleware.php' },
    { id: 'devops_manager',    short: 'DevOps',    label: 'DevOps & Environment Manager',  action: 'Mengatur Env',     floor: 1, hex: '#f59e0b', sampleFile: 'composer.json' },
    { id: 'qa_tester',         short: 'QA Test',   label: 'QA & Automated Tester',         action: 'Menguji Sistem',   floor: 2, hex: '#eab308', sampleFile: 'FeatureTest.php' },
    { id: 'bug_hunter',        short: 'Bug Medic', label: 'Bug Hunter & Log Medic',        action: 'Memadamkan Bug',   floor: 2, hex: '#f43f5e', sampleFile: 'laravel.log' },
    { id: 'docs_writer',       short: 'Docs',      label: 'Technical Writer & Docs',       action: 'Menulis Dokumen',  floor: 2, hex: '#14b8a6', sampleFile: 'README.md' },
  ];

  const FOLLOW_TARGET_META = [
    ...SPECIALIST_META.map(spec => ({ id: spec.id, label: spec.label })),
    { id: 'ceo', label: 'CEO Fadhil • Founder & CEO' },
    { id: 'antigravity', label: 'Boss Antigravity' },
    { id: 'kilocode', label: 'Boss Kilo Code' },
    { id: 'copilot', label: 'Boss Copilot' },
    { id: 'senior_qa', label: 'Senior QA Agent' },
    { id: 'git_courier', label: 'Git Courier' },
    { id: 'office_maintenance', label: 'Teknisi Kantor' },
  ];

  function dioramaHq() {
    const savedHrd = readHrdSettings();
    const savedCeoName = typeof savedHrd?.ceoName === 'string' && savedHrd.ceoName.trim()
      ? savedHrd.ceoName.slice(0, 48)
      : CEO_DEFAULT_NAME;
    const initialStates = {};
    const employeeNames = {};
    SPECIALIST_META.forEach(s => {
      const name = savedHrd?.employeeNames?.[s.id];
      employeeNames[s.id] = typeof name === 'string' ? name.slice(0, 32) : '';
      initialStates[s.id] = {
        active: false,
        statusText: 'Istirahat / Siap perintah',
        file: null,
        expiresAt: 0,
        manual: false,
      };
    });

    const isMobile = window.innerWidth < 640;
    const hour = new Date().getHours();
    const autoNight = (hour < 6 || hour >= 18);

    return {
      specialists: SPECIALIST_META,
      followTargets: FOLLOW_TARGET_META,
      selectedFollowTarget: '',
      roleStates: initialStates,
      projectName: INITIAL_PROJECT_NAME,
      ceoName: savedCeoName,
      employeeNames,
      uniformColor: /^#[0-9a-f]{6}$/i.test(savedHrd?.uniformColor || '') ? savedHrd.uniformColor : '#111827',
      hrdSaveError: '',
      weatherMode: 'sunny',
      meetingActive: false,
      cameraView: 'overview',
      xrayMode: false,
      isDark: autoNight,
      soundOn: true,
      showControls: !isMobile,
      showCameraControls: !isMobile,
      showLog: !isMobile,
      simAllActive: false,
      loading: false,
      lastPoll: '—',
      logs: [],
      laravelLog: { active: false, size: 0 },
      bossMode: 'auto',
      lastSelectedBoss: 'antigravity',
      lastAgentActivity: false,
      lastProjectActivity: false,
      _seenRecentFiles: null,
      _seenOfficeMaintenance: null,
      _seenGitSyncModified: 0,
      pendingTestRun: null,

      init() {
        window._hqState = this;
        window._office?.setCeoName(this.ceoName);
        window._office?.setUniformColor(this.uniformColor);
        window._office?.setWeather(this.weatherMode);
        this.startPolling();
        setInterval(() => this.pruneExpired(), 1000);
        // Auto-refresh siang/malam tiap 5 menit bila pengguna belum override manual
        setInterval(() => {
          if (!this._manualThemeOverride) {
            const h = new Date().getHours();
            const shouldDark = (h < 6 || h >= 18);
            if (shouldDark !== this.isDark) {
              this.isDark = shouldDark;
              window._office?.applyDayNight(this.isDark);
            }
          }
        }, 300000);
      },

      get activeCount() {
        return Object.values(this.roleStates).filter(r => r.active).length;
      },

      get cameraBossSummary() {
        const cameraLabels = {
          overview: 'Overview',
          floor1: 'L1',
          floor2: 'L2',
          floor3: '3D',
          fasum: 'Fasum',
        };
        const bossLabels = {
          antigravity: 'Antigravity',
          kilocode: 'Kilo',
          copilot: 'Copilot',
          all: 'Semua',
          auto: 'Auto',
        };
        return `${cameraLabels[this.cameraView] || 'Overview'} · ${bossLabels[this.bossMode] || 'Auto'}`;
      },

      badgeStyle(spec) {
        const st = this.roleStates[spec.id];
        if (st && st.active) {
          return `border-color:${spec.hex}; box-shadow: 0 0 18px ${spec.hex}66, 0 8px 18px rgba(0,0,0,0.4);`;
        }
        return '';
      },

      roleHex(roleId) {
        return SPECIALIST_META.find(s => s.id === roleId)?.hex || '#94a3b8';
      },

      roleShort(roleId) {
        return SPECIALIST_META.find(s => s.id === roleId)?.short || roleId;
      },

      displayEmployeeName(spec) {
        const name = this.employeeNames[spec.id];
        return name ? (this.roleStates[spec.id]?.active ? `${name} · ${spec.short}` : name) : (this.roleStates[spec.id]?.active ? spec.label : spec.short);
      },

      saveHrdSettings() {
        try {
          localStorage.setItem(HRD_STORAGE_KEY, JSON.stringify({
            ceoName: String(this.ceoName || '').trim().slice(0, 48) || CEO_DEFAULT_NAME,
            employeeNames: this.employeeNames,
            uniformColor: this.uniformColor,
          }));
          this.hrdSaveError = '';
        } catch (error) {
          this.hrdSaveError = 'Gagal menyimpan pengaturan HRD.';
          console.error('Tidak dapat menyimpan pengaturan HRD ke localStorage.', error);
        }
      },

      updateCeoName() {
        this.ceoName = String(this.ceoName || '').trim().slice(0, 48) || CEO_DEFAULT_NAME;
        this.saveHrdSettings();
        window._office?.setCeoName(this.ceoName);
      },

      setWeatherMode(mode) {
        this.weatherMode = mode;
        window._office?.setWeather(mode);
      },

      toggleAllHands() {
        const active = window._office?.toggleAllHands();
        if (typeof active === 'boolean') this.meetingActive = active;
      },

      setCameraView(mode) {
        this.cameraView = mode;
        this.selectedFollowTarget = '';
        window._office?.focusPreset(mode);
      },

      resetCamera() {
        this.cameraView = 'overview';
        this.selectedFollowTarget = '';
        window._office?.resetCamera();
      },

      toggleXray() {
        this.xrayMode = !this.xrayMode;
        window._office?.setXrayMode(this.xrayMode);
      },

      followCharacter(id) {
        this.selectedFollowTarget = id;
        window._office?.followCharacter(id);
      },

      setBossMode(mode) {
        this.bossMode = mode;
        if (mode !== 'auto') {
          this.lastSelectedBoss = mode;
        }
        this.pushBossSync();
      },

      pushBossSync() {
        window._office?.syncBossState({
          mode: this.bossMode,
          lastSelectedBoss: this.lastSelectedBoss,
          agentFolderActive: this.lastAgentActivity,
          projectActive: this.lastProjectActivity || this.activeCount > 0,
          laravelLogActive: !!this.laravelLog?.active,
        });
      },

      toggleDayNight() {
        this._manualThemeOverride = true;
        this.isDark = !this.isDark;
        window._office?.applyDayNight(this.isDark);
      },

      toggleSound() {
        this.soundOn = !this.soundOn;
        window._office?.setSound(this.soundOn);
      },

      simulateRole(roleId) {
        const spec = SPECIALIST_META.find(s => s.id === roleId);
        if (!spec) return;
        window._office?.unlockAudio();
        const curr = this.roleStates[roleId];
        if (curr.active && curr.manual) {
          this.setRoleIdle(roleId);
          this.simAllActive = false;
        } else {
          this.setRoleWork(roleId, spec.sampleFile, 25, true);
          this.prependSimLog(roleId, spec.sampleFile);
        }
      },

      toggleSimulateAll() {
        window._office?.unlockAudio();
        if (this.simAllActive) {
          this.simAllActive = false;
          SPECIALIST_META.forEach(s => {
            if (this.roleStates[s.id].manual) {
              this.setRoleIdle(s.id);
            }
          });
          window._office?.notifyWorkDone();
          this.pushBossSync();
          return;
        }
        this.simAllActive = true;
        SPECIALIST_META.forEach(s => {
          this.setRoleWork(s.id, s.sampleFile, 25, true);
          this.prependSimLog(s.id, s.sampleFile);
        });
        this.pushBossSync();
      },

      prependSimLog(roleId, filename) {
        const entry = {
          role: roleId,
          path: `[Simulasi] ${filename}`,
          ts: 'baru saja',
          active: true,
        };
        this.logs = [entry, ...this.logs.filter(l => l.path !== entry.path)].slice(0, 18);
      },

      setRoleWork(roleId, filename, ttlSeconds = 25, isManual = false) {
        const spec = SPECIALIST_META.find(s => s.id === roleId);
        if (!spec) return;
        const wasActive = !!this.roleStates[roleId]?.active;
        const shortName = String(filename || spec.sampleFile).split(/[\\/]/).pop();
        this.roleStates[roleId] = {
          active: true,
          statusText: `${spec.action}: ${shortName}`,
          file: shortName,
          expiresAt: Date.now() + ttlSeconds * 1000,
          manual: isManual,
        };
        if (isManual) this.pushBossSync();
        window._office?.setSpecialistWork(roleId, shortName, !wasActive);
      },

      setRoleIdle(roleId) {
        const wasActive = !!this.roleStates[roleId]?.active;
        this.roleStates[roleId] = {
          active: false,
          statusText: 'Istirahat / Siap perintah',
          file: null,
          expiresAt: 0,
          manual: false,
        };
        window._office?.setSpecialistIdle(roleId, wasActive);
        this.pushBossSync();
      },

      pruneExpired() {
        const nowMs = Date.now();
        let anyManual = false;
        SPECIALIST_META.forEach(s => {
          const st = this.roleStates[s.id];
          if (st.active && st.expiresAt > 0 && nowMs >= st.expiresAt) {
            this.setRoleIdle(s.id);
          } else if (st.active && st.manual) {
            anyManual = true;
          }
        });
        if (!anyManual && this.simAllActive) {
          this.simAllActive = false;
        }
      },

      async startPolling() {
        const poll = async () => {
          this.loading = true;
          try {
            const res = await fetch('/ai-office/status', { cache: 'no-store' });
            if (res.ok) {
              const data = await res.json();
              this.lastPoll = new Date().toLocaleTimeString('id-ID');
              this.laravelLog = data.laravel_log || { active: false, size: 0 };
              if (data.audit_active) window._office?.triggerSecurityAudit();
              const gitSyncModified = Number(data.git_sync_modified || 0);
              if (data.git_sync_active && gitSyncModified > this._seenGitSyncModified) {
                window._office?.triggerGitSync(data.git_sync_message || 'Commit terbaru');
              }
              this._seenGitSyncModified = Math.max(this._seenGitSyncModified, gitSyncModified);

              if (data.project_name && data.project_name !== this.projectName) {
                this.projectName = data.project_name;
                window._office?.updateProjectBanner(this.projectName);
              }

              const nowSec = data.now || Math.floor(Date.now() / 1000);
              const latest = Array.isArray(data.latest_files) ? data.latest_files : [];
              const recent = Array.isArray(data.recent) ? data.recent : [];
              const officeFiles = Array.isArray(data.office_maintenance_files) ? data.office_maintenance_files : [];
              const nextOfficeFiles = {};
              let changedOfficeFile = null;
              officeFiles.forEach(file => {
                const path = String(file.path || '');
                const modified = Number(file.modified || 0);
                nextOfficeFiles[path] = modified;
                const previousModified = this._seenOfficeMaintenance?.[path] || 0;
                if (modified > previousModified && (!changedOfficeFile || modified > Number(changedOfficeFile.modified || 0))) {
                  changedOfficeFile = file;
                }
              });
              const officeDispatchReady = typeof window._office?.dispatchOfficeMaintenance === 'function';
              if (changedOfficeFile && officeDispatchReady) {
                window._office.dispatchOfficeMaintenance(
                  changedOfficeFile.filename || changedOfficeFile.path,
                  changedOfficeFile.area || 'general',
                  changedOfficeFile.floor || 1,
                  Number(changedOfficeFile.modified || nowSec)
                );
              }
              if (officeDispatchReady || !data.office_maintenance) {
                this._seenOfficeMaintenance = nextOfficeFiles;
              }
              const nextSeenRecentFiles = {};
              let changedTestFile = false;
              let changedAuditFile = false;
              const hasRecentFileBaseline = this._seenRecentFiles !== null;
              recent.forEach(file => {
                const path = String(file.path || '');
                const modified = Number(file.modified || 0);
                const previousModified = this._seenRecentFiles?.[path];
                nextSeenRecentFiles[path] = modified;
                if (!hasRecentFileBaseline || modified <= (previousModified || 0)) return;
                const normalizedPath = path.replace(/\\/g, '/').toLowerCase();
                if (/(^|\/)tests(\/|$)/.test(normalizedPath)) changedTestFile = true;
                if (/(^|\/)[^/]*(middleware|auth)[^/]*(\/|$)/.test(normalizedPath) || normalizedPath.split('/').pop() === 'agents.md') changedAuditFile = true;
              });
              if (this._seenRecentFiles !== null) {
                if (changedAuditFile || changedTestFile) {
                  window._office?.triggerSecurityAudit();
                }
                if (changedTestFile) {
                  this.pendingTestRun = {
                    lastChangeAt: Date.now(),
                    failed: !!data.laravel_log?.active || !!this.pendingTestRun?.failed,
                  };
                }
              }
              this._seenRecentFiles = nextSeenRecentFiles;

              if (this.pendingTestRun) {
                if (data.laravel_log?.active) this.pendingTestRun.failed = true;
                if (Date.now() - this.pendingTestRun.lastChangeAt >= 6000) {
                  if (!this.pendingTestRun.failed) window._office?.celebrateTests();
                  this.pendingTestRun = null;
                }
              }

              const simLogs = this.logs.filter(l => l.path.startsWith('[Simulasi]') && l.active);
              const mappedLogs = latest.map(f => ({
                role: f.role,
                path: f.path,
                ts: this.ago(Math.max(0, nowSec - f.modified)),
                active: (nowSec - f.modified) <= 25 && (f.role !== 'bug_hunter' || f.active),
              }));
              this.logs = [...simLogs, ...mappedLogs].slice(0, 18);

              const activeRoles = data.active_roles || {};
              SPECIALIST_META.forEach(spec => {
                const match = activeRoles[spec.id];
                const current = this.roleStates[spec.id];
                if (match && (nowSec - match.modified) <= 25) {
                  const remain = Math.max(4, 25 - (nowSec - match.modified));
                  this.setRoleWork(spec.id, match.filename || match.path, remain, false);
                } else if (!current.manual && current.active) {
                  this.setRoleIdle(spec.id);
                }
              });

              // Boss auto-detect: .agent/ folder -> Boss Antigravity; other project changes -> lastSelectedBoss
              const prevErr = this._prevErrAlert || false;
              const errNow = !!(data.laravel_log?.active);
              if (errNow && !prevErr) {
                window._office?.triggerBossError();
              }
              this._prevErrAlert = errNow;

              this.lastAgentActivity = recent.some(f => String(f.path || '').toLowerCase().startsWith('.agent/'));
              this.lastProjectActivity = recent.length > 0 || errNow;
              this.pushBossSync();
            }
          } catch (e) {}
          this.loading = false;
          setTimeout(poll, 3000);
        };
        poll();
      },

      ago(sec) {
        if (sec < 5) return 'baru saja';
        if (sec < 60) return `${Math.floor(sec)}d lalu`;
        if (sec < 3600) return `${Math.floor(sec / 60)}m lalu`;
        return `${Math.floor(sec / 3600)}j lalu`;
      },
    };
  }
  </script>

  <!-- ═══════════════════════════════════════════════════════════
       THREE.JS THREE-FLOOR HQ + 15 SPECIALISTS + OFFICE MAINTENANCE
       ═══════════════════════════════════════════════════════════ -->
  <script type="module">
  import * as THREE from 'three';
  import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

  const MEZZ_Y = 3.6;
  const FLOOR3_Y = 7.6; // Lantai 3 VIP Penthouse (slab top 7.54, floor 7.60, rugs 7.66 -> >=0.05 gap)
  const LEVEL_Z_OFFSETS = Object.freeze({ 1: 0, 2: -2.2, 3: -4.4 });
  const OFFICE_WORKSHOP_HOME = new THREE.Vector3(19.2, 0, 5.3);
  const WORKSHOP_DOOR_OUTSIDE = new THREE.Vector3(15.7, 0, 3.2);
  const WORKSHOP_DOOR_INSIDE = new THREE.Vector3(14.2, 0, 3.2);
  const GIT_COURIER_HOME = new THREE.Vector3(17.6, 0.1, 10.8);
  const GIT_COURIER_DOOR = new THREE.Vector3(14.2, 0.1, 11.4);
  let gitUplinkBeam = null;
  let gitServerLeds = [];
  let gitTerminalCtx = null;
  let gitTerminalTex = null;

  // ─────────────────────────────────────────────────────────────
  //  1. RENDERER, SCENE & ISOMETRIC ORTHOGRAPHIC CAMERA
  // ─────────────────────────────────────────────────────────────
  const canvas = document.getElementById('three-canvas');
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.06;

  const scene = new THREE.Scene();
  const BASE_FRUSTUM = 26;
  const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.5, 500);

  const CAMERA_PRESETS = {
    overview: { pos: new THREE.Vector3(37, 37.1, 43.8), target: new THREE.Vector3(2, 3.3, -3.4), zoom: 0.62 },
    floor1:   { pos: new THREE.Vector3(26, 20, 29), target: new THREE.Vector3(0, 0.9,  3.5), zoom: 1.32 },
    floor2:   { pos: new THREE.Vector3(24, 21, 16), target: new THREE.Vector3(0, 4.4, -8.3), zoom: 1.48 },
    floor3:   { pos: new THREE.Vector3(31, 29, 13), target: new THREE.Vector3(5.5, 8.5, -12.7), zoom: 0.72 },
    fasum:    { pos: new THREE.Vector3(32, 31, 57), target: new THREE.Vector3(1, 0.5, 31), zoom: 0.64 },
  };

  let camAnim = null;

  function updateFrustum() {
    const w = window.innerWidth;
    const h = window.innerHeight;
    const aspect = w / Math.max(h, 1);
    const mobileScale = w < 640 ? 1.38 : 1.0;
    const size = BASE_FRUSTUM * mobileScale;
    camera.left   = (-size * aspect) / 2;
    camera.right  = ( size * aspect) / 2;
    camera.top    =  size / 2;
    camera.bottom = -size / 2;
    camera.updateProjectionMatrix();
    renderer.setSize(w, h, false);
  }

  camera.position.copy(CAMERA_PRESETS.overview.pos);
  camera.lookAt(CAMERA_PRESETS.overview.target);
  updateFrustum();
  window.addEventListener('resize', updateFrustum);

  const controls = new OrbitControls(camera, renderer.domElement);
  controls.target.copy(CAMERA_PRESETS.overview.target);
  controls.enableDamping = true;
  controls.dampingFactor = 0.08;
  controls.minZoom = 0.52;
  controls.maxZoom = 2.6;
  controls.minPolarAngle = 0.22;
  controls.maxPolarAngle = Math.PI / 2.15;
  controls.update();
  let cameraFollow = null;
  const raycaster = new THREE.Raycaster();
  const pointer = new THREE.Vector2();
  const characterHitTargets = [];
  let pointerDown = null;

  controls.addEventListener('start', () => {
    camAnim = null;
    cameraFollow = null;
  });

  function registerCharacterForFollow(root, id) {
    root.traverse(object => {
      if (object.isMesh || object.isSprite) {
        object.userData.followRoot = root;
        object.userData.characterId = id;
        characterHitTargets.push(object);
      }
    });
  }

  function followCharacter(root, id) {
    if (!root) return;
    const target = root.position.clone().add(new THREE.Vector3(0, 0.72, 0));
    const offset = camera.position.clone().sub(controls.target).normalize().multiplyScalar(13);
    cameraFollow = { root, id, offset, zoom: 1.6 };
    camAnim = {
      startPos: camera.position.clone(),
      endPos: target.clone().add(offset),
      startTarget: controls.target.clone(),
      endTarget: target,
      startZoom: camera.zoom,
      endZoom: 1.6,
      progress: 0,
    };
  }

  canvas.addEventListener('pointerdown', event => {
    pointerDown = { x: event.clientX, y: event.clientY };
  });
  canvas.addEventListener('pointerup', event => {
    if (!pointerDown || Math.hypot(event.clientX - pointerDown.x, event.clientY - pointerDown.y) > 6) {
      pointerDown = null;
      return;
    }
    pointerDown = null;
    pointer.set(
      (event.clientX / window.innerWidth) * 2 - 1,
      -(event.clientY / window.innerHeight) * 2 + 1
    );
    raycaster.setFromCamera(pointer, camera);
    const hit = raycaster.intersectObjects(characterHitTargets, false)[0]?.object;
    if (hit?.userData.followRoot) followCharacter(hit.userData.followRoot, hit.userData.characterId);
  });

  function focusPreset(mode) {
    cameraFollow = null;
    const p = CAMERA_PRESETS[mode] || CAMERA_PRESETS.overview;
    camAnim = {
      startPos: camera.position.clone(),
      endPos: p.pos.clone(),
      startTarget: controls.target.clone(),
      endTarget: p.target.clone(),
      startZoom: camera.zoom,
      endZoom: p.zoom,
      progress: 0,
    };
  }

  function resetCamera() {
    focusPreset('overview');
  }

  // ─────────────────────────────────────────────────────────────
  //  2. WARM LIGHTING (AUTO DAY / NIGHT)
  // ─────────────────────────────────────────────────────────────
  const hemiLight = new THREE.HemisphereLight(0xfff8eb, 0xb89674, 1.18);
  scene.add(hemiLight);

  const sunLight = new THREE.DirectionalLight(0xfff1d6, 2.05);
  sunLight.position.set(20, 32, 18);
  sunLight.castShadow = true;
  sunLight.shadow.mapSize.set(2048, 2048);
  sunLight.shadow.camera.near = 2;
  sunLight.shadow.camera.far = 95;
  sunLight.shadow.camera.left = -24;
  sunLight.shadow.camera.right = 24;
  sunLight.shadow.camera.top = 24;
  sunLight.shadow.camera.bottom = -24;
  sunLight.shadow.bias = -0.0005;
  sunLight.shadow.normalBias = 0.02;
  scene.add(sunLight);

  const fillLight = new THREE.DirectionalLight(0xffdfb8, 0.45);
  fillLight.position.set(-18, 16, 20);
  scene.add(fillLight);

  const zoneLights = [];
  const outdoorNightLights = [];
  const weatherAccentLights = [];
  let currentDarkMode = false;
  let currentWeather = 'sunny';
  const rainCount = 1100;
  const rainPositions = new Float32Array(rainCount * 3);
  const rainSpeeds = new Float32Array(rainCount);
  for (let i = 0; i < rainCount; i++) {
    rainPositions[i * 3] = (Math.random() - 0.5) * 70;
    rainPositions[i * 3 + 1] = Math.random() * 26;
    rainPositions[i * 3 + 2] = Math.random() * 65 - 5;
    rainSpeeds[i] = 9 + Math.random() * 7;
  }
  const rainGeometry = new THREE.BufferGeometry();
  rainGeometry.setAttribute('position', new THREE.BufferAttribute(rainPositions, 3));
  const rainParticles = new THREE.Points(
    rainGeometry,
    new THREE.PointsMaterial({ color: 0xc9e6ff, size: 0.075, transparent: true, opacity: 0.62, depthWrite: false })
  );
  rainParticles.visible = false;
  rainParticles.frustumCulled = false;
  scene.add(rainParticles);
  [
    { floor: 1, pos: [-9.5, 3.1,  3.5], color: 0xffb36b, day: 0.55, night: 2.5, dist: 15 },
    { floor: 1, pos: [ 0.0, 3.1,  2.5], color: 0xffdfba, day: 0.45, night: 2.1, dist: 13 },
    { floor: 1, pos: [10.5, 3.1,  2.5], color: 0x7dd3fc, day: 0.45, night: 2.2, dist: 15 },
    { floor: 2, pos: [-8.0, 6.8, -8.2], color: 0x67e8f9, day: 0.55, night: 2.4, dist: 16 },
    { floor: 2, pos: [ 8.0, 6.8, -8.2], color: 0x39d353, day: 0.50, night: 2.3, dist: 16 },
    { floor: 3, pos: [ 0.0, 7.6, -9.8], color: 0xffcc80, day: 0.45, night: 2.0, dist: 14 },
  ].forEach(cfg => {
    const pl = new THREE.PointLight(cfg.color, cfg.day, cfg.dist, 1.45);
    pl.position.set(cfg.pos[0], cfg.pos[1], cfg.pos[2] + LEVEL_Z_OFFSETS[cfg.floor]);
    scene.add(pl);
    zoneLights.push({ light: pl, day: cfg.day, night: cfg.night });
  });

  const windowSkyMaterials = [];

  function applyDayNight(dark) {
    currentDarkMode = dark;
    if (currentWeather === 'rain') {
      scene.background = new THREE.Color(0x526174);
      scene.fog = new THREE.Fog(0x526174, 42, 105);
      hemiLight.color.set(0x9ba9b8);
      hemiLight.groundColor.set(0x45515f);
      hemiLight.intensity = 0.58;
      sunLight.color.set(0xa6b2c0);
      sunLight.intensity = 0.48;
      fillLight.intensity = 0.18;
      windowSkyMaterials.forEach(m => m.color.set(0x667789));
    } else if (currentWeather === 'sunset') {
      scene.background = new THREE.Color(0xe5a172);
      scene.fog = null;
      hemiLight.color.set(0xffd0a1);
      hemiLight.groundColor.set(0x9b6b55);
      hemiLight.intensity = 0.92;
      sunLight.color.set(0xff9a5c);
      sunLight.intensity = 1.15;
      fillLight.intensity = 0.3;
      windowSkyMaterials.forEach(m => m.color.set(0xf3a06f));
    } else if (dark) {
      scene.background = new THREE.Color(0x0f1526);
      scene.fog = null;
      hemiLight.color.set(0x3a4f82);
      hemiLight.groundColor.set(0x1b1623);
      hemiLight.intensity = 0.72;
      sunLight.color.set(0x7c97e6);
      sunLight.intensity = 0.52;
      fillLight.intensity = 0.22;
      windowSkyMaterials.forEach(m => m.color.set(0x0a132b));
    } else {
      scene.background = new THREE.Color(0xeadcc7);
      scene.fog = null;
      hemiLight.color.set(0xfff8eb);
      hemiLight.groundColor.set(0xb89674);
      hemiLight.intensity = 1.18;
      sunLight.color.set(0xfff1d6);
      sunLight.intensity = 2.05;
      fillLight.intensity = 0.45;
      windowSkyMaterials.forEach(m => m.color.set(0x9bd7f5));
    }
    const lightsOn = dark || currentWeather === 'rain';
    zoneLights.forEach(z => {
      z.light.intensity = currentWeather === 'sunset'
        ? z.day * 0.85
        : (lightsOn ? z.night : z.day);
    });
    outdoorNightLights.forEach(({ light, bulbMaterial, nightIntensity }) => {
      light.intensity = lightsOn ? nightIntensity : 0;
      bulbMaterial.emissiveIntensity = lightsOn ? 1.7 : 0.12;
    });
    weatherAccentLights.forEach(({ light, day, night, rain }) => {
      light.intensity = currentWeather === 'rain' ? rain : (dark ? night : day);
    });
  }

  function setWeather(mode) {
    if (!['sunny', 'sunset', 'rain'].includes(mode)) {
      throw new TypeError(`Mode cuaca tidak dikenal: ${mode}`);
    }
    currentWeather = mode;
    rainParticles.visible = mode === 'rain';
    applyDayNight(currentDarkMode);
  }
  const initHour = new Date().getHours();
  applyDayNight(initHour < 6 || initHour >= 18);

  // ─────────────────────────────────────────────────────────────
  //  3. THREE-FLOOR NAVGRIDS + STAIRCASE A* ROUTING
  // ─────────────────────────────────────────────────────────────
  function createFloorNav(minX, maxX, minZ, maxZ, yFloor, offsetZ = 0) {
    const step = 0.5;
    const cols = Math.round((maxX - minX) / step) + 1;
    const shiftedMinZ = minZ + offsetZ;
    const shiftedMaxZ = maxZ + offsetZ;
    const rows = Math.round((shiftedMaxZ - shiftedMinZ) / step) + 1;
    return {
      minX, maxX, minZ: shiftedMinZ, maxZ: shiftedMaxZ, offsetZ, step, cols, rows, yFloor,
      blocked: new Uint8Array(cols * rows),
    };
  }

  const navL1 = createFloorNav(-14.5, 14.5, -4.5, 11.5, 0);
  const navL2 = createFloorNav(-14.5, 14.5, -11.5, -5.2, MEZZ_Y, LEVEL_Z_OFFSETS[2]);
  const navL3 = createFloorNav(-20.0, 25.5, -11.5, -4.8, FLOOR3_Y, LEVEL_Z_OFFSETS[3]);

  function toGrid(nav, x, z) {
    return {
      c: Math.max(0, Math.min(nav.cols - 1, Math.round((x - nav.minX) / nav.step))),
      r: Math.max(0, Math.min(nav.rows - 1, Math.round((z - nav.minZ) / nav.step))),
    };
  }
  function toWorld(nav, c, r) {
    return new THREE.Vector3(nav.minX + c * nav.step, nav.yFloor, nav.minZ + r * nav.step);
  }
  function isBlocked(nav, c, r) {
    if (c < 0 || c >= nav.cols || r < 0 || r >= nav.rows) return true;
    return nav.blocked[r * nav.cols + c] === 1;
  }
  function blockRect(nav, minX, maxX, minZ, maxZ, pad = 0.28) {
    const g1 = toGrid(nav, minX - pad, minZ - pad + nav.offsetZ);
    const g2 = toGrid(nav, maxX + pad, maxZ + pad + nav.offsetZ);
    for (let r = g1.r; r <= g2.r; r++) {
      for (let c = g1.c; c <= g2.c; c++) {
        nav.blocked[r * nav.cols + c] = 1;
      }
    }
  }
  function findNearestWalkable(nav, pos) {
    const s = toGrid(nav, pos.x, pos.z);
    if (!isBlocked(nav, s.c, s.r)) return s;
    for (let rad = 1; rad <= 8; rad++) {
      for (let dr = -rad; dr <= rad; dr++) {
        for (let dc = -rad; dc <= rad; dc++) {
          if (!isBlocked(nav, s.c + dc, s.r + dr)) return { c: s.c + dc, r: s.r + dr };
        }
      }
    }
    return s;
  }
  function hasLos(nav, c0, r0, c1, r1) {
    const steps = Math.max(Math.abs(c1 - c0), Math.abs(r1 - r0)) * 2;
    if (steps === 0) return true;
    for (let i = 0; i <= steps; i++) {
      const t = i / steps;
      const c = Math.round(c0 + (c1 - c0) * t);
      const r = Math.round(r0 + (r1 - r0) * t);
      if (isBlocked(nav, c, r)) return false;
    }
    return true;
  }
  function findPath2D(nav, fromVec, toVec) {
    const s = findNearestWalkable(nav, fromVec);
    const e = findNearestWalkable(nav, toVec);
    if (s.c === e.c && s.r === e.r) return [new THREE.Vector3(toVec.x, nav.yFloor, toVec.z)];

    const total = nav.cols * nav.rows;
    const gScore = new Float32Array(total).fill(1e9);
    const fScore = new Float32Array(total).fill(1e9);
    const parent = new Int32Array(total).fill(-1);
    const closed = new Uint8Array(total);
    const open = [];

    const startIdx = s.r * nav.cols + s.c;
    const goalIdx = e.r * nav.cols + e.c;
    gScore[startIdx] = 0;
    fScore[startIdx] = Math.hypot(e.c - s.c, e.r - s.r);
    open.push(startIdx);

    const dirs = [
      [1, 0, 1], [-1, 0, 1], [0, 1, 1], [0, -1, 1],
      [1, 1, 1.414], [1, -1, 1.414], [-1, 1, 1.414], [-1, -1, 1.414],
    ];

    let found = false;
    while (open.length > 0) {
      let best = 0;
      for (let i = 1; i < open.length; i++) {
        if (fScore[open[i]] < fScore[open[best]]) best = i;
      }
      const curr = open.splice(best, 1)[0];
      if (curr === goalIdx) { found = true; break; }
      closed[curr] = 1;

      const cc = curr % nav.cols;
      const cr = Math.floor(curr / nav.cols);

      for (const [dc, dr, cost] of dirs) {
        const nc = cc + dc, nr = cr + dr;
        if (isBlocked(nav, nc, nr)) continue;
        if (dc !== 0 && dr !== 0 && (isBlocked(nav, cc + dc, cr) || isBlocked(nav, cc, cr + dr))) continue;
        const nIdx = nr * nav.cols + nc;
        if (closed[nIdx]) continue;
        const tentative = gScore[curr] + cost;
        if (tentative < gScore[nIdx]) {
          parent[nIdx] = curr;
          gScore[nIdx] = tentative;
          fScore[nIdx] = tentative + Math.hypot(e.c - nc, e.r - nr);
          if (!open.includes(nIdx)) open.push(nIdx);
        }
      }
    }

    if (!found) return [new THREE.Vector3(toVec.x, nav.yFloor, toVec.z)];

    const cells = [];
    let cur = goalIdx;
    while (cur !== -1 && cur !== startIdx) {
      cells.push({ c: cur % nav.cols, r: Math.floor(cur / nav.cols) });
      cur = parent[cur];
    }
    cells.push(s);
    cells.reverse();

    const smoothed = [];
    let anchor = 0;
    while (anchor < cells.length - 1) {
      let furthest = anchor + 1;
      for (let test = cells.length - 1; test > anchor + 1; test--) {
        if (hasLos(nav, cells[anchor].c, cells[anchor].r, cells[test].c, cells[test].r)) {
          furthest = test;
          break;
        }
      }
      smoothed.push(toWorld(nav, cells[furthest].c, cells[furthest].r));
      anchor = furthest;
    }
    if (smoothed.length > 0) {
      smoothed[smoothed.length - 1].set(toVec.x, nav.yFloor, toVec.z);
    } else {
      smoothed.push(new THREE.Vector3(toVec.x, nav.yFloor, toVec.z));
    }
    return smoothed;
  }

  const STAIR_BOTTOM = new THREE.Vector3(4.7, 0, -0.7);
  const STAIR_TOP = new THREE.Vector3(4.7, MEZZ_Y, -5.5 + LEVEL_Z_OFFSETS[2]);

  function buildStairClimbPoints(up) {
    const pts = [];
    const steps = 6;
    for (let i = 1; i <= steps; i++) {
      const t = i / steps;
      const z = up
        ? -1.2 + (-4.9 - (-1.2)) * t + LEVEL_Z_OFFSETS[2] * t
        : -4.9 + (-1.2 - (-4.9)) * t + LEVEL_Z_OFFSETS[2] * (1 - t);
      const y = up ? MEZZ_Y * t : MEZZ_Y * (1 - t);
      pts.push(new THREE.Vector3(4.7, y, z));
    }
    pts.push(up ? STAIR_TOP.clone() : STAIR_BOTTOM.clone());
    return pts;
  }

  function findMultiFloorPath(fromFloor, fromVec, toFloor, toVec) {
    if (fromFloor === toFloor) {
      const nav = fromFloor === 2 ? navL2 : navL1;
      return findPath2D(nav, fromVec, toVec);
    }
    if (fromFloor === 1 && toFloor === 2) {
      return [
        ...findPath2D(navL1, fromVec, STAIR_BOTTOM),
        ...buildStairClimbPoints(true),
        ...findPath2D(navL2, STAIR_TOP, toVec),
      ];
    }
    return [
      ...findPath2D(navL2, fromVec, STAIR_TOP),
      ...buildStairClimbPoints(false),
      ...findPath2D(navL1, STAIR_BOTTOM, toVec),
    ];
  }

  // Floor 3 stair constants (L2 -> L3: X=4.7, Z -6.0 -> -10.0)
  const STAIR3_BOTTOM = new THREE.Vector3(4.7, MEZZ_Y, -6.0 + LEVEL_Z_OFFSETS[2]);
  const STAIR3_TOP    = new THREE.Vector3(4.7, FLOOR3_Y, -10.0 + LEVEL_Z_OFFSETS[3]);

  function buildBossStairPoints(upTo3) {
    const pts = [];
    const steps = 10;
    for (let i = 1; i <= steps; i++) {
      const t = i / steps;
      const z = upTo3
        ? STAIR3_BOTTOM.z + (STAIR3_TOP.z - STAIR3_BOTTOM.z) * t
        : STAIR3_TOP.z + (STAIR3_BOTTOM.z - STAIR3_TOP.z) * t;
      const y = upTo3 ? MEZZ_Y + (FLOOR3_Y - MEZZ_Y) * t : FLOOR3_Y + (MEZZ_Y - FLOOR3_Y) * t;
      pts.push(new THREE.Vector3(4.7, y, z));
    }
    pts.push(upTo3 ? STAIR3_TOP.clone() : STAIR3_BOTTOM.clone());
    return pts;
  }

  function findBossPath(fromFloor, fromVec, toFloor, toVec) {
    if (fromFloor === toFloor) {
      const nav = fromFloor === 3 ? navL3 : fromFloor === 2 ? navL2 : navL1;
      return findPath2D(nav, fromVec, toVec);
    }
    if (fromFloor === 2 && toFloor === 3) return [
      ...findPath2D(navL2, fromVec, STAIR3_BOTTOM),
      ...buildBossStairPoints(true),
      ...findPath2D(navL3, STAIR3_TOP, toVec),
    ];
    if (fromFloor === 3 && toFloor === 2) return [
      ...findPath2D(navL3, fromVec, STAIR3_TOP),
      ...buildBossStairPoints(false),
      ...findPath2D(navL2, STAIR3_BOTTOM, toVec),
    ];
    if (fromFloor === 3 && toFloor === 1) return [
      ...findPath2D(navL3, fromVec, STAIR3_TOP),
      ...buildBossStairPoints(false),
      ...findPath2D(navL2, STAIR3_BOTTOM, STAIR_TOP),
      ...buildStairClimbPoints(false),
      ...findPath2D(navL1, STAIR_BOTTOM, toVec),
    ];
    if (fromFloor === 1 && toFloor === 3) return [
      ...findPath2D(navL1, fromVec, STAIR_BOTTOM),
      ...buildStairClimbPoints(true),
      ...findPath2D(navL2, STAIR_TOP, STAIR3_BOTTOM),
      ...buildBossStairPoints(true),
      ...findPath2D(navL3, STAIR3_TOP, toVec),
    ];
    return findMultiFloorPath(fromFloor, fromVec, toFloor, toVec);
  }

  // ─────────────────────────────────────────────────────────────
  //  4. HELPERS & TEXTURE GENERATORS
  // ─────────────────────────────────────────────────────────────
  function makeCanvasTexture(w, h, drawFn) {
    const c = document.createElement('canvas');
    c.width = w;
    c.height = h;
    const ctx = c.getContext('2d');
    drawFn(ctx, w, h);
    const tex = new THREE.CanvasTexture(c);
    tex.colorSpace = THREE.SRGBColorSpace;
    return { canvas: c, ctx, texture: tex };
  }

  function addBox(parent, w, h, d, color, x, y, z, opts = {}) {
    const mat = opts.mat || new THREE.MeshStandardMaterial({
      color,
      roughness: opts.roughness ?? 0.65,
      metalness: opts.metalness ?? 0.08,
      emissive: opts.emissive ?? 0x000000,
      emissiveIntensity: opts.emissiveIntensity ?? 0,
      transparent: opts.transparent ?? false,
      opacity: opts.opacity ?? 1,
    });
    const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
    if (opts.xray) {
      registerXrayMaterial(mat);
    }
    mesh.position.set(x, y, z);
    if (opts.rx) mesh.rotation.x = opts.rx;
    if (opts.ry) mesh.rotation.y = opts.ry;
    if (opts.rz) mesh.rotation.z = opts.rz;
    mesh.castShadow = opts.castShadow ?? true;
    mesh.receiveShadow = opts.receiveShadow ?? true;
    parent.add(mesh);
    return mesh;
  }

  // ─────────────────────────────────────────────────────────────
  //  5. BUILDING ARCHITECTURE (3-FLOOR VIP PENTHOUSE + STAIRCASES + SIGN)
  // ─────────────────────────────────────────────────────────────
  const levelGroups = [new THREE.Group(), new THREE.Group(), new THREE.Group()];
  levelGroups[1].position.z = LEVEL_Z_OFFSETS[2];
  levelGroups[2].position.z = LEVEL_Z_OFFSETS[3];
  scene.add(...levelGroups);
  let buildingLevel = 1;
  const hqGroup = {
    add(object) {
      levelGroups[buildingLevel - 1].add(object);
      return object;
    },
  };
  const setBuildingLevel = level => { buildingLevel = level; };
  const xrayMaterialStates = new Map();
  let xrayMode = false;
  let ceoPlaqueCtx = null;
  let ceoPlaqueTexture = null;
  let helicopterRotor = null;
  let cargoDrone = null;
  let ceoSuiteLight = null;

  function registerXrayMaterial(material) {
    if (!xrayMaterialStates.has(material)) {
      xrayMaterialStates.set(material, {
        opacity: material.opacity,
        transparent: material.transparent,
        depthWrite: material.depthWrite,
      });
    }
    return material;
  }

  function setXrayMode(enabled) {
    xrayMode = enabled;
    xrayMaterialStates.forEach((original, material) => {
      material.transparent = enabled || original.transparent;
      material.opacity = enabled ? 0.15 : original.opacity;
      material.depthWrite = enabled ? false : original.depthWrite;
      material.needsUpdate = true;
    });
  }

  let projectBannerCtx = null;
  let projectBannerTex = null;
  let commandWallCtx = null;
  let commandWallTex = null;
  let agSwivelChair = null;
  let kcSwivelChair = null;
  let copilotSwivelChair = null;
  let qaRadarCtx = null;
  let qaRadarTex = null;
  let qaHoloRig = null;
  let qaCopilotProjection = null;

  function drawCommandWall(ctx, w, h, activeDivisions, state) {
    const agActive = !!state?.agActive;
    const kcActive = !!state?.kcActive;
    const copilotActive = !!state?.copilotActive;
    const anyActive = agActive || kcActive || copilotActive;
    const errActive = !!state?.errActive;
    const t = state?.t || 0;

    ctx.fillStyle = anyActive ? (errActive ? '#220810' : '#090617') : '#06060d';
    ctx.fillRect(0, 0, w, h);

    ctx.strokeStyle = errActive ? '#f43f5e' : (copilotActive ? '#58a6ff' : (agActive ? '#a855f7' : (kcActive ? '#f97316' : '#312e81')));
    ctx.lineWidth = 6;
    ctx.strokeRect(5, 5, w - 10, h - 10);

    // Header Bar
    ctx.fillStyle = anyActive ? '#f8fafc' : '#64748b';
    ctx.font = 'bold 22px "Segoe UI", sans-serif';
    ctx.textAlign = 'left';
    ctx.textBaseline = 'middle';
    ctx.fillText(
      errActive
        ? '🚨 COMMAND WALL CCTV  //  LARAVEL.LOG ERROR TERDETEKSI!'
        : (anyActive ? '📡 COMMAND WALL CCTV  //  MONITORING TIM AKTIF' : '☕ COMMAND WALL CCTV  //  STANDBY (BOSS SANTAI VIP)'),
      24, 28
    );

    // Boss Status Pills on screen top-right
    ctx.font = 'bold 16px "Segoe UI", sans-serif';
    ctx.textAlign = 'center';
    ctx.fillStyle = agActive ? '#7c3aed' : '#1e1b4b';
    ctx.fillRect(w - 460, 12, 138, 28);
    ctx.fillStyle = agActive ? '#ffffff' : '#64748b';
    ctx.fillText(agActive ? '● ANTIGRAVITY' : '○ ANTIGRAVITY', w - 391, 26);

    ctx.fillStyle = kcActive ? '#ea580c' : '#27170e';
    ctx.fillRect(w - 310, 12, 138, 28);
    ctx.fillStyle = kcActive ? '#ffffff' : '#64748b';
    ctx.fillText(kcActive ? '● KILO CODE' : '○ KILO CODE', w - 241, 26);

    ctx.fillStyle = copilotActive ? '#0969da' : '#172b45';
    ctx.fillRect(w - 160, 12, 138, 28);
    ctx.fillStyle = copilotActive ? '#ffffff' : '#64748b';
    ctx.fillText(copilotActive ? '● COPILOT' : '○ COPILOT', w - 91, 26);

    if (!anyActive) {
      ctx.fillStyle = '#475569';
      ctx.font = '600 20px monospace';
      ctx.textAlign = 'center';
      ctx.fillText('Lantai 1 & 2 Terpantau Aman  •  Aktifkan Boss atau Jalankan Simulasi', w / 2, h * 0.56);
      return;
    }

    // Left Half: Live Waveform + Division Activity Bars
    ctx.textAlign = 'left';
    ctx.fillStyle = '#94a3b8';
    ctx.font = 'bold 14px monospace';
    ctx.fillText(`GRAFIK AKTIVITAS TIM (${activeDivisions.length}/15 DIVISI KERJA)`, 24, 62);

    ctx.strokeStyle = 'rgba(148, 163, 184, 0.16)';
    ctx.lineWidth = 1;
    for (let gy = 80; gy <= 216; gy += 34) {
      ctx.beginPath(); ctx.moveTo(24, gy); ctx.lineTo(500, gy); ctx.stroke();
    }

    // Oscilloscope activity waveform
    ctx.strokeStyle = errActive ? '#f43f5e' : (agActive ? '#22d3ee' : '#fbbf24');
    ctx.lineWidth = 3;
    ctx.beginPath();
    const amp = activeDivisions.length > 0 ? 28 : 5;
    for (let x = 24; x <= 500; x += 6) {
      const y = 148 + Math.sin(x * 0.045 + t * 5.2) * Math.cos(x * 0.018 - t * 2.1) * amp;
      if (x === 24) ctx.moveTo(x, y); else ctx.lineTo(x, y);
    }
    ctx.stroke();

    // Mini bars for working divisions
    const barCount = Math.max(1, Math.min(10, activeDivisions.length));
    for (let i = 0; i < barCount; i++) {
      const div = activeDivisions[i];
      const bx = 28 + i * 47;
      const bh = div ? (26 + Math.abs(Math.sin(t * 4.5 + i * 0.9)) * 74) : 14;
      ctx.fillStyle = div ? div.hex : '#1e293b';
      ctx.fillRect(bx, 224 - bh, 34, bh);
      if (div) {
        ctx.fillStyle = '#e2e8f0';
        ctx.font = 'bold 11px sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText(div.short, bx + 17, 238);
      }
    }

    // Right Half: Live Active Divisions Checklist
    ctx.textAlign = 'left';
    ctx.fillStyle = '#94a3b8';
    ctx.font = 'bold 14px monospace';
    ctx.fillText('DIVISI YANG SEDANG BEKERJA DI BAWAH:', 528, 62);

    if (activeDivisions.length === 0) {
      ctx.fillStyle = '#cbd5e1';
      ctx.font = '600 17px "Segoe UI", sans-serif';
      ctx.fillText('Semua karyawan L1 & L2 sedang istirahat.', 528, 130);
    } else {
      activeDivisions.slice(0, 8).forEach((div, idx) => {
        const col = idx % 2;
        const row = Math.floor(idx / 2);
        const px = 528 + col * 238;
        const py = 82 + row * 40;
        ctx.fillStyle = 'rgba(30, 41, 59, 0.85)';
        ctx.fillRect(px, py, 226, 32);
        ctx.fillStyle = div.hex;
        ctx.fillRect(px, py, 6, 32);
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 13px "Segoe UI", sans-serif';
        ctx.fillText(`L${div.floor} • ${div.short}`, px + 14, py + 16);
        ctx.fillStyle = '#cbd5e1';
        ctx.font = '12px monospace';
        ctx.fillText(String(div.file || '').slice(0, 12), px + 114, py + 16);
      });
    }
  }

  function drawProjectBanner(ctx, w, h, name) {
    ctx.fillStyle = '#0f172a';
    ctx.fillRect(0, 0, w, h);
    ctx.strokeStyle = '#38bdf8';
    ctx.lineWidth = 6;
    ctx.strokeRect(8, 8, w - 16, h - 16);
    ctx.fillStyle = '#94a3b8';
    ctx.font = '700 22px "Segoe UI", sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText('ACTIVE PROJECT', w / 2, h * 0.28);

    ctx.fillStyle = '#fde047';
    ctx.font = '900 48px "Segoe UI", sans-serif';
    const label = String(name || 'Laravel App').toUpperCase().slice(0, 32);
    ctx.fillText(label, w / 2, h * 0.68);
  }

  function updateProjectBanner(name) {
    if (!projectBannerCtx || !projectBannerTex) return;
    drawProjectBanner(projectBannerCtx, 1280, 160, name);
    projectBannerTex.needsUpdate = true;
  }

  function drawQaRadar(ctx, w, h, active, t) {
    ctx.fillStyle = '#031b14';
    ctx.fillRect(0, 0, w, h);
    ctx.strokeStyle = active ? 'rgba(57, 211, 83, 0.65)' : 'rgba(57, 211, 83, 0.3)';
    ctx.lineWidth = 2;
    [0.2, 0.4, 0.6, 0.8].forEach(scale => {
      ctx.beginPath();
      ctx.arc(w / 2, h / 2, Math.min(w, h) * scale * 0.48, 0, Math.PI * 2);
      ctx.stroke();
    });
    ctx.beginPath();
    ctx.moveTo(w / 2, 8);
    ctx.lineTo(w / 2, h - 8);
    ctx.moveTo(8, h / 2);
    ctx.lineTo(w - 8, h / 2);
    ctx.stroke();
    ctx.fillStyle = active ? '#39d353' : '#238636';
    ctx.font = 'bold 18px monospace';
    ctx.textAlign = 'left';
    ctx.fillText(active ? 'AUDITING LOGIC & SECURITY' : 'QA SECURITY RADAR', 14, 24);
    if (active) {
      const angle = (t * 2.8) % (Math.PI * 2);
      ctx.fillStyle = 'rgba(57, 211, 83, 0.18)';
      ctx.beginPath();
      ctx.moveTo(w / 2, h / 2);
      ctx.arc(w / 2, h / 2, Math.min(w, h) * 0.43, angle - 0.35, angle + 0.04);
      ctx.closePath();
      ctx.fill();
      ctx.strokeStyle = '#7ee787';
      ctx.beginPath();
      ctx.moveTo(w / 2, h / 2);
      ctx.lineTo(w / 2 + Math.cos(angle) * h * 0.42, h / 2 + Math.sin(angle) * h * 0.42);
      ctx.stroke();
      ctx.fillStyle = '#f0f6fc';
      ctx.font = 'bold 13px monospace';
      ctx.fillText('SCANNING EMPLOYEE LOGIC...', 14, h - 14);
    } else {
      ctx.fillStyle = '#7ee787';
      ctx.beginPath();
      ctx.arc(w * 0.68, h * 0.42, 4, 0, Math.PI * 2);
      ctx.fill();
    }
  }

  function buildBuildingArchitecture() {
    setBuildingLevel(1);
    // Floating stone plinth with enough rear depth for the stepped upper floors.
    addBox(hqGroup, 33.2, 0.72, 30.8, 0x171c2b, 0, -0.36, -2.2, { roughness: 0.3, metalness: 0.14 });
    addBox(hqGroup, 33.6, 0.24, 31.2, 0x3b4050, 0, -0.84, -2.2, { roughness: 0.38, metalness: 0.18 });

    // Parquet Hardwood Floor Texture
    const parquetTex = makeCanvasTexture(512, 512, (ctx, w, h) => {
      ctx.fillStyle = '#d4aa7d';
      ctx.fillRect(0, 0, w, h);
      for (let y = 0; y < h; y += 64) {
        for (let x = 0; x < w; x += 64) {
          ctx.fillStyle = ((x + y) / 64) % 2 === 0 ? '#b88455' : '#c89968';
          ctx.fillRect(x, y, 62, 30);
          ctx.fillStyle = ((x + y) / 64) % 2 === 0 ? '#c28f5f' : '#d0a276';
          ctx.fillRect(x, y + 32, 30, 30);
          ctx.strokeStyle = 'rgba(63, 42, 30, 0.42)';
          ctx.lineWidth = 2;
          ctx.strokeRect(x + 1, y + 1, 60, 28);
          ctx.strokeRect(x + 1, y + 33, 28, 28);
          ctx.strokeStyle = 'rgba(255, 239, 213, 0.16)';
          ctx.lineWidth = 1;
          ctx.beginPath();
          ctx.moveTo(x + 8, y + 8); ctx.lineTo(x + 50, y + 8);
          ctx.moveTo(x + 8, y + 40); ctx.lineTo(x + 8, y + 56);
          ctx.stroke();
        }
      }
    }).texture;
    parquetTex.wrapS = parquetTex.wrapT = THREE.RepeatWrapping;
    parquetTex.repeat.set(8, 6);

    const floorL1 = new THREE.Mesh(
      new THREE.PlaneGeometry(30, 24),
      new THREE.MeshStandardMaterial({ map: parquetTex, roughness: 0.3, metalness: 0.1 })
    );
    floorL1.rotation.x = -Math.PI / 2;
    floorL1.position.y = 0.05;
    floorL1.receiveShadow = true;
    hqGroup.add(floorL1);

    // L1 Zone Floor Overlays (Z: -4.8..+12)
    const addFloorMat = (x, z, y, w, d, color, patternFn, floorStyle = {}) => {
      const { texture } = makeCanvasTexture(256, 256, (ctx, cw, ch) => {
        ctx.fillStyle = color;
        ctx.fillRect(0, 0, cw, ch);
        if (patternFn) patternFn(ctx, cw, ch);
      });
      const m = new THREE.Mesh(
        new THREE.PlaneGeometry(w, d),
        new THREE.MeshPhysicalMaterial({
          map: texture,
          roughness: floorStyle.roughness ?? 0.3,
          metalness: floorStyle.metalness ?? 0.1,
          transparent: floorStyle.transparent ?? false,
          opacity: floorStyle.opacity ?? 1,
          depthWrite: floorStyle.depthWrite ?? true,
        })
      );
      if (floorStyle.xray) {
        registerXrayMaterial(m.material);
      }
      m.rotation.x = -Math.PI / 2;
      m.position.set(x, y + 0.10, z);
      m.receiveShadow = true;
      hqGroup.add(m);
    };

    // L1 Center Control & Security Slate
    addFloorMat(0.0, 3.8, 0.05, 8.2, 15.6, '#333b4d', (ctx, w, h) => {
      ctx.strokeStyle = 'rgba(148, 163, 184, 0.16)';
      ctx.lineWidth = 2;
      for (let i = 0; i <= w; i += 32) {
        ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i, h); ctx.stroke();
      }
    });
    // L1 Right Server & Vault Tech Floor
    addFloorMat(10.3, 3.6, 0.05, 8.6, 16.0, '#1f2937', (ctx, w, h) => {
      ctx.strokeStyle = 'rgba(56, 189, 248, 0.22)';
      ctx.lineWidth = 2;
      for (let i = 0; i <= w; i += 32) {
        ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i, h); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(0, i); ctx.lineTo(w, i); ctx.stroke();
      }
    });

    // Keep the ground-floor cutaway low so the mezzanine cannot hide staff below.
    addBox(hqGroup, 30.5, 3.2, 0.48, 0x1f2937, 0, 1.6, -12.0, { roughness: 0.42, metalness: 0.18 });
    addBox(hqGroup, 0.48, 3.2, 24.5, 0x273142, -15.0, 1.6, 0, { roughness: 0.42, metalness: 0.18 });
    addBox(hqGroup, 30.7, 0.08, 0.56, 0x111827, 0, 3.16, -12.0, { metalness: 0.7 });
    addBox(hqGroup, 0.56, 0.08, 24.7, 0x111827, -15.0, 3.16, 0, { metalness: 0.7 });

    // Glass Windows on North & West Walls
    const addWindow = (x, y, z, w, h, rotY = 0) => {
      const wg = new THREE.Group();
      wg.position.set(x, y, z);
      wg.rotation.y = rotY;
      const skyMat = new THREE.MeshBasicMaterial({ color: 0x9bd7f5 });
      windowSkyMaterials.push(skyMat);
      const sky = new THREE.Mesh(new THREE.PlaneGeometry(w - 0.14, h - 0.14), skyMat);
      sky.position.z = 0.03;
      wg.add(sky);
      const pane = new THREE.Mesh(
        new THREE.PlaneGeometry(w - 0.14, h - 0.14),
        new THREE.MeshPhysicalMaterial({ color: 0xffffff, transparent: true, opacity: 0.2, roughness: 0.06 })
      );
      pane.position.z = 0.06;
      wg.add(pane);
      addBox(wg, w, 0.1, 0.12, 0x111827, 0, h / 2, 0.05, { metalness: 0.72 });
      addBox(wg, w, 0.1, 0.12, 0x111827, 0, -h / 2, 0.05, { metalness: 0.72 });
      addBox(wg, 0.1, h, 0.12, 0x111827, -w / 2, 0, 0.05, { metalness: 0.72 });
      addBox(wg, 0.1, h, 0.12, 0x111827, w / 2, 0, 0.05, { metalness: 0.72 });
      const previousLevel = buildingLevel;
      setBuildingLevel(y > MEZZ_Y ? 2 : 1);
      hqGroup.add(wg);
      setBuildingLevel(previousLevel);
    };
    addWindow(-10.5, 5.65, -11.73, 4.2, 1.7, 0);
    addWindow( 10.5, 5.65, -11.73, 4.2, 1.7, 0);
    addWindow(-14.73, 2.1,  3.0, 4.5, 1.9, Math.PI / 2);
    addWindow(-14.73, 5.55, -8.3, 3.6, 1.7, Math.PI / 2);

    setBuildingLevel(2);
    // Open frosted-glass landing across the L1-to-L2 stairs.
    const mezzGlassMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0xc8f4ff, transparent: true, opacity: 0.45, roughness: 0.3, metalness: 0.1, depthWrite: false,
    }));
    const addMezzSlabPiece = (x, z, width, depth) => {
      const slab = new THREE.Mesh(new THREE.BoxGeometry(width, 0.3, depth), mezzGlassMat);
      slab.position.set(x, MEZZ_Y - 0.15, z);
      hqGroup.add(slab);
    };
    addMezzSlabPiece(0, -8.9, 29.6, 5.8);
    addMezzSlabPiece(-5.55, -5.4, 18.5, 1.2);
    addMezzSlabPiece(10.25, -5.4, 9.1, 1.2);
    const mezzParquet = parquetTex.clone();
    mezzParquet.needsUpdate = true;
    mezzParquet.repeat.set(7, 2);
    const mezzFloorMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      map: mezzParquet, color: 0xd8f7ff, transparent: true, opacity: 0.45,
      roughness: 0.3, metalness: 0.1, depthWrite: false,
    }));
    const addMezzFloorPiece = (x, z, width, depth) => {
      const floor = new THREE.Mesh(new THREE.PlaneGeometry(width, depth), mezzFloorMat);
      floor.rotation.x = -Math.PI / 2;
      floor.position.set(x, MEZZ_Y + 0.05, z);
      floor.receiveShadow = true;
      hqGroup.add(floor);
    };
    addMezzFloorPiece(0, -8.9, 29.4, 5.8);
    addMezzFloorPiece(-5.55, -5.4, 18.4, 1.2);
    addMezzFloorPiece(10.25, -5.4, 9.0, 1.2);

    // L2 Studio Left & QA Lab Right Floor Decals
    const mezzDecal = { transparent: true, opacity: 0.45, depthWrite: false, xray: true };
    addFloorMat(-7.4, -8.9, MEZZ_Y + 0.05, 14.0, 5.6, '#d7e8ef', (ctx, w, h) => {
      ctx.strokeStyle = 'rgba(249, 115, 22, 0.25)';
      ctx.lineWidth = 4;
      ctx.strokeRect(12, 12, w - 24, h - 24);
    }, mezzDecal);
    addFloorMat(7.4, -8.9, MEZZ_Y + 0.05, 14.0, 5.6, '#293746', (ctx, w, h) => {
      ctx.strokeStyle = 'rgba(250, 204, 21, 0.22)';
      ctx.lineWidth = 3;
      ctx.strokeRect(12, 12, w - 24, h - 24);
    }, mezzDecal);
    addFloorMat(-5.55, -5.4, MEZZ_Y + 0.05, 18.5, 1.15, '#d7e8ef', null, mezzDecal);
    addFloorMat(10.25, -5.4, MEZZ_Y + 0.05, 9.1, 1.15, '#293746', null, mezzDecal);

    // Mezzanine Support Pillars (shifted with the stepped glass plate)
    [-14.1, -4.6, 2.2, 14.1].forEach(px => {
      addBox(hqGroup, 0.36, MEZZ_Y - 0.15, 0.36, 0x334155, px, (MEZZ_Y - 0.15) / 2, -5.05, { metalness: 0.5 });
      if (px > -14 && px < 14) {
        blockRect(navL1, px - 0.25, px + 0.25, -5.3, -4.7);
      }
    });

    // Under-Mezzanine Recessed Architectural Conduits (warm glow + pipes)
    const underPipeMat = new THREE.MeshStandardMaterial({ color: 0x06b6d4, emissive: 0x0891b2, emissiveIntensity: 0.45, metalness: 0.6 });
    const underPipe = new THREE.Mesh(new THREE.CylinderGeometry(0.11, 0.11, 26, 10), underPipeMat);
    underPipe.rotation.z = Math.PI / 2;
    underPipe.position.set(0, 2.5, -11.4);
    hqGroup.add(underPipe);

    // Mezzanine Glass Balustrade Railing (gap at X: 3.7..5.7 for staircase!)
    const glassMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0xbae6fd, transparent: true, opacity: 0.32, roughness: 0.1, depthWrite: false,
    }));
    const addGlassRail = (x1, x2) => {
      const len = x2 - x1;
      const cx = (x1 + x2) / 2;
      const pane = new THREE.Mesh(new THREE.BoxGeometry(len, 0.82, 0.06), glassMat);
      pane.position.set(cx, MEZZ_Y + 0.41, -4.88);
      hqGroup.add(pane);
      addBox(hqGroup, len, 0.06, 0.1, 0x64748b, cx, MEZZ_Y + 0.85, -4.88, { metalness: 0.6 });
    };
    addGlassRail(-14.6, 3.6);
    addGlassRail(5.8, 14.6);

    // Cyan edge lighting stays 0.06 above the glass walking surface.
    addBox(hqGroup, 29.0, 0.08, 0.08, 0x22d3ee, 0, MEZZ_Y + 0.15, -4.84, { emissive: 0x06b6d4, emissiveIntensity: 1.5, metalness: 0.5 });
    addBox(hqGroup, 0.08, 0.08, 6.6, 0x22d3ee, -14.65, MEZZ_Y + 0.15, -8.3, { emissive: 0x06b6d4, emissiveIntensity: 1.5, metalness: 0.5 });
    addBox(hqGroup, 0.08, 0.08, 6.6, 0x22d3ee, 14.65, MEZZ_Y + 0.15, -8.3, { emissive: 0x06b6d4, emissiveIntensity: 1.5, metalness: 0.5 });

    const mezzWallMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0xc8f4ff, transparent: true, opacity: 0.22, roughness: 0.08, metalness: 0.12, depthWrite: false,
    }));
    const mezzBackGlass = new THREE.Mesh(new THREE.BoxGeometry(29.4, 2.5, 0.07), mezzWallMat);
    mezzBackGlass.position.set(0, MEZZ_Y + 1.35, -11.76);
    hqGroup.add(mezzBackGlass);
    [-14.65, -7.5, 0, 7.5, 14.65].forEach(x => {
      addBox(hqGroup, 0.09, 2.58, 0.1, 0x111827, x, MEZZ_Y + 1.34, -11.76, { metalness: 0.75 });
    });

    // ── CONNECTING STAIRCASE (X = 4.7, stepped from L1 to the shifted L2) ──
    setBuildingLevel(1);
    const stairDeckStartZ = -1.2;
    const stairDeckLength = Math.abs(STAIR_TOP.z - stairDeckStartZ);
    const stepCount = 12;
    for (let i = 0; i < stepCount; i++) {
      const t = (i + 0.5) / stepCount;
      const sy = MEZZ_Y * t;
      const sz = stairDeckStartZ + (STAIR_TOP.z - stairDeckStartZ) * t;
      addBox(hqGroup, 1.85, 0.18, 0.34, 0x8d5b34, 4.7, sy - 0.09, sz, { roughness: 0.65 });
    }
    // Staircase side stringers & handrails
    [3.74, 5.66].forEach(sx => {
      const rail = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.08, stairDeckLength + 0.4), new THREE.MeshStandardMaterial({ color: 0x111827, metalness: 0.78, roughness: 0.24 }));
      rail.position.set(sx, MEZZ_Y / 2 + 0.65, (stairDeckStartZ + STAIR_TOP.z) / 2);
      rail.rotation.x = Math.atan2(MEZZ_Y, stairDeckLength);
      hqGroup.add(rail);
    });
    blockRect(navL1, 3.55, 5.85, STAIR_TOP.z, -1.2, 0.2);
    setBuildingLevel(2);

    setBuildingLevel(3);
    // ── BACK WALL HERO SIGNAGE ("PT DILLUNK AI" crowning Floor 3 + L2 PROJECT BANNER) ──
    const signGroup = new THREE.Group();
    signGroup.position.set(0, FLOOR3_Y + 3.65, -11.78);
    addBox(signGroup, 11.4, 1.35, 0.16, 0x1e1b4b, 0, 0, 0);
    const { texture: signTex } = makeCanvasTexture(1536, 200, (ctx, w, h) => {
      ctx.fillStyle = '#0b1020';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#fbbf24';
      ctx.lineWidth = 6;
      ctx.strokeRect(8, 8, w - 16, h - 16);
      ctx.shadowColor = '#a855f7';
      ctx.shadowBlur = 24;
      ctx.fillStyle = '#fde68a';
      ctx.font = '900 88px "Segoe UI", sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('PT DILLUNK AI', w / 2, h * 0.44);
      ctx.shadowBlur = 0;
      ctx.fillStyle = '#67e8f9';
      ctx.font = '700 24px "Segoe UI", sans-serif';
      ctx.fillText('3-FLOOR VIP PENTHOUSE HQ  •  3 AI BOSSES + QA WAR ROOM + 15 SPECIALISTS', w / 2, h * 0.82);
    });
    const signFace = new THREE.Mesh(new THREE.PlaneGeometry(11.0, 1.1), new THREE.MeshBasicMaterial({ map: signTex }));
    signFace.position.z = 0.1;
    signGroup.add(signFace);
    hqGroup.add(signGroup);

    // Project Name Banner cleanly mounted on L2 Back Wall (well below L3 slab)
    const projGroup = new THREE.Group();
    projGroup.position.set(0, 6.22, -11.7);
    addBox(projGroup, 8.6, 0.92, 0.12, 0x1e293b, 0, 0, 0);
    const { ctx: pCtx, texture: pTex } = makeCanvasTexture(1280, 160, (ctx, w, h) => drawProjectBanner(ctx, w, h, INITIAL_PROJECT_NAME));
    projectBannerCtx = pCtx;
    projectBannerTex = pTex;
    const projFace = new THREE.Mesh(new THREE.PlaneGeometry(8.3, 0.78), new THREE.MeshBasicMaterial({ map: pTex }));
    projFace.position.z = 0.08;
    projGroup.add(projFace);
    hqGroup.add(projGroup);

    const addDivisionSign = (label, accent, x, y, z) => {
      const sign = new THREE.Group();
      sign.position.set(x, y, z);
      addBox(sign, 5.2, 0.62, 0.12, 0x0f172a, 0, 0, 0, {
        emissive: accent,
        emissiveIntensity: 0.3,
        metalness: 0.35,
      });
      const { texture } = makeCanvasTexture(960, 120, (ctx, w, h) => {
        ctx.fillStyle = '#07111f';
        ctx.fillRect(0, 0, w, h);
        ctx.strokeStyle = `#${accent.toString(16).padStart(6, '0')}`;
        ctx.lineWidth = 6;
        ctx.strokeRect(5, 5, w - 10, h - 10);
        ctx.shadowColor = ctx.strokeStyle;
        ctx.shadowBlur = 18;
        ctx.fillStyle = '#f8fafc';
        ctx.font = '900 48px "Segoe UI", sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(label, w / 2, h / 2);
      });
      const face = new THREE.Mesh(
        new THREE.PlaneGeometry(5.0, 0.48),
        new THREE.MeshBasicMaterial({ map: texture, toneMapped: false })
      );
      face.position.z = 0.07;
      sign.add(face);
      hqGroup.add(sign);
    };
    addDivisionSign('ENGINEERING  •  SECURITY', 0x22d3ee, -8.7, 2.45, -11.65);
    addDivisionSign('DESIGN  •  QUALITY  •  QA', 0x39d353, 9.0, 5.8, -11.62);
    addDivisionSign('EXECUTIVE  •  AI COMMAND', 0xfbbf24, 9.0, FLOOR3_Y + 2.15, -11.77);

    // Exterior wall blocks on navgrids L1 & L2
    blockRect(navL1, -15.0, -14.1, -5.0, 12.0, 0.15);
    blockRect(navL2, -15.0, -14.1, -12.0, -5.0, 0.15);
    blockRect(navL2, -15.0,  15.0, -12.0, -11.1, 0.15);

    // ═══════════════════════════════════════════════════════════
    //  LANTAI 3: VIP EXECUTIVE PENTHOUSE (Y = FLOOR3_Y = 7.6)
    //  Anti-Z-Fighting Layers:
    //    - Slab top        : FLOOR3_Y - 0.06 = 7.54
    //    - Marble Floor    : FLOOR3_Y        = 7.60 (+0.06 gap)
    //    - VIP Area Rugs   : FLOOR3_Y + 0.06 = 7.66 (+0.06 gap)
    // ═══════════════════════════════════════════════════════════
    const f3SlabY = FLOOR3_Y - 0.21; // thickness 0.30 -> spans 7.24..7.54
    const f3GlassSlabMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0xe7d9ff, transparent: true, opacity: 0.45, roughness: 0.3, metalness: 0.1, depthWrite: false,
    }));
    // Split L3 slab around stairwell cutout (X: 3.7..5.7, Z: -10.0..-6.0)
    addBox(hqGroup, 18.5, 0.30, 7.0, 0xffffff, -5.55, f3SlabY, -8.3, { mat: f3GlassSlabMat, xray: true });
    addBox(hqGroup,  9.1, 0.30, 7.0, 0xffffff, 10.25, f3SlabY, -8.3, { mat: f3GlassSlabMat, xray: true });
    addBox(hqGroup,  2.0, 0.30, 1.8, 0xffffff,  4.70, f3SlabY, -10.9, { mat: f3GlassSlabMat, xray: true });
    addBox(hqGroup,  2.0, 0.30, 1.2, 0xffffff,  4.70, f3SlabY, -5.4,  { mat: f3GlassSlabMat, xray: true });
    addBox(hqGroup, 5.4, 0.30, 7.0, 0xffffff, -17.5, f3SlabY, -8.3, { mat: f3GlassSlabMat, xray: true });

    // Trim fascia Strip on L3 Edge (Gold + Violet executive accent)
    addBox(hqGroup, 34.8, 0.10, 0.10, 0xfbbf24, -2.6, FLOOR3_Y - 0.22, -4.78, { metalness: 0.75, roughness: 0.25 });

    // Support Columns connecting L2 (3.6) -> L3 Slab bottom (7.24)
    [-19.0, -16.0, -14.1, -4.6, 0.4, 14.1].forEach(px => {
      addBox(hqGroup, 0.32, 3.64, 0.32, 0x334155, px, MEZZ_Y + 1.82, -5.05, { metalness: 0.55 });
    });

    // L3 Marble Floor Texture (non-overlapping 4 pieces strictly at Y = FLOOR3_Y = 7.60)
    const marbleTex = makeCanvasTexture(512, 512, (ctx, w, h) => {
      ctx.fillStyle = '#18142c';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = 'rgba(192, 132, 252, 0.14)';
      ctx.lineWidth = 2;
      for (let i = 0; i <= w; i += 64) {
        ctx.beginPath(); ctx.moveTo(i, 0); ctx.lineTo(i, h); ctx.stroke();
        ctx.beginPath(); ctx.moveTo(0, i); ctx.lineTo(w, i); ctx.stroke();
      }
      ctx.strokeStyle = 'rgba(251, 191, 36, 0.08)';
      ctx.beginPath();
      ctx.moveTo(0, 128); ctx.lineTo(w, 256);
      ctx.moveTo(128, 0); ctx.lineTo(384, h);
      ctx.stroke();
    }).texture;
    marbleTex.wrapS = marbleTex.wrapT = THREE.RepeatWrapping;
    marbleTex.repeat.set(5, 2);

    const f3MarbleMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      map: marbleTex, color: 0xf2eaff, transparent: true, opacity: 0.45,
      roughness: 0.3, metalness: 0.1, depthWrite: false,
    }));
    const addL3FloorPlane = (cx, cz, pw, pd) => {
      const m = new THREE.Mesh(new THREE.PlaneGeometry(pw, pd), f3MarbleMat);
      m.rotation.x = -Math.PI / 2;
      m.position.set(cx, FLOOR3_Y, cz);
      m.receiveShadow = true;
      hqGroup.add(m);
    };
    addL3FloorPlane(-5.55, -8.3,  18.4, 6.9);
    addL3FloorPlane(10.25, -8.3,   9.0, 6.9);
    addL3FloorPlane( 4.70, -10.9,  2.0, 1.75);
    addL3FloorPlane( 4.70, -5.4,   2.0, 1.15);
    addL3FloorPlane(-17.5, -8.3, 5.3, 6.9);

    // Warm terrace LEDs sit 0.10 above the marble, clear of the glass floor.
    addBox(hqGroup, 34.2, 0.08, 0.08, 0xfbbf24, -2.6, FLOOR3_Y + 0.14, -4.84, { emissive: 0xf59e0b, emissiveIntensity: 1.6, metalness: 0.6 });
    addBox(hqGroup, 0.08, 0.08, 6.6, 0xfbbf24, -20.0, FLOOR3_Y + 0.14, -8.3, { emissive: 0xf59e0b, emissiveIntensity: 1.6, metalness: 0.6 });
    addBox(hqGroup, 0.08, 0.08, 6.6, 0xfbbf24, 14.65, FLOOR3_Y + 0.14, -8.3, { emissive: 0xf59e0b, emissiveIntensity: 1.6, metalness: 0.6 });

    // L3 Zone Carpets at Y = FLOOR3_Y + 0.06 = 7.66 (0.06 unit >= 0.05 gap above marble floor!)
    const addVipRug = (x, z, w, d, fillHex, borderHex) => {
      const { texture } = makeCanvasTexture(256, 256, (ctx, cw, ch) => {
        ctx.fillStyle = fillHex;
        ctx.fillRect(0, 0, cw, ch);
        ctx.strokeStyle = borderHex;
        ctx.lineWidth = 10;
        ctx.strokeRect(10, 10, cw - 20, ch - 20);
        ctx.strokeStyle = 'rgba(255,255,255,0.12)';
        ctx.lineWidth = 2;
        ctx.strokeRect(24, 24, cw - 48, ch - 48);
      });
      const rug = new THREE.Mesh(
        new THREE.PlaneGeometry(w, d),
        new THREE.MeshStandardMaterial({ map: texture, roughness: 0.85 })
      );
      rug.rotation.x = -Math.PI / 2;
      rug.position.set(x, FLOOR3_Y + 0.06, z);
      rug.receiveShadow = true;
      hqGroup.add(rug);
    };
    addVipRug(-7.8, -8.3, 4.5, 4.8, '#231546', '#a855f7'); // Area Boss Antigravity (Purple/Cyan)
    addVipRug(-0.8, -8.3, 5.4, 4.8, '#2e1608', '#f97316'); // Area Boss Kilo Code (Orange/Gold)
    addVipRug(10.3, -8.5, 7.2, 4.6, '#2e1036', '#fbbf24'); // VIP Lounge Luxury Carpet
    addVipRug(6.9, -8.25, 4.7, 4.8, '#071d3b', '#58a6ff'); // Boss Copilot electric-blue carpet
    addVipRug(-12.3, -8.25, 4.1, 5.2, '#062e26', '#39d353'); // QA War Room carpet (+0.06 above marble)
    addVipRug(-17.5, -8.3, 4.5, 6.4, '#172554', '#60a5fa'); // Private QA suite carpet

    // Panoramic Cutaway Glass Walls (North, West, East - No Roof!)
    const panoGlassMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0xbae6fd, transparent: true, opacity: 0.18, roughness: 0.06, metalness: 0.1, depthWrite: false
    }));
    const mullionMat = 0x1e293b;
    const f3WallH = 3.0;
    const f3WallCenterY = FLOOR3_Y + f3WallH / 2;
    // North Panoramic Glass Wall
    const f3NorthGlass = new THREE.Mesh(new THREE.BoxGeometry(34.8, f3WallH, 0.08), panoGlassMat);
    f3NorthGlass.position.set(-2.5, f3WallCenterY, -11.96);
    hqGroup.add(f3NorthGlass);
    // West Panoramic Glass Wall
    const f3WestGlass = new THREE.Mesh(new THREE.BoxGeometry(0.08, f3WallH, 7.2), panoGlassMat);
    f3WestGlass.position.set(-20.0, f3WallCenterY, -8.3);
    hqGroup.add(f3WestGlass);
    // East Panoramic Half-Glass Wall (keeps right isometric visibility open!)
    [-10.2, -6.4].forEach(z => {
      const f3EastGlass = new THREE.Mesh(new THREE.BoxGeometry(0.08, 1.35, 2.4), panoGlassMat);
      f3EastGlass.position.set(14.76, FLOOR3_Y + 0.675, z);
      hqGroup.add(f3EastGlass);
    });
    const qaSuiteBackDivider = new THREE.Mesh(new THREE.BoxGeometry(0.06, 2.75, 4.2), panoGlassMat);
    qaSuiteBackDivider.position.set(-15.15, FLOOR3_Y + 1.375, -9.4);
    hqGroup.add(qaSuiteBackDivider);
    const qaSuiteFrontDivider = new THREE.Mesh(new THREE.BoxGeometry(0.06, 2.75, 1.1), panoGlassMat);
    qaSuiteFrontDivider.position.set(-15.15, FLOOR3_Y + 1.375, -5.35);
    hqGroup.add(qaSuiteFrontDivider);
    const qaSuiteRearGlass = new THREE.Mesh(new THREE.BoxGeometry(4.8, 2.75, 0.06), panoGlassMat);
    qaSuiteRearGlass.position.set(-17.5, FLOOR3_Y + 1.375, -11.55);
    hqGroup.add(qaSuiteRearGlass);
    const qaSuiteSideGlass = new THREE.Mesh(new THREE.BoxGeometry(0.06, 2.75, 6.4), panoGlassMat);
    qaSuiteSideGlass.position.set(-19.9, FLOOR3_Y + 1.375, -8.3);
    hqGroup.add(qaSuiteSideGlass);
    addBox(hqGroup, 4.8, 0.08, 0.1, 0x60a5fa, -17.5, FLOOR3_Y + 2.8, -11.55, { emissive: 0x2563eb, emissiveIntensity: 0.8 });

    // Senior QA's private glass suite, with every floor decoration at least 0.05 above the marble.
    const qaBed = new THREE.Group();
    qaBed.position.set(-17.5, FLOOR3_Y, -8.3);
    addBox(qaBed, 2.25, 0.32, 3.0, 0x1e293b, 0, 0.16, 0, { metalness: 0.35 });
    addBox(qaBed, 2.15, 0.18, 2.86, 0xf0f6fc, 0, 0.41, 0, { roughness: 0.78 });
    addBox(qaBed, 2.16, 0.08, 1.65, 0x2563eb, 0, 0.53, 0.48, { roughness: 0.82 });
    addBox(qaBed, 0.82, 0.12, 0.52, 0xffffff, 0, 0.56, -0.93, { roughness: 0.78 });
    addBox(qaBed, 2.32, 0.82, 0.18, 0x334155, 0, 0.56, -1.42, { metalness: 0.3 });
    hqGroup.add(qaBed);
    addBox(hqGroup, 0.72, 0.48, 0.72, 0x475569, -18.9, FLOOR3_Y + 0.24, -9.75);
    addBox(hqGroup, 0.78, 0.08, 0.78, 0x64748b, -18.9, FLOOR3_Y + 0.52, -9.75);
    addBox(hqGroup, 0.08, 0.7, 0.08, 0xfbbf24, -18.9, FLOOR3_Y + 0.91, -9.75);
    addBox(hqGroup, 0.46, 0.16, 0.46, 0xffd166, -18.9, FLOOR3_Y + 1.34, -9.75, { emissive: 0xffb84d, emissiveIntensity: 1.5 });
    const qaBedsideLight = new THREE.PointLight(0xffc777, 0.9, 5, 1.6);
    qaBedsideLight.position.set(-18.9, FLOOR3_Y + 1.55, -9.75);
    hqGroup.add(qaBedsideLight);
    addBox(hqGroup, 0.82, 1.72, 0.48, 0x334155, -19.25, FLOOR3_Y + 0.86, -6.25, { metalness: 0.28 });
    [0.46, 0.92, 1.38].forEach(y => {
      addBox(hqGroup, 0.88, 0.07, 0.52, 0x94a3b8, -19.25, FLOOR3_Y + y, -6.25, { metalness: 0.45 });
    });
    addBox(hqGroup, 0.64, 0.24, 0.12, 0x60a5fa, -19.25, FLOOR3_Y + 1.34, -5.98, { emissive: 0x2563eb, emissiveIntensity: 0.45 });
    // Architectural Vertical Mullions & Top Coping Frame (No Roof)
    [-20.0, -15.0, -10.0, -4.5, 1.0, 6.0, 10.5, 14.8].forEach(mx => {
      addBox(hqGroup, 0.14, f3WallH + 0.1, 0.14, mullionMat, mx, f3WallCenterY, -11.96, { metalness: 0.7 });
    });
    addBox(hqGroup, 34.9, 0.12, 0.18, 0xfbbf24, -2.5, FLOOR3_Y + f3WallH, -11.96, { metalness: 0.75 });
    addBox(hqGroup, 0.18, 0.12, 7.3, 0xfbbf24, -20.0, FLOOR3_Y + f3WallH, -8.3, { metalness: 0.75 });

    // Front Panoramic Balcony Glass Railings (Z = -4.88)
    const f3BalcPane = new THREE.Mesh(new THREE.BoxGeometry(34.8, 0.92, 0.06), glassMat);
    f3BalcPane.position.set(-2.6, FLOOR3_Y + 0.46, -4.88);
    hqGroup.add(f3BalcPane);
    addBox(hqGroup, 34.8, 0.06, 0.12, 0xfbbf24, -2.6, FLOOR3_Y + 0.95, -4.88, { metalness: 0.75 });

    // Stairwell Glass Safety Guardrail on L3 (sides X=3.7, 5.7 & front Z=-6.0)
    [3.7, 5.7].forEach(gx => {
      const sPane = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.85, 4.0), glassMat);
      sPane.position.set(gx, FLOOR3_Y + 0.425, -8.0);
      hqGroup.add(sPane);
      addBox(hqGroup, 0.08, 0.06, 4.08, 0x94a3b8, gx, FLOOR3_Y + 0.88, -8.0, { metalness: 0.65 });
    });
    const sFrontPane = new THREE.Mesh(new THREE.BoxGeometry(2.0, 0.85, 0.06), glassMat);
    sFrontPane.position.set(4.7, FLOOR3_Y + 0.425, -6.0);
    hqGroup.add(sFrontPane);
    addBox(hqGroup, 2.08, 0.06, 0.08, 0x94a3b8, 4.7, FLOOR3_Y + 0.88, -6.0, { metalness: 0.65 });

    // ── STAIRCASE L2 -> L3 (kept in world space between both shifted landings) ──
    const stair3Group = new THREE.Group();
    scene.add(stair3Group);
    const stepCount3 = 12;
    for (let i = 0; i < stepCount3; i++) {
      const t3 = (i + 0.5) / stepCount3;
      const sy = MEZZ_Y + (FLOOR3_Y - MEZZ_Y) * t3;
      const sz = STAIR3_BOTTOM.z + (STAIR3_TOP.z - STAIR3_BOTTOM.z) * t3;
      addBox(stair3Group, 1.56, 0.18, 0.34, 0x8c653c, 4.7, sy - 0.09, sz, { roughness: 0.38, metalness: 0.18 });
    }
    [3.88, 5.52].forEach(sx => {
      const stairRun3 = Math.abs(STAIR3_TOP.z - STAIR3_BOTTOM.z);
      const rail3 = new THREE.Mesh(new THREE.BoxGeometry(0.07, 0.07, stairRun3 + 0.8), new THREE.MeshStandardMaterial({ color: 0x111827, metalness: 0.78, roughness: 0.24 }));
      rail3.position.set(sx, (MEZZ_Y + FLOOR3_Y) / 2 + 0.6, (STAIR3_BOTTOM.z + STAIR3_TOP.z) / 2);
      rail3.rotation.x = Math.atan2(FLOOR3_Y - MEZZ_Y, stairRun3);
      stair3Group.add(rail3);
    });
    // Navigation blocks for stairs on L2 and L3
    blockRect(navL2, 3.85, 5.55, -10.1, -6.05, 0.16);
    blockRect(navL3, 3.65, 5.75, -10.05, -5.95, 0.16);
    blockRect(navL3, -20.0, -19.2, -12.0, -4.8, 0.15);
    blockRect(navL3, -20.0, 15.0, -12.0, -11.2, 0.15);
    blockRect(navL3, -15.3, -15.0, -11.5, -7.3, 0.12);
    blockRect(navL3, -15.3, -15.0, -5.9, -4.8, 0.12);
    blockRect(navL3, -18.9, -16.1, -9.8, -6.8, 0.16);
    blockRect(navL3, -19.5, -18.3, -10.2, -9.3, 0.12);
    blockRect(navL3, -19.7, -18.8, -6.8, -5.7, 0.12);
    blockRect(navL3, 14.45, 15.0, -11.5, -9.0, 0.12);
    blockRect(navL3, 14.45, 15.0, -7.6, -4.8, 0.12);

    // ── 1. EXECUTIVE DESK: BOSS ANTIGRAVITY (X = -8.2, Purple/Cyan) ──
    const agDesk = new THREE.Group();
    agDesk.position.set(-8.2, FLOOR3_Y, -7.8);
    addBox(agDesk, 3.0, 0.72, 1.25, 0x1e1b4b, 0, 0.36, 0, { roughness: 0.45, metalness: 0.25 });
    const glassTopCyan = new THREE.MeshPhysicalMaterial({ color: 0x312e81, transparent: true, opacity: 0.85, roughness: 0.15, metalness: 0.3 });
    const agTop = new THREE.Mesh(new THREE.BoxGeometry(3.15, 0.09, 1.42), glassTopCyan);
    agTop.position.set(0, 0.77, 0); agTop.castShadow = true; agDesk.add(agTop);
    addBox(agDesk, 3.08, 0.05, 0.05, 0x22d3ee, 0, 0.72, 0.70, { emissive: 0x06b6d4, emissiveIntensity: 0.9 });
    // Dual curved Executive Monitors + Holographic Tablet
    addBox(agDesk, 1.0, 0.62, 0.06, 0x0f172a, -0.58, 1.15, 0.15, { ry: -0.22, emissive: 0x7c3aed, emissiveIntensity: 0.45 });
    addBox(agDesk, 1.0, 0.62, 0.06, 0x0f172a,  0.58, 1.15, 0.15, { ry:  0.22, emissive: 0x06b6d4, emissiveIntensity: 0.45 });
    addBox(agDesk, 0.56, 0.05, 0.38, 0x22d3ee, 0, 0.84, 0.42, { emissive: 0xa855f7, emissiveIntensity: 0.85 }); // Holo Tablet
    // Executive Swivel Chair behind desk
    const agChairG = new THREE.Group();
    agChairG.position.set(0, 0, -1.25);
    addBox(agChairG, 0.68, 0.12, 0.68, 0x4c1d95, 0, 0.52, 0);
    addBox(agChairG, 0.66, 0.82, 0.12, 0x6d28d9, 0, 0.96, -0.28);
    addBox(agChairG, 0.44, 0.22, 0.14, 0xa855f7, 0, 1.48, -0.28, { emissive: 0x7c3aed, emissiveIntensity: 0.28 });
    [-0.46, 0.46].forEach(x => addBox(agChairG, 0.1, 0.28, 0.48, 0x4c1d95, x, 0.78, 0.02));
    addBox(agChairG, 0.14, 0.48, 0.14, 0x94a3b8, 0, 0.24, 0, { metalness: 0.8 });
    [-0.38, 0.38].forEach(x => addBox(agChairG, 0.08, 0.05, 0.78, 0x94a3b8, x, 0.06, 0, { metalness: 0.8 }));
    agDesk.add(agChairG);
    agSwivelChair = agChairG;
    hqGroup.add(agDesk);
    blockRect(navL3, -9.85, -6.55, -8.45, -7.05, 0.15);

    // ── 1B. EXECUTIVE DESK: BOSS KILO CODE (X = -0.8, Orange/Gold) ──
    const kcDesk = new THREE.Group();
    kcDesk.position.set(-0.8, FLOOR3_Y, -7.8);
    addBox(kcDesk, 3.0, 0.72, 1.25, 0x451a03, 0, 0.36, 0, { roughness: 0.45, metalness: 0.25 });
    const glassTopGold = new THREE.MeshPhysicalMaterial({ color: 0x78350f, transparent: true, opacity: 0.88, roughness: 0.15, metalness: 0.35 });
    const kcTop = new THREE.Mesh(new THREE.BoxGeometry(3.15, 0.09, 1.42), glassTopGold);
    kcTop.position.set(0, 0.77, 0); kcTop.castShadow = true; kcDesk.add(kcTop);
    addBox(kcDesk, 3.08, 0.05, 0.05, 0xfbbf24, 0, 0.72, 0.70, { emissive: 0xf97316, emissiveIntensity: 0.9 });
    // Dual Amber Monitors + Holographic Tablet
    addBox(kcDesk, 1.0, 0.62, 0.06, 0x1c1917, -0.58, 1.15, 0.15, { ry: -0.22, emissive: 0xea580c, emissiveIntensity: 0.45 });
    addBox(kcDesk, 1.0, 0.62, 0.06, 0x1c1917,  0.58, 1.15, 0.15, { ry:  0.22, emissive: 0xf59e0b, emissiveIntensity: 0.45 });
    addBox(kcDesk, 0.56, 0.05, 0.38, 0xfbbf24, 0, 0.84, 0.42, { emissive: 0xf97316, emissiveIntensity: 0.85 }); // Holo Tablet
    // Executive Swivel Chair behind desk
    const kcChairG = new THREE.Group();
    kcChairG.position.set(0, 0, -1.25);
    addBox(kcChairG, 0.68, 0.12, 0.68, 0x9a3412, 0, 0.52, 0);
    addBox(kcChairG, 0.66, 0.82, 0.12, 0xc2410c, 0, 0.96, -0.28);
    addBox(kcChairG, 0.44, 0.22, 0.14, 0xf97316, 0, 1.48, -0.28, { emissive: 0xea580c, emissiveIntensity: 0.28 });
    [-0.46, 0.46].forEach(x => addBox(kcChairG, 0.1, 0.28, 0.48, 0x7c2d12, x, 0.78, 0.02));
    addBox(kcChairG, 0.14, 0.48, 0.14, 0xfbbf24, 0, 0.24, 0, { metalness: 0.8 });
    [-0.38, 0.38].forEach(x => addBox(kcChairG, 0.08, 0.05, 0.78, 0x94a3b8, x, 0.06, 0, { metalness: 0.8 }));
    kcDesk.add(kcChairG);
    kcSwivelChair = kcChairG;
    hqGroup.add(kcDesk);
    blockRect(navL3, -2.45, 0.85, -8.45, -7.05, 0.15);

    // ── 1C. EXECUTIVE DESK: BOSS COPILOT (X = 7.3, Electric Blue/GitHub White) ──
    const copilotDesk = new THREE.Group();
    copilotDesk.position.set(7.3, FLOOR3_Y, -7.8);
    addBox(copilotDesk, 2.8, 0.72, 1.25, 0x0d1117, 0, 0.36, 0, { roughness: 0.4, metalness: 0.3 });
    const copilotTop = new THREE.Mesh(
      new THREE.BoxGeometry(2.95, 0.09, 1.42),
      new THREE.MeshPhysicalMaterial({ color: 0x1f6feb, transparent: true, opacity: 0.9, roughness: 0.12, metalness: 0.35 })
    );
    copilotTop.position.set(0, 0.77, 0);
    copilotTop.castShadow = true;
    copilotDesk.add(copilotTop);
    addBox(copilotDesk, 2.88, 0.05, 0.05, 0x58a6ff, 0, 0.72, 0.7, { emissive: 0x0969da, emissiveIntensity: 1.0 });
    addBox(copilotDesk, 0.9, 0.62, 0.06, 0x0d1117, -0.5, 1.15, 0.15, { ry: -0.18, emissive: 0x0969da, emissiveIntensity: 0.55 });
    addBox(copilotDesk, 0.9, 0.62, 0.06, 0x0d1117, 0.5, 1.15, 0.15, { ry: 0.18, emissive: 0x58a6ff, emissiveIntensity: 0.55 });
    addBox(copilotDesk, 0.54, 0.05, 0.38, 0xf0f6fc, 0, 0.84, 0.42, { emissive: 0x0969da, emissiveIntensity: 0.8 });
    const copilotChair = new THREE.Group();
    copilotChair.position.set(0, 0, -1.25);
    addBox(copilotChair, 0.68, 0.12, 0.68, 0x1f6feb, 0, 0.52, 0);
    addBox(copilotChair, 0.66, 0.82, 0.12, 0x0d1117, 0, 0.96, -0.28);
    addBox(copilotChair, 0.44, 0.22, 0.14, 0x58a6ff, 0, 1.48, -0.28, { emissive: 0x0969da, emissiveIntensity: 0.32 });
    [-0.46, 0.46].forEach(x => addBox(copilotChair, 0.1, 0.28, 0.48, 0x0d1117, x, 0.78, 0.02));
    addBox(copilotChair, 0.14, 0.48, 0.14, 0xf0f6fc, 0, 0.24, 0, { metalness: 0.8 });
    [-0.38, 0.38].forEach(x => addBox(copilotChair, 0.08, 0.05, 0.78, 0x94a3b8, x, 0.06, 0, { metalness: 0.8 }));
    copilotDesk.add(copilotChair);
    copilotSwivelChair = copilotChair;
    hqGroup.add(copilotDesk);
    blockRect(navL3, 5.75, 8.85, -8.45, -7.05, 0.15);
    addBox(hqGroup, 1.7, 0.42, 1.15, 0x0d1117, 7.4, FLOOR3_Y + 0.27, -6.35, { roughness: 0.45 });
    addBox(hqGroup, 1.62, 0.18, 1.08, 0x1f6feb, 7.4, FLOOR3_Y + 0.57, -6.35, { emissive: 0x0969da, emissiveIntensity: 0.2 });

    // ── 2. GIANT COMMAND WALL / CCTV MONITOR (X = -4.5, Back Wall L3) ──
    const cmdFrame = new THREE.Group();
    cmdFrame.position.set(-4.5, FLOOR3_Y + 1.72, -11.65);
    addBox(cmdFrame, 11.2, 2.35, 0.16, 0x0f172a, 0, 0, 0, { metalness: 0.65 });
    const { ctx: cmdCtx, texture: cmdTex } = makeCanvasTexture(1024, 256, (ctx, w, h) => drawCommandWall(ctx, w, h, [], {}));
    commandWallCtx = cmdCtx;
    commandWallTex = cmdTex;
    const cmdScreen = new THREE.Mesh(new THREE.PlaneGeometry(10.8, 2.12), new THREE.MeshBasicMaterial({ map: cmdTex }));
    cmdScreen.position.z = 0.10;
    cmdFrame.add(cmdScreen);
    hqGroup.add(cmdFrame);

    // ── QA & SECURITY WAR ROOM: GLASS PARTITIONS, RADAR, CERTIFICATE VAULT ──
    const qaGlassMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0x86efac, transparent: true, opacity: 0.24, roughness: 0.08, metalness: 0.12, depthWrite: false,
    }));
    const qaWallCenterY = FLOOR3_Y + 1.42;
    const qaWallHeight = 2.84;
    const qaEastWall = new THREE.Mesh(new THREE.BoxGeometry(0.07, qaWallHeight, 5.75), qaGlassMat);
    qaEastWall.position.set(-10.15, qaWallCenterY, -8.25);
    hqGroup.add(qaEastWall);
    [-13.55, -10.95].forEach(x => {
      const frontPane = new THREE.Mesh(new THREE.BoxGeometry(1.45, qaWallHeight, 0.07), qaGlassMat);
      frontPane.position.set(x, qaWallCenterY, -5.42);
      hqGroup.add(frontPane);
    });
    [-14.45, -10.15].forEach(x => {
      addBox(hqGroup, 0.12, qaWallHeight + 0.12, 0.12, 0x238636, x, qaWallCenterY, -5.42, { metalness: 0.7 });
    });
    addBox(hqGroup, 4.38, 0.08, 0.12, 0x39d353, -12.3, FLOOR3_Y + 2.9, -5.42, { emissive: 0x238636, emissiveIntensity: 0.6 });

    const qaAuditDesk = new THREE.Group();
    qaAuditDesk.position.set(-12.2, FLOOR3_Y, -7.55);
    addBox(qaAuditDesk, 1.9, 0.68, 1.05, 0x12352b, 0, 0.34, 0, { roughness: 0.5, metalness: 0.25 });
    addBox(qaAuditDesk, 1.98, 0.08, 1.12, 0x39d353, 0, 0.72, 0, { emissive: 0x238636, emissiveIntensity: 0.65 });
    addBox(qaAuditDesk, 1.25, 0.72, 0.08, 0x0d1117, 0, 1.12, -0.38, { emissive: 0x238636, emissiveIntensity: 0.5 });
    addBox(qaAuditDesk, 0.8, 0.48, 0.08, 0x7ee787, 0, 1.13, -0.32, { emissive: 0x39d353, emissiveIntensity: 0.75 });
    addBox(qaAuditDesk, 0.12, 0.84, 0.12, 0x94a3b8, -0.72, 0.42, 0.36, { metalness: 0.8 });
    addBox(qaAuditDesk, 0.12, 0.84, 0.12, 0x94a3b8, 0.72, 0.42, 0.36, { metalness: 0.8 });
    addBox(qaAuditDesk, 0.66, 0.12, 0.62, 0x111827, 0, 0.48, 1.02, { roughness: 0.35 });
    addBox(qaAuditDesk, 0.62, 0.9, 0.14, 0x1f2937, 0, 0.96, 1.24, { roughness: 0.32 });
    addBox(qaAuditDesk, 0.46, 0.12, 0.08, 0x39d353, 0, 1.36, 1.22, { emissive: 0x39d353, emissiveIntensity: 0.65 });
    hqGroup.add(qaAuditDesk);
    blockRect(navL3, -13.25, -11.15, -8.25, -6.85, 0.16);

    qaHoloRig = new THREE.Group();
    qaHoloRig.position.set(-12.2, FLOOR3_Y + 1.52, -8.55);
    const holoDisc = new THREE.Mesh(
      new THREE.CylinderGeometry(0.55, 0.55, 0.035, 32),
      new THREE.MeshBasicMaterial({ color: 0x39d353, transparent: true, opacity: 0.4 })
    );
    const holoRingA = new THREE.Mesh(
      new THREE.TorusGeometry(0.68, 0.018, 6, 48),
      new THREE.MeshBasicMaterial({ color: 0x7ee787, transparent: true, opacity: 0.86 })
    );
    const holoRingB = new THREE.Mesh(
      new THREE.TorusGeometry(0.42, 0.014, 6, 40),
      new THREE.MeshBasicMaterial({ color: 0x58a6ff, transparent: true, opacity: 0.8 })
    );
    holoRingA.rotation.x = Math.PI / 2;
    holoRingB.rotation.x = Math.PI / 2;
    holoRingB.rotation.y = Math.PI / 3;
    holoDisc.position.y = 0.1;
    holoRingA.position.y = 0.14;
    holoRingB.position.y = 0.25;
    qaHoloRig.add(holoDisc, holoRingA, holoRingB);
    [-0.28, 0, 0.28].forEach((x, index) => {
      const beam = new THREE.Mesh(
        new THREE.CylinderGeometry(0.012, 0.025, 0.9 + index * 0.12, 8),
        new THREE.MeshBasicMaterial({ color: index === 1 ? 0x7ee787 : 0x39d353, transparent: true, opacity: 0.4 })
      );
      beam.position.set(x, 0.62, 0);
      qaHoloRig.add(beam);
    });
    hqGroup.add(qaHoloRig);

    qaCopilotProjection = new THREE.Group();
    qaCopilotProjection.position.set(-10.75, FLOOR3_Y, -8.65);
    const projectionMat = new THREE.MeshBasicMaterial({
      color: 0x58a6ff, transparent: true, opacity: 0.52, depthWrite: false,
    });
    const projectionBody = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.3, 0.72, 8), projectionMat);
    projectionBody.position.y = 0.75;
    const projectionHead = new THREE.Mesh(new THREE.SphereGeometry(0.22, 12, 10), projectionMat);
    projectionHead.position.y = 1.28;
    const projectionRing = new THREE.Mesh(
      new THREE.TorusGeometry(0.48, 0.025, 6, 32),
      new THREE.MeshBasicMaterial({ color: 0x93c5fd, transparent: true, opacity: 0.78 })
    );
    projectionRing.rotation.x = Math.PI / 2;
    projectionRing.position.y = 0.12;
    qaCopilotProjection.add(projectionBody, projectionHead, projectionRing);
    qaCopilotProjection.visible = false;
    hqGroup.add(qaCopilotProjection);

    const { ctx: radarCtx, texture: radarTex } = makeCanvasTexture(512, 288, (ctx, w, h) => drawQaRadar(ctx, w, h, false, 0));
    qaRadarCtx = radarCtx;
    qaRadarTex = radarTex;
    addBox(hqGroup, 2.65, 1.62, 0.14, 0x0d1117, -12.25, FLOOR3_Y + 2.0, -11.42, { metalness: 0.6 });
    const qaRadarScreen = new THREE.Mesh(
      new THREE.PlaneGeometry(2.5, 1.42),
      new THREE.MeshBasicMaterial({ map: radarTex })
    );
    qaRadarScreen.position.set(-12.25, FLOOR3_Y + 2.0, -11.335);
    hqGroup.add(qaRadarScreen);

    // Test certificate safe and a three-dimensional security shield.
    addBox(hqGroup, 0.88, 1.48, 0.78, 0x1f2937, -10.72, FLOOR3_Y + 0.74, -10.3, { metalness: 0.65 });
    const { texture: qaCertificateTex } = makeCanvasTexture(128, 160, (ctx, w, h) => {
      ctx.fillStyle = '#f0f6fc';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#39d353';
      ctx.lineWidth = 6;
      ctx.strokeRect(5, 5, w - 10, h - 10);
      ctx.fillStyle = '#166534';
      ctx.font = 'bold 20px monospace';
      ctx.textAlign = 'center';
      ctx.fillText('TEST', w / 2, 48);
      ctx.fillText('PASS', w / 2, 76);
      ctx.beginPath();
      ctx.arc(w / 2, 118, 18, 0, Math.PI * 2);
      ctx.stroke();
      ctx.fillStyle = '#238636';
      ctx.font = 'bold 18px sans-serif';
      ctx.fillText('✓', w / 2, 124);
    });
    const qaCertificate = new THREE.Mesh(
      new THREE.PlaneGeometry(0.58, 0.74),
      new THREE.MeshBasicMaterial({ map: qaCertificateTex })
    );
    qaCertificate.position.set(-10.72, FLOOR3_Y + 0.98, -9.835);
    hqGroup.add(qaCertificate);
    const shieldShape = new THREE.Shape();
    shieldShape.moveTo(-0.42, 0.48);
    shieldShape.lineTo(0.42, 0.48);
    shieldShape.lineTo(0.35, -0.05);
    shieldShape.quadraticCurveTo(0, -0.52, -0.35, -0.05);
    shieldShape.closePath();
    const qaShield = new THREE.Mesh(
      new THREE.ExtrudeGeometry(shieldShape, { depth: 0.12, bevelEnabled: true, bevelSegments: 2, steps: 1, bevelSize: 0.04, bevelThickness: 0.04 }),
      new THREE.MeshStandardMaterial({ color: 0x238636, emissive: 0x39d353, emissiveIntensity: 0.35, metalness: 0.45 })
    );
    qaShield.position.set(-13.85, FLOOR3_Y + 0.58, -8.75);
    hqGroup.add(qaShield);
    addBox(hqGroup, 0.12, 0.44, 0.06, 0xf0f6fc, -13.85, FLOOR3_Y + 0.85, -8.59, { emissive: 0x39d353, emissiveIntensity: 0.5 });
    blockRect(navL3, -14.35, -13.35, -9.25, -8.2, 0.12);

    // ── 3. VIP LOUNGE & BALKON SANTAI (X = 6.2..14.4) ──
    // Luxury Daybed / Lounger (X = 7.8, Z = -9.9)
    const loungeDaybed = new THREE.Group();
    loungeDaybed.position.set(7.8, FLOOR3_Y, -9.9);
    addBox(loungeDaybed, 1.45, 0.42, 2.05, 0x431407, 0, 0.21, 0, { roughness: 0.45 });
    addBox(loungeDaybed, 1.35, 0.16, 1.92, 0x78350f, 0, 0.48, 0.04, { roughness: 0.4 });
    addBox(loungeDaybed, 1.45, 0.56, 0.24, 0x5c2d16, 0, 0.62, -0.92);
    addBox(loungeDaybed, 0.72, 0.14, 0.36, 0xfef3c7, 0, 0.62, -0.62); // Pillow
    hqGroup.add(loungeDaybed);
    blockRect(navL3, 6.95, 8.65, -11.05, -8.8, 0.14);

    // Luxury Leather Sofa (X = 11.4, Z = -10.1)
    const vipSofa = new THREE.Group();
    vipSofa.position.set(11.4, FLOOR3_Y, -10.1);
    addBox(vipSofa, 2.8, 0.44, 1.12, 0x4c1d95, 0, 0.22, 0, { roughness: 0.4 });
    addBox(vipSofa, 2.8, 0.64, 0.26, 0x3b0764, 0, 0.64, -0.45);
    addBox(vipSofa, 0.24, 0.48, 1.12, 0x3b0764, -1.28, 0.44, 0);
    addBox(vipSofa, 0.24, 0.48, 1.12, 0x3b0764,  1.28, 0.44, 0);
    addBox(vipSofa, 0.45, 0.16, 0.36, 0xfbbf24, -0.92, 0.52, -0.05); // Golden cushion
    hqGroup.add(vipSofa);
    blockRect(navL3, 9.9, 12.9, -10.8, -9.45, 0.14);

    // Designer Coffee Table + Espresso Bar + Tropical Palm
    addBox(hqGroup, 1.65, 0.36, 0.92, 0x1e293b, 10.6, FLOOR3_Y + 0.18, -7.6, { metalness: 0.4 });
    addBox(hqGroup, 1.72, 0.06, 0.98, 0xe2e8f0, 10.6, FLOOR3_Y + 0.38, -7.6, { roughness: 0.2 });
    addBox(hqGroup, 0.22, 0.16, 0.22, 0xfef3c7, 10.3, FLOOR3_Y + 0.49, -7.6);
    addBox(hqGroup, 0.22, 0.16, 0.22, 0xf97316, 10.9, FLOOR3_Y + 0.49, -7.5);
    blockRect(navL3, 9.65, 11.55, -8.15, -7.05, 0.15);

    // VIP Espresso Bar & Palm Tree
    addBox(hqGroup, 0.95, 0.92, 1.45, 0x312e81, 13.7, FLOOR3_Y + 0.46, -7.2);
    addBox(hqGroup, 0.42, 0.52, 0.42, 0x0f172a, 13.7, FLOOR3_Y + 1.18, -7.2, { metalness: 0.65 });
    blockRect(navL3, 13.1, 14.3, -8.05, -6.35, 0.15);

    addBox(hqGroup, 0.56, 0.52, 0.56, 0x78350f, 13.8, FLOOR3_Y + 0.26, -10.8);
    addBox(hqGroup, 0.16, 1.15, 0.16, 0x5c3c22, 13.8, FLOOR3_Y + 1.05, -10.8);
    [0, 1.2, 2.4, 3.6, 4.8].forEach(ang => {
      addBox(hqGroup, 0.9, 0.1, 0.28, 0x16a34a, 13.8 + Math.cos(ang) * 0.35, FLOOR3_Y + 1.68, -10.8 + Math.sin(ang) * 0.35, { ry: ang, rz: 0.2 });
    });
    blockRect(navL3, 13.35, 14.25, -11.25, -10.35, 0.12);

    // Floor 3 Lighting (added to zoneLights for Day/Night toggle)
    [
      { pos: [-8.2, FLOOR3_Y + 2.6, -8.2], color: 0xc084fc, day: 0.75, night: 2.6, dist: 16 },
      { pos: [-0.8, FLOOR3_Y + 2.6, -8.2], color: 0xfdba74, day: 0.75, night: 2.6, dist: 16 },
      { pos: [7.3, FLOOR3_Y + 2.6, -8.2], color: 0x58a6ff, day: 0.75, night: 2.6, dist: 16 },
      { pos: [10.4, FLOOR3_Y + 2.6, -8.2], color: 0xfef08a, day: 0.65, night: 2.3, dist: 16 },
      { pos: [-12.2, FLOOR3_Y + 2.3, -8.2], color: 0x39d353, day: 0.7, night: 2.5, dist: 12 },
      { pos: [-17.5, FLOOR3_Y + 2.0, -8.2], color: 0x60a5fa, day: 0.45, night: 1.8, dist: 10 },
    ].forEach(cfg => {
      const pl = new THREE.PointLight(cfg.color, cfg.day, cfg.dist, 1.4);
      pl.position.set(cfg.pos[0], cfg.pos[1], cfg.pos[2] + LEVEL_Z_OFFSETS[3]);
      scene.add(pl);
      zoneLights.push({ light: pl, day: cfg.day, night: cfg.night });
    });
    applyDayNight(initHour < 6 || initHour >= 18);
  }

  function drawCeoPlaque(name) {
    if (!ceoPlaqueCtx || !ceoPlaqueTexture) return;
    const ctx = ceoPlaqueCtx;
    const w = ctx.canvas.width;
    const h = ctx.canvas.height;
    ctx.fillStyle = '#090d16';
    ctx.fillRect(0, 0, w, h);
    ctx.strokeStyle = '#fbbf24';
    ctx.lineWidth = 10;
    ctx.strokeRect(12, 12, w - 24, h - 24);
    ctx.shadowColor = '#f59e0b';
    ctx.shadowBlur = 24;
    ctx.fillStyle = '#fde68a';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.font = '900 56px "Segoe UI", sans-serif';
    ctx.fillText('FOUNDER & CEO', w / 2, h * 0.34);
    ctx.font = '800 44px "Segoe UI", sans-serif';
    ctx.fillText(String(name || 'Muhammad Fadhil Mumin').toUpperCase(), w / 2, h * 0.70, w - 56);
    ctx.shadowBlur = 0;
    ceoPlaqueTexture.needsUpdate = true;
  }

  function buildCeoSkySuite() {
    setBuildingLevel(3);
    const suiteX = 20.15;
    const suiteZ = -8.3;
    const suiteWidth = 10.3;
    const suiteDepth = 7.0;
    const slabY = FLOOR3_Y - 0.21;
    const glassMat = registerXrayMaterial(new THREE.MeshPhysicalMaterial({
      color: 0xc6eaff, transparent: true, opacity: 0.2, roughness: 0.08, metalness: 0.12, depthWrite: false,
    }));
    const blackGold = new THREE.MeshStandardMaterial({ color: 0x11131b, roughness: 0.24, metalness: 0.42 });
    const gold = new THREE.MeshStandardMaterial({ color: 0xfbbf24, roughness: 0.28, metalness: 0.78, emissive: 0x8a5a08, emissiveIntensity: 0.32 });
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x242632, roughness: 0.24, metalness: 0.18 });

    addBox(hqGroup, suiteWidth, 0.30, suiteDepth, 0x171a25, suiteX, slabY, suiteZ, { roughness: 0.3, metalness: 0.3 });
    const floor = new THREE.Mesh(new THREE.PlaneGeometry(suiteWidth - 0.1, suiteDepth - 0.1), floorMat);
    floor.rotation.x = -Math.PI / 2;
    floor.position.set(suiteX, FLOOR3_Y, suiteZ);
    floor.receiveShadow = true;
    hqGroup.add(floor);
    const carpet = new THREE.Mesh(
      new THREE.PlaneGeometry(4.0, 4.4),
      new THREE.MeshStandardMaterial({ color: 0x17131b, roughness: 0.86 })
    );
    carpet.rotation.x = -Math.PI / 2;
    carpet.position.set(21.3, FLOOR3_Y + 0.06, -8.4);
    hqGroup.add(carpet);

    const wallHeight = 2.85;
    const wallY = FLOOR3_Y + 0.05 + wallHeight / 2;
    [
      [suiteWidth, wallHeight, 0.08, suiteX, wallY, -11.78],
      [suiteWidth, wallHeight, 0.08, suiteX, wallY, -4.82],
    ].forEach(([w, h, d, x, y, z]) => {
      const pane = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), glassMat);
      pane.position.set(x, y, z);
      hqGroup.add(pane);
    });
    [-10.2, -6.4].forEach(z => {
      const pane = new THREE.Mesh(new THREE.BoxGeometry(0.08, wallHeight, 2.4), glassMat);
      pane.position.set(15.0, wallY, z);
      hqGroup.add(pane);
      const eastPane = new THREE.Mesh(new THREE.BoxGeometry(0.08, wallHeight, 2.4), glassMat);
      eastPane.position.set(25.32, wallY, z);
      hqGroup.add(eastPane);
    });
    const doorHeader = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.7, 1.35), glassMat);
    doorHeader.position.set(15.0, FLOOR3_Y + 2.5, suiteZ);
    hqGroup.add(doorHeader);
    const eastHeader = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.7, 1.35), glassMat);
    eastHeader.position.set(25.32, FLOOR3_Y + 2.5, suiteZ);
    hqGroup.add(eastHeader);
    [15.0, 20.15, 25.32].forEach(x => {
      addBox(hqGroup, 0.12, wallHeight + 0.1, 0.12, 0x334155, x, wallY, -11.78, { metalness: 0.7 });
      addBox(hqGroup, 0.12, wallHeight + 0.1, 0.12, 0x334155, x, wallY, -4.82, { metalness: 0.7 });
    });
    addBox(hqGroup, suiteWidth, 0.1, 0.14, 0xfbbf24, suiteX, FLOOR3_Y + wallHeight + 0.1, -11.78, { metalness: 0.78, emissive: 0xf59e0b, emissiveIntensity: 0.55 });

    // Executive marble desk, project displays and high-back chair.
    addBox(hqGroup, 3.35, 0.76, 1.5, 0x11131b, 17.45, FLOOR3_Y + 0.38, -8.05, { roughness: 0.28, metalness: 0.38 });
    addBox(hqGroup, 3.48, 0.09, 1.62, 0x20232b, 17.45, FLOOR3_Y + 0.81, -8.05, { roughness: 0.18, metalness: 0.5 });
    addBox(hqGroup, 3.42, 0.035, 0.045, 0xfbbf24, 17.45, FLOOR3_Y + 0.87, -7.23, { mat: gold });
    addBox(hqGroup, 0.95, 0.72, 0.08, 0x05070c, 16.82, FLOOR3_Y + 1.35, -8.55, { emissive: 0x1d4ed8, emissiveIntensity: 0.5 });
    addBox(hqGroup, 0.95, 0.72, 0.08, 0x05070c, 18.08, FLOOR3_Y + 1.35, -8.55, { emissive: 0x7c3aed, emissiveIntensity: 0.5 });
    addBox(hqGroup, 0.08, 0.62, 0.08, 0x94a3b8, 17.45, FLOOR3_Y + 1.02, -8.55, { metalness: 0.78 });
    const ceoChair = new THREE.Group();
    ceoChair.position.set(17.45, FLOOR3_Y, -9.65);
    addBox(ceoChair, 0.9, 0.14, 0.78, 0x171717, 0, 0.52, 0, { roughness: 0.35 });
    addBox(ceoChair, 0.88, 1.1, 0.18, 0x191919, 0, 1.12, -0.3, { roughness: 0.34 });
    addBox(ceoChair, 0.12, 0.52, 0.7, 0xfbbf24, -0.48, 0.88, 0.03, { mat: gold });
    addBox(ceoChair, 0.12, 0.52, 0.7, 0xfbbf24, 0.48, 0.88, 0.03, { mat: gold });
    hqGroup.add(ceoChair);
    addBox(hqGroup, 0.72, 1.45, 0.5, 0x1f2937, 15.85, FLOOR3_Y + 0.73, -10.65, { metalness: 0.35 });
    [0.36, 0.78, 1.2].forEach(y => {
      addBox(hqGroup, 0.78, 0.07, 0.56, 0x64748b, 15.85, FLOOR3_Y + y, -10.65, { metalness: 0.55 });
    });
    [0, 1, 2].forEach(index => {
      const trophy = new THREE.Mesh(
        new THREE.CylinderGeometry(0.16, 0.2, 0.32, 8),
        new THREE.MeshStandardMaterial({ color: 0xfbbf24, metalness: 0.86, roughness: 0.2, emissive: 0x9a670b, emissiveIntensity: 0.25 })
      );
      trophy.position.set(15.6 + index * 0.25, FLOOR3_Y + 1.52, -10.65);
      hqGroup.add(trophy);
    });

    // VIP leather sofa and a small coffee table.
    addBox(hqGroup, 3.2, 0.42, 1.18, 0x211d22, 21.55, FLOOR3_Y + 0.21, -9.92, { roughness: 0.48 });
    addBox(hqGroup, 3.2, 0.66, 0.22, 0x17151a, 21.55, FLOOR3_Y + 0.57, -10.39, { roughness: 0.42 });
    addBox(hqGroup, 0.22, 0.48, 1.18, 0x17151a, 20.06, FLOOR3_Y + 0.43, -9.92);
    addBox(hqGroup, 0.22, 0.48, 1.18, 0x17151a, 23.04, FLOOR3_Y + 0.43, -9.92);
    addBox(hqGroup, 1.55, 0.32, 0.82, 0x171a24, 22.05, FLOOR3_Y + 0.16, -7.8, { metalness: 0.42 });
    addBox(hqGroup, 1.6, 0.06, 0.88, 0xe5e7eb, 22.05, FLOOR3_Y + 0.36, -7.8, { roughness: 0.18, metalness: 0.3 });
    addBox(hqGroup, 0.18, 0.11, 0.18, 0x78350f, 21.8, FLOOR3_Y + 0.46, -7.8);
    addBox(hqGroup, 0.18, 0.11, 0.18, 0x78350f, 22.3, FLOOR3_Y + 0.46, -7.8);

    // Wall plaque and indoor palms.
    addBox(hqGroup, 4.8, 1.18, 0.12, 0x11131b, 20.15, FLOOR3_Y + 2.1, -11.68, { mat: blackGold, emissive: 0x3f2a08, emissiveIntensity: 0.35 });
    const plaque = makeCanvasTexture(1200, 280, () => {});
    ceoPlaqueCtx = plaque.ctx;
    ceoPlaqueTexture = plaque.texture;
    drawCeoPlaque(window._hqState?.ceoName || 'Muhammad Fadhil Mumin');
    const plaqueFace = new THREE.Mesh(
      new THREE.PlaneGeometry(4.55, 1.02),
      new THREE.MeshBasicMaterial({ map: ceoPlaqueTexture, toneMapped: false })
    );
    plaqueFace.position.set(20.15, FLOOR3_Y + 2.1, -11.60);
    hqGroup.add(plaqueFace);
    [[15.8, -5.7], [24.15, -10.85]].forEach(([x, z]) => {
      addBox(hqGroup, 0.56, 0.48, 0.56, 0x78350f, x, FLOOR3_Y + 0.24, z);
      const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.12, 1.2, 7), new THREE.MeshStandardMaterial({ color: 0x765033 }));
      trunk.position.set(x, FLOOR3_Y + 1.02, z);
      hqGroup.add(trunk);
      [0, 1.3, 2.6, 3.9, 5.2].forEach(angle => {
        addBox(hqGroup, 0.62, 0.1, 0.22, 0x2f855a, x + Math.cos(angle) * 0.2, FLOOR3_Y + 1.68, z + Math.sin(angle) * 0.2, { ry: angle, rz: 0.18 });
      });
    });

    // Enclosed walkway and illuminated VIP helipad share the suite's floor datum.
    addBox(hqGroup, 2.0, 0.30, 2.8, 0x1c2230, 26.3, slabY, suiteZ, { roughness: 0.34, metalness: 0.24 });
    const walkway = new THREE.Mesh(new THREE.PlaneGeometry(1.98, 2.78), floorMat);
    walkway.rotation.x = -Math.PI / 2;
    walkway.position.set(26.3, FLOOR3_Y, suiteZ);
    hqGroup.add(walkway);
    addBox(hqGroup, 4.3, 0.30, 5.2, 0x252b37, 29.45, slabY, suiteZ, { roughness: 0.34, metalness: 0.25 });
    const padFloor = new THREE.Mesh(new THREE.PlaneGeometry(4.2, 5.1), floorMat);
    padFloor.rotation.x = -Math.PI / 2;
    padFloor.position.set(29.45, FLOOR3_Y, suiteZ);
    hqGroup.add(padFloor);
    const padRing = new THREE.Mesh(
      new THREE.TorusGeometry(1.95, 0.075, 8, 48),
      new THREE.MeshStandardMaterial({ color: 0x67e8f9, emissive: 0x06b6d4, emissiveIntensity: 1.1, metalness: 0.4 })
    );
    padRing.rotation.x = Math.PI / 2;
    padRing.position.set(29.45, FLOOR3_Y + 0.14, suiteZ);
    hqGroup.add(padRing);
    addBox(hqGroup, 0.22, 0.025, 1.2, 0xfbbf24, 29.05, FLOOR3_Y + 0.08, suiteZ, { mat: gold });
    addBox(hqGroup, 0.22, 0.025, 1.2, 0xfbbf24, 29.85, FLOOR3_Y + 0.08, suiteZ, { mat: gold });
    addBox(hqGroup, 1.02, 0.025, 0.22, 0xfbbf24, 29.45, FLOOR3_Y + 0.08, suiteZ, { mat: gold });
    [[27.7, -10.1], [31.2, -10.1], [27.7, -6.5], [31.2, -6.5]].forEach(([x, z]) => {
      const bulbMat = new THREE.MeshStandardMaterial({ color: 0x67e8f9, emissive: 0x22d3ee, emissiveIntensity: 0.75 });
      const bulb = new THREE.Mesh(new THREE.SphereGeometry(0.13, 10, 8), bulbMat);
      bulb.position.set(x, FLOOR3_Y + 0.2, z);
      hqGroup.add(bulb);
      const light = new THREE.PointLight(0x67e8f9, 0.55, 5, 1.6);
      light.position.set(x, FLOOR3_Y + 0.5, z);
      hqGroup.add(light);
      zoneLights.push({ light, day: 0.22, night: 1.25 });
    });
    ceoSuiteLight = new THREE.PointLight(0xffc66d, 0.75, 12, 1.5);
    ceoSuiteLight.position.set(20.0, FLOOR3_Y + 2.55, -8.3);
    hqGroup.add(ceoSuiteLight);
    zoneLights.push({ light: ceoSuiteLight, day: 0.55, night: 2.4 });

    const helicopter = new THREE.Group();
    helicopter.position.set(29.45, FLOOR3_Y + 0.62, suiteZ);
    const heliBodyMat = new THREE.MeshStandardMaterial({ color: 0x17202b, roughness: 0.3, metalness: 0.55 });
    const heliTrimMat = new THREE.MeshStandardMaterial({ color: 0xfbbf24, roughness: 0.28, metalness: 0.72 });
    const heliBody = new THREE.Mesh(new THREE.SphereGeometry(0.62, 16, 12), heliBodyMat);
    heliBody.scale.set(1.5, 0.62, 0.8);
    heliBody.castShadow = true;
    helicopter.add(heliBody);
    const heliCockpit = new THREE.Mesh(
      new THREE.SphereGeometry(0.42, 14, 10),
      new THREE.MeshPhysicalMaterial({ color: 0x7dd3fc, transparent: true, opacity: 0.72, roughness: 0.12, metalness: 0.18 })
    );
    heliCockpit.scale.set(1.05, 0.72, 0.84);
    heliCockpit.position.z = 0.55;
    helicopter.add(heliCockpit);
    const tailBoom = new THREE.Mesh(new THREE.CylinderGeometry(0.06, 0.13, 1.7, 8), heliTrimMat);
    tailBoom.rotation.x = Math.PI / 2;
    tailBoom.position.z = -1.15;
    helicopter.add(tailBoom);
    addBox(helicopter, 0.1, 0.78, 0.42, 0xfbbf24, 0, 0.48, -1.8, { mat: heliTrimMat });
    addBox(helicopter, 0.12, 0.12, 1.0, 0x334155, 0, -0.5, 0, { metalness: 0.6 });
    helicopterRotor = new THREE.Group();
    helicopterRotor.position.y = 0.6;
    addBox(helicopterRotor, 0.12, 0.035, 2.8, 0xf8fafc, 0, 0, 0, { roughness: 0.38, metalness: 0.25 });
    addBox(helicopterRotor, 0.12, 0.035, 2.8, 0xf8fafc, 0, 0, 0, { roughness: 0.38, metalness: 0.25, ry: Math.PI / 2 });
    helicopter.add(helicopterRotor);
    hqGroup.add(helicopter);

    cargoDrone = new THREE.Group();
    const droneBody = new THREE.Mesh(new THREE.BoxGeometry(0.78, 0.28, 0.58), new THREE.MeshStandardMaterial({ color: 0x1e293b, roughness: 0.38, metalness: 0.48 }));
    cargoDrone.add(droneBody);
    addBox(cargoDrone, 0.42, 0.35, 0.42, 0xfbbf24, 0, -0.28, -0.08, { metalness: 0.48 });
    cargoDrone.userData.rotors = [];
    [[-0.72, -0.62], [0.72, -0.62], [-0.72, 0.62], [0.72, 0.62]].forEach(([x, z]) => {
      const arm = new THREE.Mesh(new THREE.BoxGeometry(0.82, 0.06, 0.08), new THREE.MeshStandardMaterial({ color: 0x64748b, metalness: 0.62 }));
      arm.position.set(x * 0.5, 0.04, z * 0.5);
      cargoDrone.add(arm);
      const rotor = new THREE.Group();
      rotor.position.set(x, 0.12, z);
      addBox(rotor, 0.88, 0.025, 0.08, 0x94a3b8, 0, 0, 0, { metalness: 0.62 });
      cargoDrone.add(rotor);
      cargoDrone.userData.rotors.push(rotor);
    });
    cargoDrone.position.set(-30, 12.5, -12.7);
    cargoDrone.visible = false;
    scene.add(cargoDrone);

    setBuildingLevel(1);
    return { suiteX, suiteZ };
  }

  buildBuildingArchitecture();
  buildCeoSkySuite();
  applyDayNight(currentDarkMode);

  // ─────────────────────────────────────────────────────────────
  //  6. ALL INTERIOR PROPS (L1 & L2 ZONES)
  // ─────────────────────────────────────────────────────────────
  const serverLeds = [];
  const dataPipeOrbs = [];
  let reactorTurbine = null;
  let vaultWheel = null;
  let securityBoomArm = null;
  let securityLedMat = null;
  let qaHammerPivot = null;
  let bugBeaconMat = null;
  let bugBeaconLight = null;
  let apiDishPivot = null;
  const apiSignalRings = [];
  let cssEaselCtx = null;
  let cssEaselTex = null;
  let bugScreenCtx = null;
  let bugScreenTex = null;
  const steamPuffs = [];
  const floatingCubes = [];

  function drawCssEasel(ctx, w, h, activeT) {
    ctx.fillStyle = '#fffaf2';
    ctx.fillRect(0, 0, w, h);
    ctx.fillStyle = '#ec4899';
    ctx.fillRect(16, 16, w - 32, 34);
    ctx.fillStyle = '#f97316';
    ctx.fillRect(16, 62, 120, 90);
    ctx.fillStyle = '#38bdf8';
    ctx.fillRect(148, 62, 130, 90);
    ctx.fillStyle = '#10b981';
    ctx.fillRect(16, 164, 262, 48);
    if (activeT > 0) {
      ctx.strokeStyle = 'rgba(236, 72, 153, 0.85)';
      ctx.lineWidth = 5;
      ctx.beginPath();
      ctx.arc(60 + ((activeT * 80) % 180), 110 + Math.sin(activeT * 4) * 40, 14, 0, Math.PI * 2);
      ctx.stroke();
    }
  }

  function drawBugScreen(ctx, w, h, alertOn, t) {
    ctx.fillStyle = alertOn ? '#2c0a10' : '#0f172a';
    ctx.fillRect(0, 0, w, h);
    ctx.fillStyle = alertOn ? '#f43f5e' : '#22c55e';
    ctx.font = 'bold 20px monospace';
    ctx.fillText(alertOn ? '🔥 LOG ERROR ACTIVE' : '✓ LARAVEL.LOG CLEAN', 14, 30);
    ctx.strokeStyle = alertOn ? '#fde047' : '#38bdf8';
    ctx.lineWidth = 3;
    ctx.beginPath();
    for (let x = 14; x < w - 14; x += 8) {
      const y = 84 + Math.sin(x * 0.07 + t * (alertOn ? 10 : 2)) * (alertOn ? 24 : 8);
      if (x === 14) ctx.moveTo(x, y); else ctx.lineTo(x, y);
    }
    ctx.stroke();
  }

  function buildAllZoneInteriors() {
    setBuildingLevel(1);
    const addStandingDesk = (x, y, z, accent) => {
      const desk = new THREE.Group();
      desk.position.set(x, y, z);
      [-0.95, 0.95].forEach(dx => {
        addBox(desk, 0.08, 0.84, 0.08, 0x111827, dx, 0.42, -0.18, { metalness: 0.82, roughness: 0.22 });
        addBox(desk, 0.08, 0.84, 0.08, 0x111827, dx, 0.42, 0.58, { metalness: 0.82, roughness: 0.22 });
      });
      addBox(desk, 2.2, 0.12, 1.0, 0x78583f, 0, 0.88, 0.2, { roughness: 0.3, metalness: 0.1 });
      addBox(desk, 2.12, 0.035, 0.05, accent, 0, 0.8, 0.72, { emissive: accent, emissiveIntensity: 0.55 });
      [-0.48, 0.48].forEach((mx, i) => {
        addBox(desk, 0.82, 0.52, 0.055, 0x0b1220, mx, 1.25, -0.19, { emissive: accent, emissiveIntensity: 0.28, rz: i ? 0.03 : -0.03 });
        addBox(desk, 0.65, 0.02, 0.015, accent, mx, 1.18, -0.15, { emissive: accent, emissiveIntensity: 0.8 });
      });
      addBox(desk, 0.08, 0.2, 0.08, 0x94a3b8, 0, 1.02, -0.19, { metalness: 0.8 });
      const chair = new THREE.Group();
      chair.position.set(0, 0, 1.32);
      addBox(chair, 0.68, 0.12, 0.62, 0x111827, 0, 0.56, 0, { roughness: 0.35 });
      addBox(chair, 0.64, 0.88, 0.14, 0x1f2937, 0, 1.04, -0.23, { roughness: 0.32 });
      addBox(chair, 0.5, 0.12, 0.08, accent, 0, 1.4, -0.22, { emissive: accent, emissiveIntensity: 0.3 });
      [-0.42, 0.42].forEach(dx => addBox(chair, 0.08, 0.28, 0.34, 0x374151, dx, 0.7, -0.02, { metalness: 0.65 }));
      addBox(chair, 0.08, 0.48, 0.08, 0x94a3b8, 0, 0.28, 0, { metalness: 0.85 });
      desk.add(chair);
      hqGroup.add(desk);
    };
    const addPlanter = (x, y, z, leafColor = 0x22c55e) => {
      addBox(hqGroup, 0.46, 0.42, 0.46, 0x1f2937, x, y + 0.21, z, { roughness: 0.35, metalness: 0.24 });
      addBox(hqGroup, 0.5, 0.055, 0.5, 0xc08457, x, y + 0.44, z, { roughness: 0.38, metalness: 0.15 });
      const plant = new THREE.Group();
      plant.position.set(x, y + 0.48, z);
      addBox(plant, 0.07, 0.68, 0.07, 0x5b4636, 0, 0.34, 0);
      [[-0.18, 0.46, 0], [0.18, 0.54, 0.04], [0, 0.68, -0.16], [0, 0.76, 0.16]].forEach(([lx, ly, lz], index) => {
        addBox(plant, 0.16, 0.36, 0.12, leafColor, lx, ly, lz, { ry: index * 0.7, rz: index % 2 ? 0.36 : -0.3, roughness: 0.48 });
      });
      hqGroup.add(plant);
    };

    // ═══════════════════════════════════════════════════════════
    //  L1 SAYAP KIRI: ZONA ISTIRAHAT & ASRAMA (8 KASUR TINGKAT)
    // ═══════════════════════════════════════════════════════════
    const bunkColors = [
      0xf97316, 0xec4899, 0x0ea5e9, 0xfb7185,
      0x3b82f6, 0x06b6d4, 0x6366f1, 0x10b981,
    ];
    const buildBunkBed = (bx, bz, rotY, lowerCol, upperCol) => {
      const bg = new THREE.Group();
      bg.position.set(bx, 0, bz);
      bg.rotation.y = rotY;
      // 4 corner wooden posts
      [[-0.56, -0.90], [0.56, -0.90], [-0.56, 0.90], [0.56, 0.90]].forEach(([px, pz]) => {
        addBox(bg, 0.1, 2.25, 0.1, 0x6b4423, px, 1.125, pz);
      });
      // Lower & Upper bunks
      [0.34, 1.56].forEach((by, lvl) => {
        const col = lvl === 0 ? lowerCol : upperCol;
        addBox(bg, 1.12, 0.1, 1.82, 0x8d5b34, 0, by, 0);
        addBox(bg, 1.0, 0.16, 1.68, 0xf8fafc, 0, by + 0.12, 0.02);
        addBox(bg, 1.02, 0.10, 1.05, col, 0, by + 0.18, 0.3);
        addBox(bg, 0.68, 0.10, 0.34, 0xffffff, 0, by + 0.22, -0.60);
        addBox(bg, 0.82, 0.045, 0.05, 0xffc777, 0, by + 0.2, 0.86, { emissive: 0xffa94d, emissiveIntensity: 0.85 });
      });
      // Ladder rails on side
      addBox(bg, 0.05, 1.65, 0.05, 0xd97706, 0.58, 0.95, -0.35);
      addBox(bg, 0.05, 1.65, 0.05, 0xd97706, 0.58, 0.95,  0.05);
      hqGroup.add(bg);
    };

    // 4 Bunk beds along West Wall (X = -13.2, Z = -2.0, 0.4, 2.8, 5.2)
    [-2.0, 0.4, 2.8, 5.2].forEach((bz, i) => {
      buildBunkBed(-13.2, bz, Math.PI / 2, bunkColors[i], bunkColors[(i + 4) % 8]);
      blockRect(navL1, -14.25, -12.15, bz - 0.62, bz + 0.62);
    });
    // 4 Bunk beds along South-Left Wall (Z = 10.2, X = -13.0, -10.6, -8.2, -5.8)
    [-13.0, -10.6, -8.2, -5.8].forEach((bx, i) => {
      buildBunkBed(bx, 10.2, Math.PI, bunkColors[(i + 2) % 8], bunkColors[(i + 5) % 8]);
      blockRect(navL1, bx - 0.62, bx + 0.62, 9.15, 11.25);
    });

    // Cozy Woven Rug + Sofa + Coffee Table (rug bottom >= 0.10 -> 0.05 above floorL1 at 0.05)
    addBox(hqGroup, 3.6, 0.04, 2.6, 0xe76f51, -8.0, 0.12, 5.6);
    addBox(hqGroup, 2.4, 0.42, 0.90, 0x3b6e8c, -8.0, 0.21, 6.6);
    addBox(hqGroup, 2.4, 0.52, 0.22, 0x2c5770, -8.0, 0.58, 6.95);
    addBox(hqGroup, 0.92, 0.42, 0.90, 0x315e78, -9.2, 0.21, 5.85);
    addBox(hqGroup, 0.92, 0.52, 0.22, 0x2c5770, -9.58, 0.58, 5.85);
    addBox(hqGroup, 2.2, 0.045, 0.05, 0xffc777, -8.0, 0.15, 7.08, { emissive: 0xffa94d, emissiveIntensity: 0.8 });
    blockRect(navL1, -9.3, -6.7, 6.1, 7.15);
    addBox(hqGroup, 1.3, 0.34, 0.72, 0x6b4b35, -8.0, 0.17, 5.15);
    blockRect(navL1, -8.7, -7.3, 4.75, 5.55);

    // Mini Billiard / Pingpong Table
    const pingG = new THREE.Group();
    pingG.position.set(-7.6, 0, 1.0);
    addBox(pingG, 2.2, 0.14, 1.35, 0x15803d, 0, 0.76, 0);
    addBox(pingG, 2.34, 0.2, 1.48, 0x5c3c22, 0, 0.72, 0);
    [[-0.95, -0.55], [0.95, -0.55], [-0.95, 0.55], [0.95, 0.55]].forEach(([lx, lz]) => {
      addBox(pingG, 0.1, 0.68, 0.1, 0x3e2723, lx, 0.34, lz);
    });
    // Net + pingpong paddles
    addBox(pingG, 0.04, 0.18, 1.35, 0xf8fafc, 0, 0.92, 0);
    addBox(pingG, 0.22, 0.03, 0.22, 0xef4444, -0.55, 0.85, 0.2);
    addBox(pingG, 0.22, 0.03, 0.22, 0x3b82f6,  0.55, 0.85, -0.2);
    hqGroup.add(pingG);
    blockRect(navL1, -8.85, -6.35, 0.25, 1.75);

    // Coffee Machine Counter + Water Dispenser
    const barG = new THREE.Group();
    barG.position.set(-6.3, 0, -2.8);
    addBox(barG, 1.9, 0.85, 0.85, 0x4b3629, 0, 0.425, 0);
    addBox(barG, 2.0, 0.08, 0.95, 0xf5ebe0, 0, 0.89, 0);
    addBox(barG, 0.56, 0.58, 0.44, 0x1e293b, -0.42, 1.22, 0, { metalness: 0.55 });
    addBox(barG, 0.32, 0.16, 0.04, 0x38bdf8, -0.42, 1.32, 0.24, { emissive: 0x0ea5e9, emissiveIntensity: 0.7 });
    addBox(barG, 0.18, 0.16, 0.2, 0xcbd5e1, -0.42, 1.02, 0.12, { metalness: 0.8 });
    addBox(barG, 0.28, 0.07, 0.32, 0x111827, -0.42, 1.55, -0.02, { metalness: 0.72 });
    addBox(barG, 0.12, 0.16, 0.14, 0xfbbf24, 0.25, 0.99, -0.22, { emissive: 0xf59e0b, emissiveIntensity: 0.3 });
    // Water Dispenser + Blue Gallon
    addBox(barG, 0.48, 1.05, 0.48, 0xf8fafc, 1.35, 0.525, 0);
    const gallon = new THREE.Mesh(
      new THREE.CylinderGeometry(0.21, 0.21, 0.52, 12),
      new THREE.MeshPhysicalMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.72, roughness: 0.15 })
    );
    gallon.position.set(1.35, 1.30, 0);
    barG.add(gallon);
    hqGroup.add(barG);
    blockRect(navL1, -7.35, -4.65, -3.35, -2.25);

    for (let i = 0; i < 4; i++) {
      const puff = new THREE.Mesh(
        new THREE.SphereGeometry(0.08, 8, 8),
        new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.45 })
      );
      puff.position.set(-6.72, 1.62 + i * 0.2, -2.8);
      hqGroup.add(puff);
      steamPuffs.push({ mesh: puff, offset: i * 0.65 });
    }

    addStandingDesk(5.8, 0, 2.0, 0x22d3ee);
    addStandingDesk(9.4, 0, 5.0, 0x34d399);
    addPlanter(-4.3, 0, 9.8, 0x34d399);
    addPlanter(14.1, 0, -4.2, 0x22d3ee);
    addBox(hqGroup, 30.0, 0.08, 0.08, 0xffbf69, 0, 0.14, 11.84, { emissive: 0xffa94d, emissiveIntensity: 1.3 });
    addBox(hqGroup, 0.08, 0.08, 23.2, 0xffbf69, 14.84, 0.14, 0, { emissive: 0xffa94d, emissiveIntensity: 1.3 });
    addBox(hqGroup, 0.08, 0.08, 23.2, 0x22d3ee, -14.84, 0.14, 0, { emissive: 0x06b6d4, emissiveIntensity: 1.2 });

    // ═══════════════════════════════════════════════════════════
    //  L1 SAYAP TENGAH: MENARA KONTROL, KEAMANAN & GENERATOR
    // ═══════════════════════════════════════════════════════════
    // Mission Board Besar (System Architect)
    const mbG = new THREE.Group();
    mbG.position.set(0.0, 0, -3.3);
    addBox(mbG, 0.1, 1.9, 0.1, 0x5d4037, -1.65, 0.95, 0);
    addBox(mbG, 0.1, 1.9, 0.1, 0x5d4037,  1.65, 0.95, 0);
    addBox(mbG, 3.5, 1.75, 0.14, 0x7c5434, 0, 1.55, 0);
    const { texture: mbTex } = makeCanvasTexture(640, 320, (ctx, w, h) => {
      ctx.fillStyle = '#fefce8';
      ctx.fillRect(0, 0, w, h);
      ctx.fillStyle = '#1e293b';
      ctx.font = 'bold 24px sans-serif';
      ctx.fillText('SYSTEM ARCHITECTURE • MISSION BOARD', 28, 38);
      const boxes = [
        [36, 86, 'Routes', '#ddd6fe', '#5b21b6'],
        [240, 86, 'Middleware', '#fee2e2', '#991b1b'],
        [444, 86, 'Controllers', '#dbeafe', '#1e40af'],
        [140, 204, 'UI Studio (L2)', '#ffedd5', '#9a3412'],
        [350, 204, 'DB Vault', '#d1fae5', '#065f46'],
      ];
      ctx.strokeStyle = '#64748b'; ctx.lineWidth = 4;
      ctx.beginPath();
      ctx.moveTo(180, 118); ctx.lineTo(240, 118);
      ctx.moveTo(390, 118); ctx.lineTo(444, 118);
      ctx.moveTo(515, 148); ctx.lineTo(425, 204);
      ctx.moveTo(515, 148); ctx.lineTo(220, 204);
      ctx.stroke();
      boxes.forEach(([x, y, txt, bg, fg]) => {
        ctx.fillStyle = bg; ctx.fillRect(x, y, 150, 62);
        ctx.strokeStyle = fg; ctx.lineWidth = 3; ctx.strokeRect(x, y, 150, 62);
        ctx.fillStyle = fg; ctx.font = 'bold 17px sans-serif'; ctx.fillText(txt, x + 14, y + 36);
      });
    });
    const mbFace = new THREE.Mesh(new THREE.PlaneGeometry(3.2, 1.52), new THREE.MeshBasicMaterial({ map: mbTex }));
    mbFace.position.set(0, 1.55, 0.08);
    mbG.add(mbFace);
    [[-1.1, 2.08, 0xfef08a], [-0.7, 2.1, 0xf9a8d4], [1.1, 2.05, 0x93c5fd]].forEach(([sx, sy, sc]) => {
      addBox(mbG, 0.24, 0.24, 0.03, sc, sx, sy, 0.1);
    });
    hqGroup.add(mbG);
    blockRect(navL1, -1.85, 1.85, -3.65, -2.95);

    // Panel Listrik & Generator Utama (DevOps Manager)
    const genG = new THREE.Group();
    genG.position.set(-3.4, 0, 1.8);
    addBox(genG, 1.0, 2.2, 1.8, 0x334155, 0, 1.1, 0, { metalness: 0.5 });
    addBox(genG, 0.12, 0.5, 0.7, 0xf59e0b, 0.52, 1.55, -0.35, { emissive: 0xd97706, emissiveIntensity: 0.4 });
    addBox(genG, 0.12, 0.5, 0.7, 0x22c55e, 0.52, 1.55,  0.42, { emissive: 0x16a34a, emissiveIntensity: 0.5 });
    addBox(genG, 0.25, 0.08, 0.08, 0xef4444, 0.60, 0.92, 0.2, { rz: 0.4 });
    hqGroup.add(genG);
    blockRect(navL1, -4.0, -2.75, 0.85, 2.75);

    // Pos Gerbang Keamanan (Security Guard)
    addBox(hqGroup, 2.1, 0.92, 1.05, 0x334155, 0.2, 0.46, 6.2);
    addBox(hqGroup, 0.65, 0.44, 0.08, 0x38bdf8, -0.25, 1.15, 6.15, { emissive: 0x0284c7, emissiveIntensity: 0.5 });
    addBox(hqGroup, 0.65, 0.44, 0.08, 0x22c55e,  0.65, 1.15, 6.15, { emissive: 0x16a34a, emissiveIntensity: 0.5 });
    blockRect(navL1, -0.95, 1.35, 5.65, 6.75);

    // Boom gate + 3D Golden Padlock
    addBox(hqGroup, 0.36, 1.0, 0.36, 0xeab308, -2.6, 0.5, 5.6);
    const boomPivot = new THREE.Group();
    boomPivot.position.set(-2.45, 0.9, 5.6);
    for (let s = 0; s < 4; s++) {
      addBox(boomPivot, 0.38, 0.1, 0.1, s % 2 === 0 ? 0xef4444 : 0xffffff, 0.2 + s * 0.38, 0, 0);
    }
    hqGroup.add(boomPivot);
    securityBoomArm = boomPivot;
    blockRect(navL1, -2.9, -0.8, 5.35, 5.85);

    const lockG = new THREE.Group();
    lockG.position.set(2.3, 0, 7.6);
    addBox(lockG, 0.85, 0.85, 0.85, 0x1e293b, 0, 0.425, 0);
    addBox(lockG, 0.62, 0.58, 0.30, 0xfbbf24, 0, 1.15, 0, { metalness: 0.6 });
    const shackle = new THREE.Mesh(
      new THREE.TorusGeometry(0.21, 0.05, 8, 16, Math.PI),
      new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.8 })
    );
    shackle.position.set(0, 1.44, 0);
    lockG.add(shackle);
    securityLedMat = new THREE.MeshBasicMaterial({ color: 0x22c55e });
    const lockLed = new THREE.Mesh(new THREE.SphereGeometry(0.08, 8, 8), securityLedMat);
    lockLed.position.set(0, 1.15, 0.18);
    lockG.add(lockLed);
    hqGroup.add(lockG);
    blockRect(navL1, 1.8, 2.8, 7.1, 8.1);

    // ═══════════════════════════════════════════════════════════
    //  L1 SAYAP KANAN: RUANG REAKTOR BACKEND & BRANKAS DATA
    // ═══════════════════════════════════════════════════════════
    // Server Racks with blinking LEDs along East wall
    [-2.5, -0.2, 2.1].forEach((rz, idx) => {
      const rg = new THREE.Group();
      rg.position.set(13.3, 0, rz);
      addBox(rg, 1.15, 2.75, 1.3, 0x1e293b, 0, 1.375, 0, { metalness: 0.45 });
      for (let row = 0; row < 6; row++) {
        const col = row % 2 === 0 ? 0x38bdf8 : 0x34d399;
        const mat = new THREE.MeshBasicMaterial({ color: col });
        const led = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.08, 0.14), mat);
        led.position.set(-0.6, 0.55 + row * 0.34, -0.35 + (row % 3) * 0.32);
        rg.add(led);
        serverLeds.push({ mat, base: col, phase: idx * 1.5 + row * 0.6 });
      }
      hqGroup.add(rg);
      blockRect(navL1, 12.6, 14.1, rz - 0.75, rz + 0.75);
    });

    // Mechanical Engine Reactor (Backend Engineer)
    const engG = new THREE.Group();
    engG.position.set(11.3, 0, -1.6);
    addBox(engG, 1.1, 1.9, 1.3, 0x334155, 0, 0.95, 0, { metalness: 0.5 });
    const fanG = new THREE.Group();
    fanG.position.set(-0.58, 1.0, 0);
    for (let b = 0; b < 3; b++) {
      const blade = new THREE.Mesh(
        new THREE.BoxGeometry(0.05, 0.62, 0.11),
        new THREE.MeshStandardMaterial({ color: 0x38bdf8, emissive: 0x0284c7, emissiveIntensity: 0.5 })
      );
      blade.rotation.x = (b * Math.PI) / 3;
      fanG.add(blade);
    }
    engG.add(fanG);
    reactorTurbine = fanG;
    hqGroup.add(engG);
    blockRect(navL1, 10.65, 12.0, -2.35, -0.85);

    // Transparent Data Pipes + Flowing Data Orbs (Model Specialist)
    const pipeBase = new THREE.Group();
    pipeBase.position.set(11.3, 0, 1.7);
    addBox(pipeBase, 1.1, 0.55, 1.4, 0x1e293b, 0, 0.275, 0);
    const glassTubeMat = new THREE.MeshPhysicalMaterial({ color: 0x67e8f9, transparent: true, opacity: 0.42, roughness: 0.1 });
    [-0.35, 0.35].forEach((pz, idx) => {
      const tube = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.18, 1.85, 12), glassTubeMat);
      tube.position.set(0, 1.45, pz);
      pipeBase.add(tube);
      const orb = new THREE.Mesh(new THREE.SphereGeometry(0.11, 10, 10), new THREE.MeshBasicMaterial({ color: 0x06b6d4 }));
      orb.position.set(0, 0.9, pz);
      pipeBase.add(orb);
      dataPipeOrbs.push({ mesh: orb, offset: idx * 0.5 });
    });
    hqGroup.add(pipeBase);
    blockRect(navL1, 10.65, 12.0, 0.9, 2.5);

    // Steel Vault Safe + Archive Racks + Glowing Data Cubes
    const vaultG = new THREE.Group();
    vaultG.position.set(12.6, 0, 9.6);
    addBox(vaultG, 1.9, 2.25, 1.3, 0x475569, 0, 1.125, 0, { metalness: 0.65 });
    const wG = new THREE.Group();
    wG.position.set(0, 1.15, -0.7);
    const wRing = new THREE.Mesh(new THREE.TorusGeometry(0.32, 0.05, 8, 20), new THREE.MeshStandardMaterial({ color: 0xfbbf24, metalness: 0.8 }));
    wG.add(wRing);
    for (let s = 0; s < 3; s++) {
      const sp = new THREE.Mesh(new THREE.BoxGeometry(0.58, 0.05, 0.05), new THREE.MeshStandardMaterial({ color: 0xfbbf24, metalness: 0.8 }));
      sp.rotation.z = (s * Math.PI) / 3;
      wG.add(sp);
    }
    vaultG.add(wG);
    vaultWheel = wG;
    hqGroup.add(vaultG);
    blockRect(navL1, 11.5, 13.7, 8.8, 10.4);

    // Archive Cabinet (Migration Builder)
    addBox(hqGroup, 1.8, 1.9, 1.0, 0x334155, 8.6, 0.95, 9.8, { metalness: 0.45 });
    [0.5, 1.0, 1.5].forEach(dy => {
      addBox(hqGroup, 1.45, 0.34, 0.06, 0x64748b, 8.6, dy, 9.28);
      addBox(hqGroup, 0.32, 0.06, 0.06, 0x10b981, 8.6, dy, 9.22, { emissive: 0x10b981, emissiveIntensity: 0.6 });
    });
    blockRect(navL1, 7.55, 9.65, 9.2, 10.4);

    // Glowing Data Cubes (Storage Keeper)
    const { texture: dataTex } = makeCanvasTexture(128, 128, (ctx, w, h) => {
      ctx.fillStyle = '#065f46'; ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#34d399'; ctx.lineWidth = 6; ctx.strokeRect(6, 6, w - 12, h - 12);
      ctx.fillStyle = '#ecfdf5'; ctx.font = 'bold 28px monospace';
      ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
      ctx.fillText('DATA', w / 2, h / 2);
    });
    const cubeMat = new THREE.MeshStandardMaterial({ map: dataTex, emissive: 0x059669, emissiveIntensity: 0.3 });
    [[13.4, 0.35, 6.2], [13.4, 1.02, 6.2], [13.4, 0.35, 7.1]].forEach(([cx, cy, cz], idx) => {
      const cb = new THREE.Mesh(new THREE.BoxGeometry(0.66, 0.66, 0.66), cubeMat);
      cb.position.set(cx, cy, cz);
      cb.castShadow = true;
      hqGroup.add(cb);
      floatingCubes.push({ mesh: cb, baseY: cy, phase: idx });
    });
    blockRect(navL1, 12.9, 13.9, 5.7, 7.6);

    // ═══════════════════════════════════════════════════════════
    //  L2 MEZZANINE SAYAP KIRI: STUDIO KREATIF & GALERI
    // ═══════════════════════════════════════════════════════════
    setBuildingLevel(2);
    // Wireframe Maquette Table (UI Architect)
    const wfG = new THREE.Group();
    wfG.position.set(-12.5, MEZZ_Y, -7.2);
    addBox(wfG, 1.3, 0.85, 2.0, 0xe8c79d, 0, 0.425, 0);
    addBox(wfG, 0.8, 0.08, 1.2, 0xffffff, 0, 0.88, 0);
    addBox(wfG, 0.3, 0.14, 0.3, 0xf97316, -0.15, 0.96, -0.25, { emissive: 0xf97316, emissiveIntensity: 0.25 });
    addBox(wfG, 0.3, 0.22, 0.4, 0x38bdf8,  0.15, 1.00,  0.22);
    hqGroup.add(wfG);
    blockRect(navL2, -13.25, -11.75, -8.3, -6.1);

    // Gallery Framed Art Wall (Media Curator)
    [-10.8, -9.2].forEach((gz, i) => {
      addBox(hqGroup, 0.1, 1.3, 1.2, 0x5c3c22, -14.7, MEZZ_Y + 1.85, gz);
      addBox(hqGroup, 0.04, 1.0, 0.95, i === 0 ? 0xfb7185 : 0x38bdf8, -14.62, MEZZ_Y + 1.85, gz);
    });
    addBox(hqGroup, 0.9, 0.85, 1.4, 0xfdf2f8, -13.9, MEZZ_Y + 0.425, -10.0);
    blockRect(navL2, -14.45, -13.35, -10.8, -9.2);

    // Large Painting Easel & Palette Board (CSS Artist)
    const easelG = new THREE.Group();
    easelG.position.set(-7.4, MEZZ_Y, -9.8);
    addBox(easelG, 0.1, 2.1, 0.1, 0x8d5b34, -0.65, 1.0, -0.1, { rx: 0.1 });
    addBox(easelG, 0.1, 2.1, 0.1, 0x8d5b34,  0.65, 1.0, -0.1, { rx: 0.1 });
    const { ctx: cCtx, texture: cTex } = makeCanvasTexture(300, 220, (ctx, w, h) => drawCssEasel(ctx, w, h, 0));
    cssEaselCtx = cCtx; cssEaselTex = cTex;
    const cBoard = new THREE.Mesh(
      new THREE.BoxGeometry(1.7, 1.2, 0.08),
      [
        new THREE.MeshStandardMaterial({ color: 0xfef3c7 }), new THREE.MeshStandardMaterial({ color: 0xfef3c7 }),
        new THREE.MeshStandardMaterial({ color: 0xfef3c7 }), new THREE.MeshStandardMaterial({ color: 0xfef3c7 }),
        new THREE.MeshBasicMaterial({ map: cTex }), new THREE.MeshStandardMaterial({ color: 0xe7d3b3 }),
      ]
    );
    cBoard.position.set(0, 1.45, 0.06);
    easelG.add(cBoard);
    hqGroup.add(easelG);
    blockRect(navL2, -8.4, -6.4, -10.4, -9.2);

    // Interactive Cable Control Panel (Frontend Dev)
    const cabG = new THREE.Group();
    cabG.position.set(-3.2, MEZZ_Y, -9.8);
    addBox(cabG, 2.0, 1.5, 0.9, 0x1e293b, 0, 0.75, 0);
    addBox(cabG, 1.7, 0.65, 0.06, 0x0ea5e9, 0, 1.25, 0.46, { emissive: 0x0284c7, emissiveIntensity: 0.65 });
    [-0.5, 0, 0.5].forEach((cx, i) => {
      addBox(cabG, 0.12, 0.45, 0.08, [0xf97316, 0x22c55e, 0xeab308][i], cx, 0.65, 0.47);
    });
    hqGroup.add(cabG);
    blockRect(navL2, -4.3, -2.1, -10.35, -9.25);

    // ═══════════════════════════════════════════════════════════
    //  L2 MEZZANINE SAYAP KANAN: LAB QA, PEMADAM, PERPUSTAKAAN, ANTENA
    // ═══════════════════════════════════════════════════════════
    // QA Rubber Mallet Stress-Test Bench (QA Tester)
    const qaG = new THREE.Group();
    qaG.position.set(2.2, MEZZ_Y, -9.7);
    addBox(qaG, 1.8, 0.88, 1.0, 0x334155, 0, 0.44, 0);
    addBox(qaG, 0.7, 0.14, 0.7, 0xfacc15, 0, 0.94, 0.05);
    const malletG = new THREE.Group();
    malletG.position.set(0.35, 1.15, 0.05);
    addBox(malletG, 0.07, 0.45, 0.07, 0x92400e, -0.18, 0, 0, { rz: Math.PI / 2 });
    addBox(malletG, 0.18, 0.28, 0.18, 0xeab308, -0.4, 0, 0);
    qaG.add(malletG);
    qaHammerPivot = malletG;
    hqGroup.add(qaG);
    blockRect(navL2, 1.2, 3.2, -10.3, -9.1);

    // Emergency Fire Station & Log Monitor (Bug Hunter)
    const bugG = new THREE.Group();
    bugG.position.set(6.4, MEZZ_Y, -9.8);
    addBox(bugG, 1.9, 1.1, 0.9, 0x27272a, 0, 0.55, 0);
    const { ctx: bCtx, texture: bTex } = makeCanvasTexture(320, 170, (ctx, w, h) => drawBugScreen(ctx, w, h, false, 0));
    bugScreenCtx = bCtx; bugScreenTex = bTex;
    const bugMon = new THREE.Mesh(
      new THREE.BoxGeometry(1.55, 0.85, 0.08),
      [
        new THREE.MeshStandardMaterial({ color: 0x18181b }), new THREE.MeshStandardMaterial({ color: 0x18181b }),
        new THREE.MeshStandardMaterial({ color: 0x18181b }), new THREE.MeshStandardMaterial({ color: 0x18181b }),
        new THREE.MeshBasicMaterial({ map: bTex }), new THREE.MeshStandardMaterial({ color: 0x18181b }),
      ]
    );
    bugMon.position.set(0, 1.6, 0);
    bugG.add(bugMon);
    // Fire Extinguisher Cylinder on stand
    const extTank = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.16, 0.65, 12), new THREE.MeshStandardMaterial({ color: 0xdc2626 }));
    extTank.position.set(-0.7, 1.42, 0.2);
    bugG.add(extTank);
    bugBeaconMat = new THREE.MeshStandardMaterial({ color: 0x22c55e, emissive: 0x16a34a, emissiveIntensity: 0.4 });
    const bLamp = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.16, 0.24, 12), bugBeaconMat);
    bLamp.position.set(0.75, 1.22, 0.25);
    bugG.add(bLamp);
    bugBeaconLight = new THREE.PointLight(0xef4444, 0, 6);
    bugBeaconLight.position.set(0.75, 1.6, 0.3);
    bugG.add(bugBeaconLight);
    hqGroup.add(bugG);
    blockRect(navL2, 5.35, 7.45, -10.35, -9.25);

    // Mini Library & Vintage Typewriter Desk (Docs Writer)
    const libG = new THREE.Group();
    libG.position.set(9.8, MEZZ_Y, -9.8);
    // Bookshelf
    addBox(libG, 1.7, 2.2, 0.55, 0x6b4423, 0, 1.1, -0.8);
    [0.55, 1.1, 1.65].forEach((by, r) => {
      [0xef4444, 0x3b82f6, 0x10b981, 0xf59e0b, 0x8b5cf6].forEach((bc, c) => {
        addBox(libG, 0.18, 0.36, 0.36, bc, -0.56 + c * 0.28, by, -0.75);
      });
    });
    // Typewriter Desk
    addBox(libG, 1.45, 0.85, 0.85, 0x8d5b34, 0, 0.425, 0.2);
    addBox(libG, 0.55, 0.22, 0.45, 0x1e293b, 0, 0.96, 0.2);
    addBox(libG, 0.35, 0.25, 0.04, 0xffffff, 0, 1.15, 0.05, { rx: -0.25 });
    hqGroup.add(libG);
    blockRect(navL2, 8.85, 10.75, -10.9, -9.15);

    // Parabolic Satellite Antenna Balcony (API Integrator)
    const antG = new THREE.Group();
    antG.position.set(13.2, MEZZ_Y, -9.8);
    addBox(antG, 1.2, 1.0, 1.2, 0x334155, 0, 0.5, 0);
    const dishPivot = new THREE.Group();
    dishPivot.position.set(0, 1.45, 0);
    const dishBowl = new THREE.Mesh(
      new THREE.SphereGeometry(0.65, 14, 10, 0, Math.PI * 2, 0, Math.PI / 2.2),
      new THREE.MeshStandardMaterial({ color: 0xe2e8f0, metalness: 0.5, side: THREE.DoubleSide })
    );
    dishBowl.rotation.x = Math.PI * 0.72;
    dishPivot.add(dishBowl);
    addBox(dishPivot, 0.06, 0.55, 0.06, 0x6366f1, 0, 0.25, 0.25, { rx: 0.4, emissive: 0x6366f1, emissiveIntensity: 0.6 });
    antG.add(dishPivot);
    apiDishPivot = dishPivot;
    for (let r = 0; r < 2; r++) {
      const sRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.28 + r * 0.22, 0.03, 6, 16),
        new THREE.MeshBasicMaterial({ color: 0x818cf8, transparent: true, opacity: 0.65 })
      );
      sRing.position.set(0, 1.9 + r * 0.35, 0.4);
      antG.add(sRing);
      apiSignalRings.push({ mesh: sRing, offset: r * 0.5 });
    }
    hqGroup.add(antG);
    blockRect(navL2, 12.4, 14.0, -10.5, -9.1);
    addStandingDesk(-4.8, MEZZ_Y, -7.0, 0x22d3ee);
    addStandingDesk(8.7, MEZZ_Y, -7.0, 0x39d353);
    addPlanter(-13.7, MEZZ_Y, -5.8, 0x22d3ee);
    addPlanter(13.7, MEZZ_Y, -5.8, 0x39d353);
  }
  buildAllZoneInteriors();

  function buildOfficeMaintenanceWorkshop() {
    const workshop = new THREE.Group();
    scene.add(workshop);

    addBox(workshop, 9.5, 0.42, 10.8, 0x202938, 19.9, -0.22, 3.0, { roughness: 0.52, metalness: 0.3 });
    const hazardTexture = makeCanvasTexture(256, 256, (ctx, w, h) => {
      ctx.fillStyle = '#171a20';
      ctx.fillRect(0, 0, w, h);
      const tile = 32;
      for (let row = 0; row < h / tile; row++) {
        for (let col = 0; col < w / tile; col++) {
          ctx.fillStyle = (row + col) % 2 === 0 ? '#facc15' : '#171a20';
          ctx.fillRect(col * tile, row * tile, tile, tile);
        }
      }
      ctx.strokeStyle = 'rgba(255,255,255,0.2)';
      ctx.lineWidth = 2;
      ctx.strokeRect(1, 1, w - 2, h - 2);
    }).texture;
    const workshopFloor = new THREE.Mesh(
      new THREE.PlaneGeometry(9.2, 10.5),
      new THREE.MeshStandardMaterial({ map: hazardTexture, roughness: 0.62, metalness: 0.16 })
    );
    workshopFloor.rotation.x = -Math.PI / 2;
    workshopFloor.position.set(19.9, 0.05, 3.0);
    workshopFloor.receiveShadow = true;
    workshop.add(workshopFloor);

    const wallColor = 0x263244;
    addBox(workshop, 0.18, 2.9, 10.6, wallColor, 24.5, 1.45, 3.0, { roughness: 0.5, metalness: 0.2 });
    addBox(workshop, 9.2, 2.9, 0.18, wallColor, 19.9, 1.45, -2.25, { roughness: 0.5, metalness: 0.2 });
    addBox(workshop, 9.2, 2.9, 0.18, wallColor, 19.9, 1.45, 8.25, { roughness: 0.5, metalness: 0.2 });
    addBox(workshop, 0.18, 2.9, 3.5, wallColor, 15.3, 1.45, -0.5, { roughness: 0.5, metalness: 0.2 });
    addBox(workshop, 0.18, 2.9, 3.5, wallColor, 15.3, 1.45, 6.5, { roughness: 0.5, metalness: 0.2 });
    addBox(workshop, 0.12, 2.9, 0.12, 0xfbbf24, 15.3, 1.45, 1.25, { emissive: 0xf59e0b, emissiveIntensity: 0.35, metalness: 0.6 });
    addBox(workshop, 0.12, 2.9, 0.12, 0xfbbf24, 15.3, 1.45, 4.75, { emissive: 0xf59e0b, emissiveIntensity: 0.35, metalness: 0.6 });
    addBox(workshop, 0.12, 0.12, 3.5, 0xfacc15, 15.3, 2.84, 3.0, { emissive: 0xf59e0b, emissiveIntensity: 0.45, metalness: 0.6 });
    addBox(workshop, 0.1, 0.06, 3.0, 0xfacc15, 15.2, 0.1, 3.0, { emissive: 0xf59e0b, emissiveIntensity: 0.32 });
    addBox(workshop, 0.18, 0.12, 10.7, 0xfbbf24, 24.5, 2.96, 3.0, { emissive: 0xf59e0b, emissiveIntensity: 0.6 });

    const sign = makeCanvasTexture(1024, 192, (ctx, w, h) => {
      ctx.fillStyle = '#111827';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#facc15';
      ctx.lineWidth = 12;
      ctx.strokeRect(8, 8, w - 16, h - 16);
      ctx.fillStyle = '#fff7cc';
      ctx.font = '900 62px "Segoe UI", sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('FACILITY & 3D WORKSHOP', w / 2, h / 2);
    }).texture;
    const signMesh = new THREE.Mesh(
      new THREE.PlaneGeometry(5.2, 0.98),
      new THREE.MeshBasicMaterial({ map: sign, toneMapped: false })
    );
    signMesh.position.set(19.9, 2.25, 8.36);
    workshop.add(signMesh);

    const bench = new THREE.Group();
    bench.position.set(19.4, 0, 3.15);
    addBox(bench, 2.8, 0.16, 1.35, 0xa16207, 0, 0.94, 0, { roughness: 0.44, metalness: 0.14 });
    [-1.15, 1.15].forEach(x => [-0.48, 0.48].forEach(z => {
      addBox(bench, 0.12, 0.9, 0.12, 0x64748b, x, 0.45, z, { metalness: 0.75 });
    }));
    addBox(bench, 0.82, 0.38, 0.58, 0x1d4ed8, -0.72, 1.2, -0.12, { roughness: 0.42, metalness: 0.28 });
    addBox(bench, 0.88, 0.07, 0.62, 0xfacc15, -0.72, 1.42, -0.12, { emissive: 0xeab308, emissiveIntensity: 0.35, metalness: 0.25 });
    addBox(bench, 0.16, 0.22, 0.08, 0xcbd5e1, -0.72, 1.2, 0.2, { metalness: 0.75 });

    const blueprint = makeCanvasTexture(512, 384, (ctx, w, h) => {
      ctx.fillStyle = '#dbeafe';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#2563eb';
      ctx.lineWidth = 3;
      for (let x = 20; x < w; x += 32) {
        ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, h); ctx.stroke();
      }
      for (let y = 20; y < h; y += 32) {
        ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(w, y); ctx.stroke();
      }
      ctx.lineWidth = 8;
      ctx.strokeRect(64, 56, 240, 230);
      ctx.strokeRect(92, 82, 72, 76);
      ctx.strokeRect(194, 180, 84, 74);
      ctx.fillStyle = '#1e3a8a';
      ctx.font = 'bold 24px monospace';
      ctx.fillText('HQ / FLOOR PLAN', 24, 34);
    }).texture;
    const blueprintSheet = new THREE.Mesh(
      new THREE.PlaneGeometry(1.05, 0.78),
      new THREE.MeshBasicMaterial({ map: blueprint, side: THREE.DoubleSide })
    );
    blueprintSheet.rotation.x = -Math.PI / 2;
    blueprintSheet.rotation.z = -0.12;
    blueprintSheet.position.set(20.35, 1.03, 3.18);
    workshop.add(blueprintSheet);
    const blueprintRoll = new THREE.Mesh(
      new THREE.CylinderGeometry(0.13, 0.13, 0.82, 12),
      new THREE.MeshStandardMaterial({ color: 0xdbeafe, roughness: 0.8 })
    );
    blueprintRoll.rotation.z = Math.PI / 2;
    blueprintRoll.position.set(20.7, 1.1, 2.8);
    workshop.add(blueprintRoll);
    addBox(bench, 0.1, 0.18, 0.1, 0x2563eb, 0.7, 1.08, 0.42);

    const paintCan = new THREE.Mesh(
      new THREE.CylinderGeometry(0.25, 0.25, 0.54, 16),
      new THREE.MeshStandardMaterial({ color: 0xf8fafc, metalness: 0.42, roughness: 0.32 })
    );
    paintCan.position.set(22.5, 0.34, 2.1);
    workshop.add(paintCan);
    const paintBand = new THREE.Mesh(
      new THREE.CylinderGeometry(0.255, 0.255, 0.14, 16),
      new THREE.MeshStandardMaterial({ color: 0xf97316, roughness: 0.42 })
    );
    paintBand.position.set(22.5, 0.34, 2.1);
    workshop.add(paintBand);

    const ladder = new THREE.Group();
    ladder.position.set(22.4, 0, 5.1);
    addBox(ladder, 0.1, 2.5, 0.1, 0xfacc15, -0.34, 1.25, 0, { rz: -0.12, metalness: 0.42 });
    addBox(ladder, 0.1, 2.5, 0.1, 0xfacc15, 0.34, 1.25, 0, { rz: 0.12, metalness: 0.42 });
    for (let rung = 0; rung < 6; rung++) {
      addBox(ladder, 0.74, 0.07, 0.1, 0x94a3b8, 0, 0.32 + rung * 0.36, 0, { metalness: 0.72 });
    }
    workshop.add(ladder);

    const partsShelf = new THREE.Group();
    partsShelf.position.set(23.1, 0, 0.2);
    addBox(partsShelf, 1.4, 2.1, 0.68, 0x334155, 0, 1.05, 0, { metalness: 0.6 });
    [0.42, 1.05, 1.68].forEach(y => {
      addBox(partsShelf, 1.48, 0.07, 0.78, 0x94a3b8, 0, y, 0, { metalness: 0.72 });
    });
    [[0xffb020, -0.42], [0x38bdf8, 0.05], [0x22c55e, 0.44]].forEach(([color, x]) => {
      addBox(partsShelf, 0.34, 0.34, 0.46, color, x, 0.66, 0.02);
      addBox(partsShelf, 0.34, 0.34, 0.46, color, x, 1.31, 0.02);
    });
    workshop.add(partsShelf);

    const workshopLight = new THREE.PointLight(0xffc857, 3.2, 18);
    workshopLight.position.set(19.8, 2.65, 3.0);
    workshop.add(workshopLight);

    const uplinkRoom = new THREE.Group();
    scene.add(uplinkRoom);
    addBox(uplinkRoom, 9.2, 0.34, 7.0, 0x111f36, 19.9, -0.15, 12.0, { metalness: 0.55 });
    const uplinkFloor = new THREE.Mesh(
      new THREE.PlaneGeometry(9.0, 6.8),
      new THREE.MeshStandardMaterial({ color: 0x142b49, roughness: 0.35, metalness: 0.35 })
    );
    uplinkFloor.rotation.x = -Math.PI / 2;
    uplinkFloor.position.set(19.9, 0.10, 12.0);
    uplinkRoom.add(uplinkFloor);
    const uplinkGlass = new THREE.MeshPhysicalMaterial({
      color: 0x60a5fa, transparent: true, opacity: 0.22, roughness: 0.12, metalness: 0.2, depthWrite: false,
    });
    uplinkRoom.add(new THREE.Mesh(new THREE.BoxGeometry(9.0, 2.8, 0.08), uplinkGlass).translateX(19.9).translateY(1.5).translateZ(15.45));
    addBox(uplinkRoom, 0.08, 2.8, 2.1, 0x263244, 15.35, 1.5, 9.55, { metalness: 0.4 });
    addBox(uplinkRoom, 0.08, 2.8, 3.25, 0x263244, 15.35, 1.5, 13.825, { metalness: 0.4 });
    addBox(uplinkRoom, 0.08, 2.8, 7.0, 0x263244, 24.45, 1.5, 12.0, { metalness: 0.4 });
    addBox(uplinkRoom, 9.1, 2.8, 0.08, 0x263244, 19.9, 1.5, 8.55, { metalness: 0.4 });
    addBox(uplinkRoom, 9.1, 0.08, 0.12, 0x3b82f6, 19.9, 2.95, 8.55, { emissive: 0x2563eb, emissiveIntensity: 0.8 });

    for (let rackIndex = 0; rackIndex < 3; rackIndex++) {
      const rackX = 17.4 + rackIndex * 1.35;
      addBox(uplinkRoom, 0.92, 2.35, 0.78, 0x172554, rackX, 1.27, 14.35, { metalness: 0.65, roughness: 0.28 });
      addBox(uplinkRoom, 0.84, 2.18, 0.06, 0x0b1220, rackX, 1.28, 13.93, { metalness: 0.45 });
      for (let shelf = 0; shelf < 4; shelf++) {
        addBox(uplinkRoom, 0.68, 0.035, 0.08, 0x60a5fa, rackX, 0.52 + shelf * 0.48, 13.88, {
          emissive: 0x2563eb, emissiveIntensity: 1.2,
        });
      }
      gitServerLeds.push(addBox(uplinkRoom, 0.12, 0.12, 0.06, 0x38bdf8, rackX + 0.31, 2.15, 13.86, {
        emissive: 0x0ea5e9, emissiveIntensity: 1.4,
      }).material);
    }

    const { ctx: terminalCtx, texture: terminalTex } = makeCanvasTexture(512, 288, (ctx, w, h) => {
      ctx.fillStyle = '#071a2c';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#38bdf8';
      ctx.lineWidth = 8;
      ctx.strokeRect(8, 8, w - 16, h - 16);
      ctx.fillStyle = '#bfdbfe';
      ctx.font = 'bold 28px monospace';
      ctx.textAlign = 'left';
      ctx.fillText('GITHUB CLOUD UPLINK', 28, 54);
      ctx.fillStyle = '#38bdf8';
      ctx.font = '20px monospace';
      ctx.fillText('WAITING FOR COMMIT...', 28, 102);
    });
    gitTerminalCtx = terminalCtx;
    gitTerminalTex = terminalTex;
    addBox(uplinkRoom, 1.5, 1.05, 0.16, 0x0f172a, 16.8, 1.0, 10.0, { metalness: 0.65 });
    const terminalScreen = new THREE.Mesh(
      new THREE.PlaneGeometry(1.35, 0.82),
      new THREE.MeshBasicMaterial({ map: terminalTex })
    );
    terminalScreen.position.set(16.8, 1.04, 9.91);
    uplinkRoom.add(terminalScreen);
    addBox(uplinkRoom, 0.9, 0.12, 0.54, 0x2563eb, 16.8, 0.55, 10.2, { emissive: 0x1d4ed8, emissiveIntensity: 0.8 });

    const dishPivot = new THREE.Group();
    dishPivot.position.set(22.8, 2.55, 12.6);
    const uplinkDish = new THREE.Mesh(
      new THREE.SphereGeometry(0.82, 16, 12, 0, Math.PI * 2, 0, Math.PI / 2),
      new THREE.MeshStandardMaterial({ color: 0xdbeafe, metalness: 0.72, roughness: 0.24, side: THREE.DoubleSide })
    );
    uplinkDish.rotation.x = Math.PI * 0.7;
    dishPivot.add(uplinkDish);
    addBox(dishPivot, 0.08, 1.25, 0.08, 0x3b82f6, 0, -0.72, 0, { metalness: 0.65 });
    addBox(dishPivot, 0.06, 0.1, 1.0, 0x93c5fd, 0, 0.1, 0.25, { emissive: 0x60a5fa, emissiveIntensity: 0.8 });
    uplinkRoom.add(dishPivot);

    const cloud = new THREE.Group();
    cloud.position.set(21.3, 8.4, 13.1);
    [
      [0, 0, 0, 0.82], [-0.62, -0.12, 0, 0.58], [0.58, -0.1, 0, 0.62], [-0.26, 0.3, 0, 0.58], [0.3, 0.32, 0, 0.56],
    ].forEach(([x, y, z, radius]) => {
      const puff = new THREE.Mesh(
        new THREE.SphereGeometry(radius, 14, 12),
        new THREE.MeshStandardMaterial({ color: 0xdbeafe, emissive: 0x2563eb, emissiveIntensity: 0.32, transparent: true, opacity: 0.92 })
      );
      puff.position.set(x, y, z);
      cloud.add(puff);
    });
    uplinkRoom.add(cloud);
    gitUplinkBeam = new THREE.Mesh(
      new THREE.CylinderGeometry(0.1, 0.24, 5.7, 12, 1, true),
      new THREE.MeshBasicMaterial({ color: 0x38bdf8, transparent: true, opacity: 0.48, depthWrite: false })
    );
    gitUplinkBeam.position.set(21.3, 5.35, 13.1);
    gitUplinkBeam.visible = false;
    uplinkRoom.add(gitUplinkBeam);

    const uplinkSign = makeCanvasTexture(1024, 192, (ctx, w, h) => {
      ctx.fillStyle = '#071a2c';
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = '#60a5fa';
      ctx.lineWidth = 12;
      ctx.strokeRect(8, 8, w - 16, h - 16);
      ctx.fillStyle = '#eff6ff';
      ctx.font = '900 62px "Segoe UI", sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText('GITHUB CLOUD UPLINK', w / 2, h / 2);
    }).texture;
    const uplinkSignMesh = new THREE.Mesh(
      new THREE.PlaneGeometry(6.7, 1.25),
      new THREE.MeshBasicMaterial({ map: uplinkSign, toneMapped: false })
    );
    uplinkSignMesh.position.set(24.51, 2.25, 11.8);
    uplinkSignMesh.rotation.y = Math.PI / 2;
    uplinkRoom.add(uplinkSignMesh);
    const uplinkLight = new THREE.PointLight(0x3b82f6, 2.4, 14);
    uplinkLight.position.set(20.0, 2.6, 11.8);
    uplinkRoom.add(uplinkLight);
  }
  buildOfficeMaintenanceWorkshop();

  // Outdoor surfaces are stepped by 0.06 units to keep every walkable layer distinct.
  const FASUM_SURFACES = Object.freeze({
    lawn: -0.06,
    path: 0.00,
    badminton: 0.06,
    pond: 0.12,
    dock: 0.18,
    mosque: 0.24,
    cafe: 0.30,
    noodles: 0.36,
  });
  const OUTDOOR_GATE_INSIDE = new THREE.Vector3(0, 0, 11.0);
  const OUTDOOR_GATE = new THREE.Vector3(0, FASUM_SURFACES.path, 13.25);
  const FASUM_SPOTS = [
    { activity: 'badminton', status: 'Main Bulutangkis 🏸', position: new THREE.Vector3(-20.8, FASUM_SURFACES.badminton, 18.5), rotation: Math.PI / 2, separationRadius: 1.55 },
    { activity: 'badminton', status: 'Main Bulutangkis 🏸', position: new THREE.Vector3(-16.0, FASUM_SURFACES.badminton, 18.5), rotation: -Math.PI / 2, separationRadius: 1.55 },
    { activity: 'badminton', status: 'Main Bulutangkis 🏸', position: new THREE.Vector3(-20.8, FASUM_SURFACES.badminton, 21.7), rotation: Math.PI / 2, separationRadius: 1.55 },
    { activity: 'badminton', status: 'Main Bulutangkis 🏸', position: new THREE.Vector3(-16.0, FASUM_SURFACES.badminton, 21.7), rotation: -Math.PI / 2, separationRadius: 1.55 },
    { activity: 'fishing', status: 'Mancing Mania 🎣', position: new THREE.Vector3(-6.7, FASUM_SURFACES.dock, 33.9), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'fishing', status: 'Mancing Mania 🎣', position: new THREE.Vector3(-5.0, FASUM_SURFACES.dock, 33.9), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'fishing', status: 'Mancing Mania 🎣', position: new THREE.Vector3(-3.3, FASUM_SURFACES.dock, 33.9), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'prayer', status: 'Ibadah di Masjid 🕌', position: new THREE.Vector3(7.2, FASUM_SURFACES.mosque, 19.2), rotation: Math.PI, separationRadius: 1.7 },
    { activity: 'prayer', status: 'Ibadah di Masjid 🕌', position: new THREE.Vector3(9.8, FASUM_SURFACES.mosque, 19.2), rotation: Math.PI, separationRadius: 1.7 },
    { activity: 'prayer', status: 'Ibadah di Masjid 🕌', position: new THREE.Vector3(12.4, FASUM_SURFACES.mosque, 19.2), rotation: Math.PI, separationRadius: 1.7 },
    { activity: 'coffee', status: 'Ngopi di Coffeeshop ☕', position: new THREE.Vector3(18.8, FASUM_SURFACES.cafe, 31.5), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'coffee', status: 'Ngopi di Coffeeshop ☕', position: new THREE.Vector3(20.7, FASUM_SURFACES.cafe, 31.5), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'coffee', status: 'Ngopi di Coffeeshop ☕', position: new THREE.Vector3(22.6, FASUM_SURFACES.cafe, 31.5), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'coffee', status: 'Ngopi di Coffeeshop ☕', position: new THREE.Vector3(24.5, FASUM_SURFACES.cafe, 31.5), rotation: Math.PI, separationRadius: 1.5 },
    { activity: 'noodles', status: 'Ngegacoan Dulu 🍜', position: new THREE.Vector3(1.8, FASUM_SURFACES.noodles, 44.6), rotation: Math.PI, separationRadius: 1.7 },
    { activity: 'noodles', status: 'Ngegacoan Dulu 🍜', position: new THREE.Vector3(6.2, FASUM_SURFACES.noodles, 44.6), rotation: Math.PI, separationRadius: 1.7 },
  ];
  const SENIOR_QA_PRAYER_SPOT = {
    activity: 'prayer',
    status: 'Ibadah di Masjid 🕌',
    position: new THREE.Vector3(9.8, FASUM_SURFACES.mosque, 21.2),
    separationRadius: 1.5,
  };

  let nextFasumSpot = 0;
  function findAvailableFasumSpot(owner, preferredIndex = nextFasumSpot) {
    const occupants = [
      ...Object.values(agents),
      ...Object.values(bosses),
    ].filter(person => {
      const hasReservedFasumSpot = person.state === 'IDLE_FASUM'
        || (person.state === 'WALKING_TO_REST' && person.nextRestState === 'IDLE_FASUM')
        || (person.state === 'WALKING_TO_IDLE' && person.nextIdleState === 'IDLE_FASUM');
      return person !== owner && hasReservedFasumSpot && person.fasumSpot?.position;
    });
    const startIndex = ((preferredIndex % FASUM_SPOTS.length) + FASUM_SPOTS.length) % FASUM_SPOTS.length;
    let bestFallback = FASUM_SPOTS[startIndex];
    let bestClearance = -Infinity;

    for (let offset = 0; offset < FASUM_SPOTS.length; offset++) {
      const index = (startIndex + offset) % FASUM_SPOTS.length;
      const spot = FASUM_SPOTS[index];
      const clearance = occupants.length
        ? Math.min(...occupants.map(person => {
          const otherSpot = person.fasumSpot;
          const minDistance = Math.max(spot.separationRadius, otherSpot.separationRadius || 1.5);
          return spot.position.distanceTo(otherSpot.position) - minDistance;
        }))
        : Infinity;
      if (clearance > bestClearance) {
        bestFallback = spot;
        bestClearance = clearance;
      }
      if (clearance >= 0) {
        nextFasumSpot = (index + 1) % FASUM_SPOTS.length;
        return spot;
      }
    }

    const fallbackIndex = FASUM_SPOTS.indexOf(bestFallback);
    nextFasumSpot = (fallbackIndex + 1) % FASUM_SPOTS.length;
    return bestFallback;
  }

  function makeOutdoorFloor(parent, width, depth, x, y, z, color, roughness = 0.82) {
    const floor = new THREE.Mesh(
      new THREE.PlaneGeometry(width, depth),
      new THREE.MeshStandardMaterial({ color, roughness })
    );
    floor.rotation.x = -Math.PI / 2;
    floor.position.set(x, y, z);
    floor.receiveShadow = true;
    parent.add(floor);
    return floor;
  }

  function makeOutdoorSign(parent, text, width, height, x, y, z, background, foreground) {
    const { texture } = makeCanvasTexture(1024, 256, (ctx, w, h) => {
      ctx.fillStyle = background;
      ctx.fillRect(0, 0, w, h);
      ctx.strokeStyle = foreground;
      ctx.lineWidth = 12;
      ctx.strokeRect(8, 8, w - 16, h - 16);
      ctx.fillStyle = foreground;
      ctx.font = '900 76px "Segoe UI", sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(text, w / 2, h / 2);
    });
    const sign = new THREE.Mesh(
      new THREE.PlaneGeometry(width, height),
      new THREE.MeshBasicMaterial({ map: texture, toneMapped: false })
    );
    sign.position.set(x, y, z);
    parent.add(sign);
    return sign;
  }

  function buildOutdoorFasum() {
    const garden = new THREE.Group();
    scene.add(garden);
    makeOutdoorFloor(garden, 58, 44, 0, FASUM_SURFACES.lawn, 31, 0x6e9a63);

    const pathTexture = makeCanvasTexture(256, 256, (ctx, w, h) => {
      ctx.fillStyle = '#9b8d76';
      ctx.fillRect(0, 0, w, h);
      for (let y = 0; y < h; y += 64) {
        for (let x = 0; x < w; x += 64) {
          ctx.fillStyle = (x + y) % 128 === 0 ? '#d2c4a8' : '#c1b397';
          ctx.fillRect(x + 2, y + 2, 60, 60);
          ctx.strokeStyle = 'rgba(86, 74, 59, 0.42)';
          ctx.lineWidth = 3;
          ctx.strokeRect(x + 2, y + 2, 60, 60);
        }
      }
    }).texture;
    pathTexture.wrapS = pathTexture.wrapT = THREE.RepeatWrapping;
    pathTexture.repeat.set(5, 5);
    const pathMaterial = new THREE.MeshStandardMaterial({ map: pathTexture, roughness: 0.86 });
    const addPath = (width, depth, x, z) => {
      const path = new THREE.Mesh(new THREE.PlaneGeometry(width, depth), pathMaterial);
      path.rotation.x = -Math.PI / 2;
      path.position.set(x, FASUM_SURFACES.path, z);
      path.receiveShadow = true;
      garden.add(path);
      return path;
    };
    addPath(2.4, 37.25, 0, 31.875);
    addPath(11.8, 2.4, -7.1, 20.1);
    addPath(1.45, 1.7, -1.925, 34.0);
    addPath(4.7, 2.4, 3.55, 20.1);
    addPath(16.4, 4.0, 9.4, 31.0);
    addPath(7.4, 2.4, 4.9, 46.25);
    for (let z = 16; z <= 45; z += 4) {
      addBox(garden, 0.34, 0.08, 0.34, 0xf2e5c8, 0, FASUM_SURFACES.path + 0.08, z);
    }

    const planterPositions = [
      [-26, 17], [-26, 24], [-12, 16], [-12, 24], [-10, 28], [-10, 35],
      [5, 16], [13, 16], [6, 24], [14, 24], [17, 26], [27, 26],
      [17, 35], [27, 35], [0, 39], [8, 47],
    ];
    planterPositions.forEach(([x, z], index) => {
      addBox(garden, 0.8, 0.42, 0.8, index % 2 ? 0x8b6849 : 0x74614d, x, 0.17, z);
      const shrub = new THREE.Mesh(
        new THREE.SphereGeometry(0.38, 10, 8),
        new THREE.MeshStandardMaterial({ color: index % 3 ? 0x2f855a : 0x4d9b61, roughness: 0.9 })
      );
      shrub.position.set(x, 0.58, z);
      shrub.castShadow = true;
      garden.add(shrub);
      if (index % 4 === 0) {
        [-1, 0, 1].forEach(petal => {
          const flower = new THREE.Mesh(
            new THREE.SphereGeometry(0.1, 8, 6),
            new THREE.MeshStandardMaterial({ color: [0xf472b6, 0xfacc15, 0xc4b5fd][(index + petal + 3) % 3], roughness: 0.82 })
          );
          flower.position.set(x + petal * 0.2, 0.42, z + (petal % 2) * 0.18);
          garden.add(flower);
        });
      }
    });

    const treePositions = [
      [-27, 31], [-27, 44], [-24, 50], [28, 20], [28, 39], [17, 49],
    ];
    treePositions.forEach(([x, z], index) => {
      const tree = new THREE.Group();
      tree.position.set(x, FASUM_SURFACES.lawn, z);
      const bark = new THREE.MeshStandardMaterial({ color: 0x765033, roughness: 0.95 });
      const leaves = new THREE.MeshStandardMaterial({
        color: index % 2 ? 0x347a4b : 0x3f8b55,
        roughness: 0.94,
        flatShading: true,
      });
      const trunk = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.34, 1.8, 7), bark);
      trunk.position.y = 0.9;
      trunk.castShadow = true;
      tree.add(trunk);
      [
        [1.35, 1.75, 0],
        [1.12, 2.45, 0.12],
        [0.82, 1.15, 1.95],
      ].forEach(([radius, height, y]) => {
        const crown = new THREE.Mesh(new THREE.ConeGeometry(radius, height, 7), leaves);
        crown.position.set(0, y + height / 2, 0);
        crown.castShadow = true;
        tree.add(crown);
      });
      garden.add(tree);
    });

    const addGardenBench = (x, z, rotation = 0) => {
      const bench = new THREE.Group();
      bench.position.set(x, FASUM_SURFACES.lawn, z);
      bench.rotation.y = rotation;
      addBox(bench, 1.8, 0.14, 0.58, 0x8b5a2b, 0, 0.48, 0, { roughness: 0.72 });
      addBox(bench, 1.8, 0.58, 0.12, 0x704526, 0, 0.83, -0.22, { roughness: 0.72 });
      [-0.62, 0.62].forEach(legX => {
        addBox(bench, 0.12, 0.44, 0.12, 0x475569, legX, 0.22, 0, { metalness: 0.5 });
      });
      garden.add(bench);
    };
    addGardenBench(-12.2, 31.0, Math.PI / 2);
    addGardenBench(28.0, 31.0, -Math.PI / 2);

    const addStreetLamp = (x, z) => {
      const lamp = new THREE.Group();
      lamp.position.set(x, FASUM_SURFACES.lawn, z);
      const metal = new THREE.MeshStandardMaterial({ color: 0x475569, metalness: 0.72, roughness: 0.32 });
      addBox(lamp, 0.42, 0.12, 0.42, 0x334155, 0, 0.06, 0, { metalness: 0.65 });
      const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.11, 3.1, 8), metal);
      pole.position.y = 1.61;
      pole.castShadow = true;
      lamp.add(pole);
      addBox(lamp, 0.72, 0.1, 0.14, 0x475569, 0.25, 3.05, 0, { metalness: 0.72 });
      const bulbMaterial = new THREE.MeshStandardMaterial({
        color: 0xfff1c2,
        emissive: 0xffc857,
        emissiveIntensity: 0.12,
      });
      const bulb = new THREE.Mesh(new THREE.SphereGeometry(0.18, 10, 8), bulbMaterial);
      bulb.position.set(0.52, 2.92, 0);
      lamp.add(bulb);
      const light = new THREE.PointLight(0xffc857, 0, 8, 1.8);
      light.position.copy(bulb.position);
      lamp.add(light);
      outdoorNightLights.push({ light, bulbMaterial, nightIntensity: 1.25 });
      light.intensity = currentDarkMode ? 1.25 : 0;
      bulbMaterial.emissiveIntensity = currentDarkMode ? 1.7 : 0.12;
      garden.add(lamp);
    };
    [[-3.4, 25.5], [-3.4, 39.5], [16.2, 25.5], [16.2, 39.5]].forEach(([x, z]) => addStreetLamp(x, z));

    // Small front parking pad with two service cars and one motorbike.
    makeOutdoorFloor(garden, 11.2, 3.2, -12.4, FASUM_SURFACES.path, 15.3, 0x59616a, 0.76);
    [-17.2, -13.6, -10.0].forEach(x => {
      addBox(garden, 0.045, 0.022, 2.7, 0xf8fafc, x, FASUM_SURFACES.path + 0.02, 15.3);
    });
    const addParkingCar = (x, color) => {
      const car = new THREE.Group();
      car.position.set(x, FASUM_SURFACES.path, 15.3);
      addBox(car, 2.65, 0.62, 1.22, color, 0, 0.68, 0, { roughness: 0.3, metalness: 0.18 });
      addBox(car, 1.38, 0.54, 1.02, 0x9bd7f5, 0, 1.18, -0.04, { transparent: true, opacity: 0.76, roughness: 0.12 });
      addBox(car, 0.12, 0.16, 0.42, 0xfef3c7, 1.31, 0.7, 0.32, { emissive: 0xfbbf24, emissiveIntensity: 0.25 });
      addBox(car, 0.12, 0.16, 0.42, 0xfef3c7, 1.31, 0.7, -0.32, { emissive: 0xfbbf24, emissiveIntensity: 0.25 });
      [-0.82, 0.82].forEach(wheelX => {
        [-0.58, 0.58].forEach(wheelZ => {
          const wheel = new THREE.Mesh(
            new THREE.CylinderGeometry(0.28, 0.28, 0.14, 10),
            new THREE.MeshStandardMaterial({ color: 0x17202b, roughness: 0.86 })
          );
          wheel.rotation.x = Math.PI / 2;
          wheel.position.set(wheelX, 0.28, wheelZ);
          wheel.castShadow = true;
          car.add(wheel);
        });
      });
      garden.add(car);
    };
    addParkingCar(-15.5, 0x2563eb);
    addParkingCar(-12.0, 0xd97706);
    const motorbike = new THREE.Group();
    motorbike.position.set(-8.8, FASUM_SURFACES.path, 15.3);
    [-0.46, 0.46].forEach(wheelZ => {
      const wheel = new THREE.Mesh(
        new THREE.TorusGeometry(0.26, 0.065, 8, 14),
        new THREE.MeshStandardMaterial({ color: 0x17202b, roughness: 0.86 })
      );
      wheel.rotation.y = Math.PI / 2;
      wheel.position.set(0, 0.27, wheelZ);
      motorbike.add(wheel);
    });
    addBox(motorbike, 0.62, 0.48, 0.42, 0xdc2626, 0, 0.64, 0, { roughness: 0.38, metalness: 0.2 });
    addBox(motorbike, 0.18, 0.12, 0.66, 0x334155, 0, 0.96, 0, { metalness: 0.6 });
    garden.add(motorbike);

    // Badminton court, painted markings, net, racket posts, and floodlights.
    makeOutdoorFloor(garden, 10.8, 6.6, -18.4, FASUM_SURFACES.badminton, 20.1, 0x187a4d, 0.55);
    const courtLine = (w, d, x, z) => addBox(garden, w, 0.018, d, 0xf8fafc, x, FASUM_SURFACES.badminton + 0.012, z);
    courtLine(10.4, 0.07, -18.4, 16.9);
    courtLine(10.4, 0.07, -18.4, 23.3);
    courtLine(0.07, 6.4, -23.6, 20.1);
    courtLine(0.07, 6.4, -13.2, 20.1);
    courtLine(0.07, 6.4, -18.4, 20.1);
    courtLine(10.4, 0.06, -18.4, 18.0);
    courtLine(10.4, 0.06, -18.4, 22.2);
    [-20.35, -16.45].forEach(x => {
      const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.07, 1.65, 10), new THREE.MeshStandardMaterial({ color: 0xf8fafc, metalness: 0.35 }));
      pole.position.set(x, FASUM_SURFACES.badminton + 0.82, 20.1);
      pole.castShadow = true;
      garden.add(pole);
    });
    const netMaterial = new THREE.MeshStandardMaterial({
      color: 0xe2e8f0, transparent: true, opacity: 0.78, side: THREE.DoubleSide, roughness: 0.8,
    });
    const net = new THREE.Mesh(new THREE.PlaneGeometry(3.9, 1.45), netMaterial);
    net.position.set(-18.4, FASUM_SURFACES.badminton + 0.86, 20.1);
    garden.add(net);
    addBox(garden, 4.0, 0.045, 0.045, 0xf8fafc, -18.4, FASUM_SURFACES.badminton + 1.6, 20.1);
    [-24.3, -12.5].forEach(x => {
      addBox(garden, 0.18, 5.2, 0.18, 0x475569, x, 2.55, 20.1, { metalness: 0.58 });
      addBox(garden, 0.75, 0.35, 0.42, 0xfff7cc, x, 5.0, 20.1, { emissive: 0xfff1a8, emissiveIntensity: 1.1 });
      const lamp = new THREE.PointLight(0xffedb5, 0.7, 11);
      lamp.position.set(x, 4.7, 20.1);
      garden.add(lamp);
    });
    makeOutdoorSign(garden, 'BADMINTON COURT', 6.6, 0.72, -18.4, 3.25, 16.5, '#064e3b', '#ecfdf5');

    // Fishing pond with stone rim, timber dock, bait pail, rods, and circling fish.
    const pond = new THREE.Mesh(
      new THREE.CircleGeometry(3.25, 40),
      new THREE.MeshPhysicalMaterial({ color: 0x38bdf8, roughness: 0.15, metalness: 0.08, transparent: true, opacity: 0.88 })
    );
    pond.rotation.x = -Math.PI / 2;
    pond.position.set(-5.0, FASUM_SURFACES.pond, 31.0);
    garden.add(pond);
    const pondRim = new THREE.Mesh(
      new THREE.TorusGeometry(3.45, 0.32, 8, 40),
      new THREE.MeshStandardMaterial({ color: 0x8b8374, roughness: 0.92 })
    );
    pondRim.rotation.x = Math.PI / 2;
    pondRim.position.set(-5.0, FASUM_SURFACES.pond + 0.06, 31.0);
    garden.add(pondRim);
    for (let i = 0; i < 16; i++) {
      const angle = (i / 16) * Math.PI * 2;
      const stone = new THREE.Mesh(
        new THREE.DodecahedronGeometry(0.34 + (i % 3) * 0.05, 0),
        new THREE.MeshStandardMaterial({ color: [0x9b9281, 0x777d78, 0xc0ad8e][i % 3], roughness: 0.94 })
      );
      stone.position.set(-5 + Math.cos(angle) * 3.35, 0.14, 31 + Math.sin(angle) * 3.35);
      stone.scale.y = 0.68;
      stone.castShadow = true;
      garden.add(stone);
    }
    makeOutdoorFloor(garden, 4.7, 1.7, -5.0, FASUM_SURFACES.dock, 34.0, 0x8b5a2b, 0.7);
    for (let plank = 0; plank < 7; plank++) {
      addBox(garden, 0.08, 0.035, 1.65, 0xd7a66c, -7.18 + plank * 0.73, FASUM_SURFACES.dock + 0.025, 34.0, { roughness: 0.75 });
    }
    [-6.7, -5.0, -3.3].forEach(x => {
      addBox(garden, 0.1, 0.45, 0.1, 0x64748b, x - 0.22, 0.42, 33.9, { metalness: 0.58 });
      addBox(garden, 0.1, 0.45, 0.1, 0x64748b, x + 0.22, 0.42, 33.9, { metalness: 0.58 });
      addBox(garden, 0.58, 0.08, 0.62, 0x8b5a2b, x, 0.67, 33.9, { roughness: 0.7 });
    });
    addBox(garden, 0.58, 0.66, 0.58, 0x7c3f1d, -7.9, 0.34, 34.2);
    const bait = new THREE.Mesh(new THREE.CylinderGeometry(0.22, 0.25, 0.42, 12), new THREE.MeshStandardMaterial({ color: 0xf97316 }));
    bait.position.set(-7.9, 0.73, 34.2);
    garden.add(bait);
    const fishGroup = new THREE.Group();
    garden.add(fishGroup);
    [0, 1, 2, 3, 4].forEach(index => {
      const fish = new THREE.Group();
      const fishMat = new THREE.MeshStandardMaterial({ color: index % 2 ? 0xfbbf24 : 0xfb923c, metalness: 0.16, roughness: 0.38 });
      const body = new THREE.Mesh(new THREE.SphereGeometry(0.22, 10, 8), fishMat);
      body.scale.set(1.35, 0.62, 0.7);
      fish.add(body);
      const tail = new THREE.Mesh(new THREE.ConeGeometry(0.12, 0.26, 6), fishMat);
      tail.rotation.z = Math.PI / 2;
      tail.position.x = -0.3;
      fish.add(tail);
      fish.userData.orbit = 0.75 + index * 0.34;
      fish.userData.phase = index * 1.25;
      fishGroup.add(fish);
    });
    makeOutdoorSign(garden, 'KOLAM PEMANCINGAN', 6.2, 0.72, -5.0, 3.0, 27.1, '#075985', '#e0f2fe');

    // Masjid Al-Dillunk: open-front prayer room, lit dome, minaret, and wudhu taps.
    makeOutdoorFloor(garden, 9.2, 6.4, 9.8, FASUM_SURFACES.mosque, 19.2, 0xe8dfc7);
    addBox(garden, 8.4, 2.1, 0.3, 0xf1ead9, 9.8, 1.3, 16.18);
    addBox(garden, 0.3, 2.1, 5.2, 0xf1ead9, 5.35, 1.3, 18.9);
    addBox(garden, 0.3, 2.1, 5.2, 0xf1ead9, 14.25, 1.3, 18.9);
    addBox(garden, 1.9, 2.05, 0.18, 0x7c4a28, 9.8, 1.27, 22.2);
    addBox(garden, 0.09, 1.2, 0.1, 0xfbbf24, 9.8, 1.55, 22.08, { emissive: 0xeab308, emissiveIntensity: 0.65 });
    const dome = new THREE.Mesh(
      new THREE.SphereGeometry(1.9, 20, 12, 0, Math.PI * 2, 0, Math.PI / 2),
      new THREE.MeshStandardMaterial({ color: 0x16865a, emissive: 0x0b5b3b, emissiveIntensity: 0.35, metalness: 0.28, roughness: 0.3 })
    );
    dome.position.set(9.8, 2.45, 19.0);
    garden.add(dome);
    const domeCrescent = new THREE.Mesh(new THREE.TorusGeometry(0.22, 0.045, 8, 16), new THREE.MeshStandardMaterial({ color: 0xfacc15, emissive: 0xf59e0b, emissiveIntensity: 0.9, metalness: 0.68 }));
    domeCrescent.position.set(9.8, 4.35, 19.0);
    garden.add(domeCrescent);
    addBox(garden, 0.92, 4.1, 0.92, 0xe8dfc7, 14.2, 2.3, 16.8);
    const minaretTop = new THREE.Mesh(new THREE.ConeGeometry(0.78, 1.2, 8), new THREE.MeshStandardMaterial({ color: 0x16865a, emissive: 0x0b5b3b, emissiveIntensity: 0.32 }));
    minaretTop.position.set(14.2, 5.0, 16.8);
    garden.add(minaretTop);
    addBox(garden, 0.55, 0.65, 0.55, 0x93c5fd, 6.0, 0.56, 22.5, { roughness: 0.28 });
    [5.7, 6.25, 6.8].forEach(x => {
      const tap = new THREE.Mesh(new THREE.CylinderGeometry(0.045, 0.045, 0.42, 8), new THREE.MeshStandardMaterial({ color: 0x94a3b8, metalness: 0.72 }));
      tap.rotation.z = Math.PI / 2;
      tap.position.set(x, 0.95, 22.25);
      garden.add(tap);
    });
    makeOutdoorSign(garden, 'MASJID AL-DILLUNK', 7.0, 0.68, 9.8, 3.25, 22.4, '#14532d', '#fef3c7');
    const mosqueLight = new THREE.PointLight(0xfacc15, 1.15, 10);
    mosqueLight.position.set(9.8, 4.0, 19.0);
    garden.add(mosqueLight);
    weatherAccentLights.push({ light: mosqueLight, day: 0.35, night: 1.0, rain: 1.8 });

    // Dillunk Roastery: timber-and-glass bar, striped awning, stools, cups and patio parasol.
    makeOutdoorFloor(garden, 10.2, 6.8, 22.2, FASUM_SURFACES.cafe, 30.0, 0xb68b60);
    addBox(garden, 8.5, 2.55, 0.22, 0x704526, 22.2, 1.6, 27.1);
    addBox(garden, 8.15, 1.65, 0.08, 0x7dd3fc, 22.2, 1.6, 26.95, { transparent: true, opacity: 0.35, metalness: 0.24 });
    addBox(garden, 7.0, 0.16, 1.2, 0x5b371f, 22.2, 1.17, 28.1);
    addBox(garden, 2.1, 0.22, 0.8, 0x1f2937, 22.2, 1.35, 28.0, { metalness: 0.6 });
    addBox(garden, 0.85, 0.75, 0.72, 0xf8fafc, 21.65, 1.82, 28.0);
    addBox(garden, 0.55, 0.24, 0.5, 0x8b4513, 22.3, 2.32, 28.0, { emissive: 0x431407, emissiveIntensity: 0.35 });
    for (let stripe = 0; stripe < 8; stripe++) {
      addBox(garden, 1.18, 0.13, 4.2, stripe % 2 ? 0xf8fafc : 0xb91c1c, 18.3 + stripe * 1.12, 3.15, 29.7, { roughness: 0.72 });
    }
    addBox(garden, 9.6, 0.16, 0.18, 0x334155, 22.2, 3.1, 29.7, { metalness: 0.48 });
    [18.8, 20.7, 22.6, 24.5].forEach(x => {
      addBox(garden, 0.12, 0.52, 0.12, 0x475569, x, 0.57, 31.5, { metalness: 0.58 });
      addBox(garden, 0.72, 0.12, 0.72, 0x854d0e, x, 0.89, 31.5);
    });
    [19.75, 23.55].forEach(x => {
      addBox(garden, 3.5, 0.12, 0.68, 0x5b371f, x, 1.02, 30.45, { roughness: 0.62 });
      [-1.25, 1.25].forEach(legX => {
        addBox(garden, 0.1, 0.78, 0.1, 0x475569, x + legX, 0.55, 30.45, { metalness: 0.55 });
      });
    });
    const umbrellaPole = new THREE.Mesh(new THREE.CylinderGeometry(0.055, 0.07, 2.3, 10), new THREE.MeshStandardMaterial({ color: 0x475569, metalness: 0.52 }));
    umbrellaPole.position.set(26.0, 1.45, 32.0);
    garden.add(umbrellaPole);
    const umbrella = new THREE.Mesh(new THREE.ConeGeometry(2.05, 0.75, 8), new THREE.MeshStandardMaterial({ color: 0xf97316, side: THREE.DoubleSide }));
    umbrella.rotation.x = Math.PI;
    umbrella.position.set(26.0, 2.85, 32.0);
    garden.add(umbrella);
    makeOutdoorSign(garden, 'DILLUNK ROASTERY', 6.6, 0.7, 22.2, 3.0, 27.26, '#422006', '#fef3c7');

    // Mie Gacoan: vivid blue-red front, neon sign, dining tables, noodles and dimsum.
    makeOutdoorFloor(garden, 10.2, 6.8, 4.0, FASUM_SURFACES.noodles, 42.0, 0x334155);
    addBox(garden, 8.8, 3.0, 0.24, 0x1d4ed8, 4.0, 1.88, 39.05);
    addBox(garden, 2.5, 2.5, 0.12, 0xdc2626, 2.0, 1.62, 38.9);
    addBox(garden, 2.5, 2.5, 0.12, 0xdc2626, 6.0, 1.62, 38.9);
    addBox(garden, 9.0, 0.2, 1.0, 0x1e3a8a, 4.0, 3.28, 39.0);
    makeOutdoorSign(garden, 'MIE GACOAN', 6.8, 1.08, 4.0, 3.34, 39.56, '#082f49', '#fb365a');
    const neon = new THREE.PointLight(0xfb365a, 0.9, 9);
    neon.position.set(4.0, 3.0, 38.2);
    garden.add(neon);
    weatherAccentLights.push({ light: neon, day: 0.38, night: 1.0, rain: 1.9 });
    [[1.8, 42.8], [6.2, 42.8]].forEach(([x, z]) => {
      addBox(garden, 2.35, 0.13, 1.05, 0x8b4513, x, 0.92, z);
      [-0.8, 0.8].forEach(dx => addBox(garden, 0.12, 0.86, 0.12, 0x64748b, x + dx, 0.48, z));
      const bowl = new THREE.Mesh(new THREE.CylinderGeometry(0.36, 0.26, 0.2, 16), new THREE.MeshStandardMaterial({ color: 0xf8fafc }));
      bowl.position.set(x, 1.1, z);
      garden.add(bowl);
      const noodles = new THREE.Mesh(new THREE.TorusGeometry(0.19, 0.045, 6, 18), new THREE.MeshStandardMaterial({ color: 0xfbbf24 }));
      noodles.position.set(x, 1.22, z);
      noodles.rotation.x = Math.PI / 2;
      garden.add(noodles);
      [-0.2, 0.2].forEach(dx => addBox(garden, 0.1, 0.38, 0.1, 0x64748b, x + dx, 0.56, z + 1.8, { metalness: 0.58 }));
      addBox(garden, 0.62, 0.08, 0.62, 0x8b4513, x, 0.82, z + 1.8);
      addBox(garden, 0.45, 0.28, 0.38, 0xfef3c7, x + 0.65, 1.1, z - 0.1);
      addBox(garden, 0.12, 0.18, 0.12, 0x22c55e, x + 0.65, 1.32, z - 0.1);
    });
    makeOutdoorSign(garden, 'PEDASNYA BIKIN HAPPY', 6.4, 0.56, 4.0, 2.25, 39.56, '#7f1d1d', '#fef2f2');

    const amphitheater = new THREE.Group();
    const stageX = -20;
    const stageZ = 31;
    addBox(amphitheater, 8.8, 0.24, 3.0, 0x263244, stageX, 0.18, stageZ, { roughness: 0.45, metalness: 0.32 });
    const stageSurface = new THREE.Mesh(
      new THREE.PlaneGeometry(8.7, 2.9),
      new THREE.MeshStandardMaterial({ color: 0x374151, roughness: 0.4, metalness: 0.22 })
    );
    stageSurface.rotation.x = -Math.PI / 2;
    stageSurface.position.set(stageX, 0.36, stageZ);
    amphitheater.add(stageSurface);
    addBox(amphitheater, 8.0, 0.08, 0.22, 0xfbbf24, stageX, 0.49, 32.42, {
      emissive: 0xf59e0b, emissiveIntensity: 0.6, metalness: 0.65,
    });
    addBox(amphitheater, 1.45, 0.78, 0.68, 0x111827, stageX, 0.75, 30.05, { metalness: 0.48 });
    addBox(amphitheater, 1.5, 0.08, 0.72, 0x7c2d12, stageX, 1.18, 30.05, { emissive: 0x92400e, emissiveIntensity: 0.28 });
    [0, 1, 2].forEach(index => {
      const tier = new THREE.Mesh(
        new THREE.BoxGeometry(11.5 + index * 1.6, 0.28 + index * 0.14, 0.72),
        new THREE.MeshStandardMaterial({ color: index % 2 ? 0x475569 : 0x334155, roughness: 0.72 })
      );
      tier.position.set(stageX, 0.2 + index * 0.31, 38.1 + index * 0.95);
      tier.castShadow = true;
      tier.receiveShadow = true;
      amphitheater.add(tier);
      addBox(amphitheater, 11.6 + index * 1.6, 0.07, 0.76, 0x8b5a2b, stageX, 0.43 + index * 0.38, 38.1 + index * 0.95, { roughness: 0.72 });
    });
    const stageLight = new THREE.PointLight(0xffc66d, 0.75, 15, 1.6);
    stageLight.position.set(stageX, 5.2, stageZ);
    amphitheater.add(stageLight);
    weatherAccentLights.push({ light: stageLight, day: 0.35, night: 1.4, rain: 1.8 });
    garden.add(amphitheater);

    const badmintonShuttle = new THREE.Group();
    const shuttleHead = new THREE.Mesh(new THREE.SphereGeometry(0.11, 10, 8), new THREE.MeshStandardMaterial({ color: 0xffffff }));
    const shuttleSkirt = new THREE.Mesh(new THREE.ConeGeometry(0.17, 0.32, 8), new THREE.MeshStandardMaterial({ color: 0xf8fafc }));
    shuttleSkirt.rotation.z = Math.PI;
    shuttleSkirt.position.z = -0.2;
    badmintonShuttle.add(shuttleHead, shuttleSkirt);
    garden.add(badmintonShuttle);
    return {
      garden,
      fishGroup,
      badmintonShuttle,
      meetingStage: new THREE.Vector3(stageX, 0.36, stageZ),
    };
  }

  const outdoorFasum = buildOutdoorFasum();
  applyDayNight(currentDarkMode);
  const tmpFishingHand = new THREE.Vector3();
  const fishingWaterTarget = new THREE.Vector3(-5.0, FASUM_SURFACES.pond + 0.02, 31.0);

  function setFasumStatus(roleId, status) {
    const state = window._hqState?.roleStates?.[roleId];
    if (state && !state.active && state.statusText !== status) state.statusText = status;
  }

  function routeAlongGarden(from, to) {
    const roadY = FASUM_SURFACES.path;
    return [
      new THREE.Vector3(0, roadY, from.z),
      new THREE.Vector3(0, roadY, to.z),
      to.clone(),
    ];
  }

  function routeToFasum(fromFloor, from, spot) {
    const indoor = fromFloor === 3
      ? findBossPath(fromFloor, from, 1, OUTDOOR_GATE_INSIDE)
      : findMultiFloorPath(fromFloor, from, 1, OUTDOOR_GATE_INSIDE);
    return [...indoor, ...routeAlongGarden(OUTDOOR_GATE, spot.position)];
  }

  function routeFromFasum(from, toFloor, to) {
    const outdoor = routeAlongGarden(from, OUTDOOR_GATE);
    const indoor = toFloor === 3
      ? findBossPath(1, OUTDOOR_GATE_INSIDE, 3, to)
      : findMultiFloorPath(1, OUTDOOR_GATE_INSIDE, toFloor, to);
    return [...outdoor, ...indoor];
  }

  // ─────────────────────────────────────────────────────────────
  //  7. 15 EXPRESSIVE SPECIALISTS (BUNK SLOTS, WORK STATIONS, TOOLS)
  // ─────────────────────────────────────────────────────────────
  const BUNK_SLOTS = [
    // 4 West Wall bunks (Z = -2.0, 0.4, 2.8, 5.2)
    { stand: new THREE.Vector3(-11.4, 0, -2.0), sleep: new THREE.Vector3(-13.2, 0.52, -2.0), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0, -2.0), sleep: new THREE.Vector3(-13.2, 1.74, -2.0), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0,  0.4), sleep: new THREE.Vector3(-13.2, 0.52,  0.4), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0,  0.4), sleep: new THREE.Vector3(-13.2, 1.74,  0.4), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0,  2.8), sleep: new THREE.Vector3(-13.2, 0.52,  2.8), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0,  2.8), sleep: new THREE.Vector3(-13.2, 1.74,  2.8), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0,  5.2), sleep: new THREE.Vector3(-13.2, 0.52,  5.2), rotY: Math.PI / 2 },
    { stand: new THREE.Vector3(-11.4, 0,  5.2), sleep: new THREE.Vector3(-13.2, 1.74,  5.2), rotY: Math.PI / 2 },
    // 4 South Wall bunks (X = -13.0, -10.6, -8.2, -5.8)
    { stand: new THREE.Vector3(-13.0, 0,  8.4), sleep: new THREE.Vector3(-13.0, 0.52, 10.2), rotY: Math.PI },
    { stand: new THREE.Vector3(-13.0, 0,  8.4), sleep: new THREE.Vector3(-13.0, 1.74, 10.2), rotY: Math.PI },
    { stand: new THREE.Vector3(-10.6, 0,  8.4), sleep: new THREE.Vector3(-10.6, 0.52, 10.2), rotY: Math.PI },
    { stand: new THREE.Vector3(-10.6, 0,  8.4), sleep: new THREE.Vector3(-10.6, 1.74, 10.2), rotY: Math.PI },
    { stand: new THREE.Vector3( -8.2, 0,  8.4), sleep: new THREE.Vector3( -8.2, 0.52, 10.2), rotY: Math.PI },
    { stand: new THREE.Vector3( -8.2, 0,  8.4), sleep: new THREE.Vector3( -8.2, 1.74, 10.2), rotY: Math.PI },
    { stand: new THREE.Vector3( -5.8, 0,  8.4), sleep: new THREE.Vector3( -5.8, 0.52, 10.2), rotY: Math.PI },
  ];

  const REST_SPOTS = [
    { position: new THREE.Vector3(-13.2, 0.52, -2.0), floor: 1, pose: 'sleep', rotY: Math.PI / 2 },
    { position: new THREE.Vector3(-13.2, 0.52,  0.4), floor: 1, pose: 'sleep', rotY: Math.PI / 2 },
    { position: new THREE.Vector3(-13.2, 0.52,  2.8), floor: 1, pose: 'sleep', rotY: Math.PI / 2 },
    { position: new THREE.Vector3(-13.2, 0.52,  5.2), floor: 1, pose: 'sleep', rotY: Math.PI / 2 },
    { position: new THREE.Vector3(-13.0, 0.52, 10.2), floor: 1, pose: 'sleep', rotY: Math.PI },
    { position: new THREE.Vector3(-10.6, 0.52, 10.2), floor: 1, pose: 'sleep', rotY: Math.PI },
    { position: new THREE.Vector3( -8.2, 0.52, 10.2), floor: 1, pose: 'sleep', rotY: Math.PI },
    { position: new THREE.Vector3( -5.8, 0.52, 10.2), floor: 1, pose: 'sleep', rotY: Math.PI },
    { position: new THREE.Vector3(-6.2, 0, -1.0), floor: 1, pose: 'lounge', social: true },
    { position: new THREE.Vector3(-4.6, 0, -0.5), floor: 1, pose: 'lounge', social: true },
    { position: new THREE.Vector3(-9.0, 0,  5.2), floor: 1, pose: 'lounge', social: true },
    { position: new THREE.Vector3(-6.3, 0,  5.2), floor: 1, pose: 'lounge', social: true },
    { position: new THREE.Vector3(-11.0, MEZZ_Y, -5.85), floor: 2, pose: 'lounge' },
    { position: new THREE.Vector3( -6.2, MEZZ_Y, -5.85), floor: 2, pose: 'lounge' },
    { position: new THREE.Vector3(  0.0, MEZZ_Y, -5.85), floor: 2, pose: 'lounge' },
  ];
  REST_SPOTS.forEach(spot => {
    spot.position.z += LEVEL_Z_OFFSETS[spot.floor];
    spot.separationRadius = 1.5;
  });

  const SPECIALIST_CONFIGS = [
    { id: 'ui_architect',      floor: 2, workPos: new THREE.Vector3(-10.8, MEZZ_Y, -7.2), workFace: new THREE.Vector3(-12.5, MEZZ_Y, -7.2), color: 0xf97316, shirt: 0xea580c, pants: 0x334155, hat: 'beret',   tool: 'ruler' },
    { id: 'css_artist',        floor: 2, workPos: new THREE.Vector3(-7.4,  MEZZ_Y, -7.8), workFace: new THREE.Vector3(-7.4,  MEZZ_Y, -9.8), color: 0xec4899, shirt: 0xdb2777, pants: 0x1e293b, hat: 'band',    tool: 'brush' },
    { id: 'frontend_dev',      floor: 2, workPos: new THREE.Vector3(-3.2,  MEZZ_Y, -7.8), workFace: new THREE.Vector3(-3.2,  MEZZ_Y, -9.8), color: 0x0ea5e9, shirt: 0x0284c7, pants: 0x0f172a, hat: 'phones',  tool: 'wand' },
    { id: 'media_curator',     floor: 2, workPos: new THREE.Vector3(-12.4, MEZZ_Y, -10.0),workFace: new THREE.Vector3(-14.2, MEZZ_Y, -10.0),color: 0xfb7185, shirt: 0xf43f5e, pants: 0x3f3f46, hat: 'beret',   tool: 'camera' },
    { id: 'backend_engineer',  floor: 1, workPos: new THREE.Vector3(9.6,   0,      -1.6), workFace: new THREE.Vector3(11.3,  0,      -1.6), color: 0x3b82f6, shirt: 0x2563eb, pants: 0x1e293b, hat: 'cap',     tool: 'wrench' },
    { id: 'model_specialist',  floor: 1, workPos: new THREE.Vector3(9.6,   0,       1.7), workFace: new THREE.Vector3(11.3,  0,       1.7), color: 0x06b6d4, shirt: 0x0891b2, pants: 0x1f2937, hat: 'glasses', tool: 'pipe' },
    { id: 'api_integrator',    floor: 2, workPos: new THREE.Vector3(13.0,  MEZZ_Y, -7.8), workFace: new THREE.Vector3(13.2,  MEZZ_Y, -9.8), color: 0x6366f1, shirt: 0x4f46e5, pants: 0x1e1b4b, hat: 'antenna', tool: 'radio' },
    { id: 'migration_builder', floor: 1, workPos: new THREE.Vector3(8.6,   0,       8.0), workFace: new THREE.Vector3(8.6,   0,       9.8), color: 0x10b981, shirt: 0x059669, pants: 0x1f2937, hat: 'helmet',  tool: 'hammer' },
    { id: 'storage_keeper',    floor: 1, workPos: new THREE.Vector3(11.6,  0,       7.4), workFace: new THREE.Vector3(12.8,  0,       8.6), color: 0x22c55e, shirt: 0x16a34a, pants: 0x1e293b, hat: 'cap',     tool: 'cube' },
    { id: 'system_architect',  floor: 1, workPos: new THREE.Vector3(0.0,   0,      -1.9), workFace: new THREE.Vector3(0.0,   0,      -3.3), color: 0x8b5cf6, shirt: 0x7c3aed, pants: 0x312e81, hat: 'helmet',  tool: 'pointer' },
    { id: 'security_guard',    floor: 1, workPos: new THREE.Vector3(0.2,   0,       7.8), workFace: new THREE.Vector3(0.2,   0,       6.2), color: 0xef4444, shirt: 0x1e3a8a, pants: 0x0f172a, hat: 'guard',   tool: 'shield' },
    { id: 'devops_manager',    floor: 1, workPos: new THREE.Vector3(-1.9,  0,       1.8), workFace: new THREE.Vector3(-3.4,  0,       1.8), color: 0xf59e0b, shirt: 0xd97706, pants: 0x27272a, hat: 'phones',  tool: 'wrench' },
    { id: 'qa_tester',         floor: 2, workPos: new THREE.Vector3(2.2,   MEZZ_Y, -7.8), workFace: new THREE.Vector3(2.2,   MEZZ_Y, -9.7), color: 0xeab308, shirt: 0xca8a04, pants: 0x3f3f46, hat: 'glasses', tool: 'mallet' },
    { id: 'bug_hunter',        floor: 2, workPos: new THREE.Vector3(6.4,   MEZZ_Y, -7.9), workFace: new THREE.Vector3(6.4,   MEZZ_Y, -9.8), color: 0xf43f5e, shirt: 0xe11d48, pants: 0x18181b, hat: 'medic',   tool: 'extinguisher' },
    { id: 'docs_writer',       floor: 2, workPos: new THREE.Vector3(9.8,   MEZZ_Y, -7.8), workFace: new THREE.Vector3(9.8,   MEZZ_Y, -9.6), color: 0x14b8a6, shirt: 0x0d9488, pants: 0x1e293b, hat: 'glasses', tool: 'quill' },
  ];
  SPECIALIST_CONFIGS.forEach(cfg => {
    const offsetZ = LEVEL_Z_OFFSETS[cfg.floor];
    cfg.workPos.z += offsetZ;
    cfg.workFace.z += offsetZ;
  });

  function createSpecialistRig(cfg, idx) {
    const root = new THREE.Group();
    const bodyRig = new THREE.Group();
    root.add(bodyRig);

    const skinPalette = [0xffd1aa, 0xf7c59f, 0xffd6b3, 0xf2b88f];
    const skinMat = new THREE.MeshStandardMaterial({ color: skinPalette[idx % skinPalette.length], roughness: 0.65 });
    const shirtMat = new THREE.MeshStandardMaterial({ color: cfg.shirt, roughness: 0.6 });
    const legMat = new THREE.MeshStandardMaterial({ color: cfg.pants, roughness: 0.7 });

    // Legs
    const leftLegPivot = new THREE.Group();
    leftLegPivot.position.set(-0.10, 0.34, 0);
    const lLeg = new THREE.Mesh(new THREE.CapsuleGeometry(0.06, 0.2, 4, 8), legMat);
    lLeg.position.y = -0.16; lLeg.castShadow = true;
    leftLegPivot.add(lLeg);
    bodyRig.add(leftLegPivot);

    const rightLegPivot = new THREE.Group();
    rightLegPivot.position.set(0.10, 0.34, 0);
    const rLeg = new THREE.Mesh(new THREE.CapsuleGeometry(0.06, 0.2, 4, 8), legMat);
    rLeg.position.y = -0.16; rLeg.castShadow = true;
    rightLegPivot.add(rLeg);
    bodyRig.add(rightLegPivot);

    // Torso
    const torso = new THREE.Mesh(new THREE.CapsuleGeometry(0.19, 0.30, 6, 10), shirtMat);
    torso.position.y = 0.56; torso.castShadow = true;
    bodyRig.add(torso);
    if (cfg.id === 'office_maintenance') {
      addBox(bodyRig, 0.35, 0.35, 0.1, 0xf97316, 0, 0.58, 0.16, { roughness: 0.58 });
      addBox(bodyRig, 0.36, 0.055, 0.11, 0xfacc15, 0, 0.69, 0.22, { emissive: 0xeab308, emissiveIntensity: 0.35 });
      addBox(bodyRig, 0.36, 0.055, 0.11, 0xfacc15, 0, 0.43, 0.22, { emissive: 0xeab308, emissiveIntensity: 0.35 });
      addBox(bodyRig, 0.055, 0.34, 0.11, 0xfacc15, -0.13, 0.57, 0.22, { emissive: 0xeab308, emissiveIntensity: 0.3 });
      addBox(bodyRig, 0.055, 0.34, 0.11, 0xfacc15, 0.13, 0.57, 0.22, { emissive: 0xeab308, emissiveIntensity: 0.3 });
    }

    // Head
    const headGroup = new THREE.Group();
    headGroup.position.y = 0.96;
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.19, 12, 12), skinMat);
    head.castShadow = true;
    headGroup.add(head);

    [[-0.07, 0.02, 0.17], [0.07, 0.02, 0.17]].forEach(([ex, ey, ez]) => {
      const eye = new THREE.Mesh(new THREE.SphereGeometry(0.025, 6, 6), new THREE.MeshBasicMaterial({ color: 0x111827 }));
      eye.position.set(ex, ey, ez);
      headGroup.add(eye);
    });

    // Hat / Headwear
    if (cfg.hat === 'beret') {
      const b = new THREE.Mesh(new THREE.CylinderGeometry(0.20, 0.18, 0.08, 12), new THREE.MeshStandardMaterial({ color: cfg.color }));
      b.position.set(0.02, 0.19, 0); b.rotation.z = -0.2; headGroup.add(b);
    } else if (cfg.hat === 'helmet' || cfg.hat === 'medic') {
      const h = new THREE.Mesh(new THREE.SphereGeometry(0.21, 12, 8, 0, Math.PI * 2, 0, Math.PI / 1.9), new THREE.MeshStandardMaterial({ color: cfg.hat === 'medic' ? 0xfef2f2 : 0xfacc15 }));
      h.position.y = 0.05; headGroup.add(h);
      if (cfg.id === 'office_maintenance') {
        addBox(headGroup, 0.48, 0.045, 0.3, 0xfacc15, 0, 0.04, 0.05, { roughness: 0.42, metalness: 0.08 });
        addBox(headGroup, 0.16, 0.055, 0.08, 0xf97316, 0, 0.16, 0.05, { roughness: 0.4 });
      }
    } else if (cfg.hat === 'cap' || cfg.hat === 'guard') {
      const c = new THREE.Mesh(new THREE.CylinderGeometry(0.20, 0.19, 0.1, 12), new THREE.MeshStandardMaterial({ color: cfg.hat === 'guard' ? 0x0f172a : cfg.shirt }));
      c.position.y = 0.15; headGroup.add(c);
    } else if (cfg.hat === 'phones' || cfg.hat === 'antenna') {
      [-0.20, 0.20].forEach(hx => {
        addBox(headGroup, 0.06, 0.14, 0.12, 0x38bdf8, hx, 0.02, 0);
      });
      if (cfg.hat === 'antenna') {
        addBox(headGroup, 0.03, 0.22, 0.03, 0x818cf8, 0.18, 0.18, 0);
      }
    } else if (cfg.hat === 'glasses') {
      [-0.07, 0.07].forEach(gx => {
        const rim = new THREE.Mesh(new THREE.TorusGeometry(0.05, 0.012, 6, 12), new THREE.MeshBasicMaterial({ color: 0x1e293b }));
        rim.position.set(gx, 0.02, 0.19); headGroup.add(rim);
      });
    } else {
      addBox(headGroup, 0.39, 0.06, 0.39, cfg.color, 0, 0.12, 0);
    }
    bodyRig.add(headGroup);

    // Arms + Tools
    const leftArmPivot = new THREE.Group();
    leftArmPivot.position.set(-0.25, 0.70, 0);
    const lArm = new THREE.Mesh(new THREE.CapsuleGeometry(0.052, 0.22, 4, 8), shirtMat);
    lArm.position.y = -0.14; leftArmPivot.add(lArm);
    bodyRig.add(leftArmPivot);

    const rightArmPivot = new THREE.Group();
    rightArmPivot.position.set(0.25, 0.70, 0);
    const rArm = new THREE.Mesh(new THREE.CapsuleGeometry(0.052, 0.22, 4, 8), shirtMat);
    rArm.position.y = -0.14; rightArmPivot.add(rArm);
    bodyRig.add(rightArmPivot);

    if (cfg.tool === 'wrench' || cfg.tool === 'hammer' || cfg.tool === 'mallet') {
      addBox(rightArmPivot, 0.05, 0.04, 0.38, 0xcbd5e1, 0, -0.26, 0.16);
      if (cfg.tool === 'mallet') addBox(rightArmPivot, 0.12, 0.16, 0.12, 0xeab308, 0, -0.26, 0.35);
    } else if (cfg.tool === 'maintenance_hammer') {
      addBox(rightArmPivot, 0.055, 0.055, 0.42, 0x92400e, 0, -0.25, 0.2, { roughness: 0.72 });
      addBox(rightArmPivot, 0.3, 0.12, 0.14, 0x94a3b8, 0, -0.25, 0.43, { metalness: 0.82, roughness: 0.22 });
      addBox(rightArmPivot, 0.1, 0.16, 0.14, 0xfacc15, 0, -0.25, 0.43, { emissive: 0xf59e0b, emissiveIntensity: 0.25 });
    } else if (cfg.tool === 'brush' || cfg.tool === 'pointer' || cfg.tool === 'quill' || cfg.tool === 'wand') {
      addBox(rightArmPivot, 0.03, 0.03, 0.40, cfg.color, 0, -0.26, 0.18, { emissive: cfg.color, emissiveIntensity: 0.35 });
    } else if (cfg.tool === 'cube') {
      addBox(rightArmPivot, 0.16, 0.16, 0.16, 0x34d399, 0, -0.24, 0.20, { emissive: 0x10b981, emissiveIntensity: 0.5 });
    } else if (cfg.tool === 'shield') {
      addBox(leftArmPivot, 0.20, 0.26, 0.05, 0xef4444, -0.04, -0.20, 0.15);
    } else if (cfg.tool === 'extinguisher') {
      const ext = new THREE.Mesh(new THREE.CylinderGeometry(0.08, 0.08, 0.32, 10), new THREE.MeshStandardMaterial({ color: 0xdc2626 }));
      ext.position.set(0, -0.20, 0.20);
      rightArmPivot.add(ext);
    }

    // Zzz Sprite + Spray Puff (for bug_hunter!)
    const { texture: zzzTex } = makeCanvasTexture(128, 64, (ctx, w, h) => {
      ctx.fillStyle = '#fef3c7'; ctx.font = 'bold 34px sans-serif'; ctx.textAlign = 'center';
      ctx.fillText('Zzz', w / 2, 42);
    });
    const zzzSprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: zzzTex, transparent: true }));
    zzzSprite.scale.set(0.58, 0.28, 1);
    zzzSprite.visible = false;
    root.add(zzzSprite);

    const sprayMesh = new THREE.Mesh(
      new THREE.SphereGeometry(0.16, 8, 8),
      new THREE.MeshBasicMaterial({ color: 0xf8fafc, transparent: true, opacity: 0.6 })
    );
    sprayMesh.position.set(0.25, 0.65, 0.65);
    sprayMesh.visible = false;
    bodyRig.add(sprayMesh);

    scene.add(root);
    const maintenanceSparks = [];
    if (cfg.id === 'office_maintenance') {
      for (let index = 0; index < 5; index++) {
        const spark = new THREE.Mesh(
          new THREE.TetrahedronGeometry(0.055 + index % 2 * 0.025),
          new THREE.MeshBasicMaterial({ color: index % 2 === 0 ? 0xfbbf24 : 0xff7b00, transparent: true, opacity: 0.9 })
        );
        spark.position.set((index - 2) * 0.09, -0.25 + (index % 2) * 0.08, 0.56);
        spark.visible = false;
        rightArmPivot.add(spark);
        maintenanceSparks.push(spark);
      }
    }

    return { root, bodyRig, headGroup, leftArmPivot, rightArmPivot, leftLegPivot, rightLegPivot, shirtMat, zzzSprite, sprayMesh, maintenanceSparks };
  }

  const agents = {};
  SPECIALIST_CONFIGS.forEach((cfg, idx) => {
    const restSpot = REST_SPOTS[idx];
    const bunk = {
      ...BUNK_SLOTS[idx],
      sleep: restSpot.position.clone(),
      stand: new THREE.Vector3(restSpot.position.x, 0, restSpot.position.z),
      rotY: restSpot.rotY ?? BUNK_SLOTS[idx].rotY,
    };
    const rig = createSpecialistRig(cfg, idx);
    const racket = new THREE.Group();
    const racketRing = new THREE.Mesh(
      new THREE.TorusGeometry(0.17, 0.025, 6, 18),
      new THREE.MeshStandardMaterial({ color: idx % 2 ? 0x38bdf8 : 0xf97316, metalness: 0.3 })
    );
    racketRing.position.set(0, -0.12, 0.34);
    racket.add(racketRing);
    const racketHandle = new THREE.Mesh(
      new THREE.CylinderGeometry(0.025, 0.035, 0.42, 8),
      new THREE.MeshStandardMaterial({ color: 0x8b5a2b })
    );
    racketHandle.rotation.x = Math.PI / 2;
    racketHandle.position.set(0, -0.13, 0.62);
    racket.add(racketHandle);
    racket.visible = false;
    rig.rightArmPivot.add(racket);

    const fishingRod = new THREE.Group();
    const rodShaft = new THREE.Mesh(
      new THREE.CylinderGeometry(0.018, 0.035, 1.15, 8),
      new THREE.MeshStandardMaterial({ color: 0x7c3f1d })
    );
    rodShaft.rotation.x = Math.PI / 2;
    rodShaft.rotation.z = -0.18;
    rodShaft.position.set(0, -0.16, 0.55);
    fishingRod.add(rodShaft);
    fishingRod.visible = false;
    rig.rightArmPivot.add(fishingRod);

    const coffeeCup = new THREE.Mesh(
      new THREE.CylinderGeometry(0.07, 0.06, 0.16, 10),
      new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.34 })
    );
    coffeeCup.position.set(0, -0.28, 0.22);
    coffeeCup.visible = false;
    rig.leftArmPivot.add(coffeeCup);
    const fishingLine = new THREE.Mesh(
      new THREE.CylinderGeometry(0.008, 0.008, 1, 6),
      new THREE.MeshBasicMaterial({ color: 0xf8fafc, transparent: true, opacity: 0.8 })
    );
    fishingLine.visible = false;
    scene.add(fishingLine);
    const startsSleeping = restSpot.pose === 'sleep';
    rig.root.position.copy(restSpot.position);
    rig.root.rotation.y = restSpot.rotY || 0;
    registerCharacterForFollow(rig.root, cfg.id);

    agents[cfg.id] = {
      cfg,
      bunk,
      rig,
      restSpot,
      currentFloor: restSpot.floor,
      state: startsSleeping ? 'IDLE_SLEEP' : 'IDLE_LOUNGE',
      wantActive: false,
      activeFile: null,
      path: [],
      nextRestState: startsSleeping ? 'IDLE_SLEEP' : 'IDLE_LOUNGE',
      fasumSpot: null,
      fasumProps: { racket, fishingRod, coffeeCup, fishingLine },
      restTimer: 5 + idx * 1.8,
      walkPhase: idx * 0.7,
    };
  });

  function sendToRest(ag) {
    const stayInside = nextFasumSpot % 6 === 5;
    nextFasumSpot += 1;
    ag.fasumProps.racket.visible = false;
    ag.fasumProps.fishingRod.visible = false;
    ag.fasumProps.coffeeCup.visible = false;
    ag.fasumProps.fishingLine.visible = false;
    if (stayInside) {
      ag.fasumSpot = null;
      setFasumStatus(ag.cfg.id, 'Istirahat / Siap perintah');
      const target = ag.restSpot.position.clone();
      ag.nextRestState = ag.restSpot.pose === 'sleep' ? 'IDLE_SLEEP' : 'IDLE_LOUNGE';
      ag.path = ag.rig.root.position.z > 14
        ? routeFromFasum(ag.rig.root.position, ag.restSpot.floor, target)
        : findMultiFloorPath(ag.currentFloor, ag.rig.root.position, ag.restSpot.floor, target);
    } else {
      ag.fasumSpot = findAvailableFasumSpot(ag);
      ag.nextRestState = 'IDLE_FASUM';
      ag.path = ag.rig.root.position.z > 14
        ? routeAlongGarden(ag.rig.root.position, ag.fasumSpot.position)
        : routeToFasum(ag.currentFloor, ag.rig.root.position, ag.fasumSpot);
      setFasumStatus(ag.cfg.id, ag.fasumSpot.status);
    }
    ag.state = 'WALKING_TO_REST';
    ag.restTimer = 24 + Math.random() * 16;
  }

  const seniorQaConfig = {
    id: 'senior_qa',
    floor: 3,
    workPos: new THREE.Vector3(-12.2, FLOOR3_Y, -6.2 + LEVEL_Z_OFFSETS[3]),
    workFace: new THREE.Vector3(-12.2, FLOOR3_Y, -7.4),
    color: 0x39d353,
    shirt: 0xf0f6fc,
    pants: 0x1f2937,
    hat: 'glasses',
    tool: 'pointer',
  };
  seniorQaConfig.workFace.z += LEVEL_Z_OFFSETS[seniorQaConfig.floor];
  const seniorQaRig = createSpecialistRig(seniorQaConfig, SPECIALIST_CONFIGS.length);
  const seniorQaBedPosition = new THREE.Vector3(-17.5, FLOOR3_Y + 0.56, -8.3 + LEVEL_Z_OFFSETS[3]);
  const seniorQaBedStand = new THREE.Vector3(-15.65, FLOOR3_Y, -8.0 + LEVEL_Z_OFFSETS[3]);
  seniorQaRig.root.position.copy(seniorQaBedPosition);
  seniorQaRig.root.rotation.y = Math.PI;
  seniorQaRig.zzzSprite.visible = false;
  addBox(seniorQaRig.bodyRig, 0.42, 0.34, 0.18, 0x238636, 0, 0.58, 0.08, { metalness: 0.35 });
  addBox(seniorQaRig.headGroup, 0.37, 0.1, 0.1, 0x39d353, 0, 0.02, 0.2, { emissive: 0x238636, emissiveIntensity: 0.9 });
  addBox(seniorQaRig.headGroup, 0.19, 0.035, 0.11, 0xf0f6fc, 0, 0.02, 0.26, { emissive: 0x39d353, emissiveIntensity: 0.45 });
  registerCharacterForFollow(seniorQaRig.root, seniorQaConfig.id);
  const seniorQa = {
    cfg: seniorQaConfig,
    rig: seniorQaRig,
    auditTimer: 0,
    auditPulse: 0,
    state: 'SLEEPING',
    path: [],
    currentFloor: 3,
    patrolTimer: 25,
    route: [],
    routeIndex: 0,
    routeType: 'PATROL',
    pauseTimer: 0,
    walkPhase: 0,
  };

  const gitCourierConfig = {
    id: 'git_courier',
    floor: 1,
    workPos: GIT_COURIER_HOME.clone(),
    workFace: new THREE.Vector3(GIT_COURIER_HOME.x, 0, GIT_COURIER_HOME.z - 1),
    color: 0x2563eb,
    shirt: 0xf0f6fc,
    pants: 0x1d4ed8,
    hat: 'phones',
    tool: 'cube',
  };
  const gitCourierRig = createSpecialistRig(gitCourierConfig, SPECIALIST_CONFIGS.length + 2);
  const gitCourierLounge = new THREE.Vector3(26.0, FASUM_SURFACES.cafe, 33.0);
  gitCourierRig.root.position.copy(gitCourierLounge);
  gitCourierRig.root.rotation.y = Math.PI;
  gitCourierRig.zzzSprite.visible = false;
  const courierCoffeeCup = new THREE.Mesh(
    new THREE.CylinderGeometry(0.07, 0.06, 0.16, 10),
    new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.34 })
  );
  courierCoffeeCup.position.set(0, -0.28, 0.22);
  gitCourierRig.leftArmPivot.add(courierCoffeeCup);
  const courierBackpack = addBox(gitCourierRig.bodyRig, 0.5, 0.54, 0.25, 0x1d4ed8, 0, 0.66, -0.27, {
    emissive: 0x2563eb, emissiveIntensity: 0.75, metalness: 0.48,
  });
  addBox(gitCourierRig.bodyRig, 0.34, 0.28, 0.04, 0xbfdbfe, 0, 0.68, -0.405, {
    emissive: 0x60a5fa, emissiveIntensity: 0.9,
  });
  const courierPackage = new THREE.Group();
  courierPackage.position.set(0, 0.64, -0.48);
  addBox(courierPackage, 0.24, 0.2, 0.2, 0xdbeafe, -0.1, 0.12, 0);
  addBox(courierPackage, 0.24, 0.2, 0.2, 0x60a5fa, 0.12, 0.12, 0);
  addBox(courierPackage, 0.2, 0.18, 0.2, 0x93c5fd, 0, 0.3, 0);
  courierPackage.visible = false;
  gitCourierRig.bodyRig.add(courierPackage);
  registerCharacterForFollow(gitCourierRig.root, gitCourierConfig.id);
  const gitCourier = {
    cfg: gitCourierConfig,
    rig: gitCourierRig,
    state: 'IDLE',
    currentFloor: 1,
    path: [],
    route: [],
    routeIndex: 0,
    pauseTimer: 0,
    uploadTimer: 0,
    walkPhase: 0,
    commitMessage: '',
  };

  function drawGitTerminal(message, uploading = false) {
    if (!gitTerminalCtx || !gitTerminalTex) return;
    gitTerminalCtx.fillStyle = '#071a2c';
    gitTerminalCtx.fillRect(0, 0, 512, 288);
    gitTerminalCtx.strokeStyle = uploading ? '#38bdf8' : '#1d4ed8';
    gitTerminalCtx.lineWidth = 8;
    gitTerminalCtx.strokeRect(8, 8, 496, 272);
    gitTerminalCtx.fillStyle = '#bfdbfe';
    gitTerminalCtx.font = 'bold 26px monospace';
    gitTerminalCtx.textAlign = 'left';
    gitTerminalCtx.fillText('GITHUB CLOUD UPLINK', 28, 52);
    gitTerminalCtx.fillStyle = uploading ? '#7dd3fc' : '#60a5fa';
    gitTerminalCtx.font = '18px monospace';
    gitTerminalCtx.fillText(uploading ? 'UPLOADING CODE PACKAGES...' : 'LATEST COMMIT:', 28, 96);
    gitTerminalCtx.fillStyle = '#eff6ff';
    gitTerminalCtx.font = '16px monospace';
    gitTerminalCtx.fillText(String(message || 'Waiting for commit').slice(0, 42), 28, 132);
    gitTerminalCtx.fillText(String(message || '').slice(42, 84), 28, 158);
    gitTerminalTex.needsUpdate = true;
  }

  function triggerGitSync(commitMessage = '') {
    courierCoffeeCup.visible = false;
    gitCourier.commitMessage = String(commitMessage || 'Commit terbaru');
    gitCourier.route = [
      { floor: 2, position: new THREE.Vector3(-10.4, MEZZ_Y, -8.7 + LEVEL_Z_OFFSETS[2]) },
      { floor: 1, position: new THREE.Vector3(-0.5, 0, 6.2) },
      { floor: 1, position: GIT_COURIER_DOOR.clone() },
      { floor: 0, position: GIT_COURIER_HOME.clone() },
    ];
    gitCourier.routeIndex = 0;
    gitCourier.path = gitCourier.rig.root.position.z > 14
      ? routeFromFasum(gitCourier.rig.root.position, gitCourier.route[0].floor, gitCourier.route[0].position)
      : findBossPath(gitCourier.currentFloor, gitCourier.rig.root.position, gitCourier.route[0].floor, gitCourier.route[0].position);
    gitCourier.state = 'COLLECTING';
    gitCourier.pauseTimer = 0;
    gitCourier.uploadTimer = 0;
    courierPackage.visible = true;
    drawGitTerminal(gitCourier.commitMessage);
  }

  function advanceGitCourierRoute() {
    if (gitCourier.routeIndex >= gitCourier.route.length) {
      gitCourier.state = 'UPLOADING';
      gitCourier.uploadTimer = 4.5;
      drawGitTerminal(gitCourier.commitMessage, true);
      return;
    }

    const destination = gitCourier.route[gitCourier.routeIndex];
    gitCourier.path = destination.floor === 0
      ? [destination.position.clone()]
      : findBossPath(
        gitCourier.currentFloor,
        gitCourier.rig.root.position,
        destination.floor,
        destination.position
      );
    gitCourier.state = 'COLLECTING';
  }

  const officeMaintenanceConfig = {
    id: 'office_maintenance',
    floor: 1,
    workPos: new THREE.Vector3(19.2, 0, 4.25),
    workFace: new THREE.Vector3(19.2, 0, 3.15),
    color: 0xfbbf24,
    shirt: 0xf97316,
    pants: 0x334155,
    hat: 'helmet',
    tool: 'maintenance_hammer',
  };
  const officeMaintenanceRig = createSpecialistRig(officeMaintenanceConfig, SPECIALIST_CONFIGS.length + 1);
  const officeMaintenanceLounge = new THREE.Vector3(25.8, FASUM_SURFACES.cafe, 29.1);
  officeMaintenanceRig.root.position.copy(officeMaintenanceLounge);
  officeMaintenanceRig.root.rotation.y = Math.PI;
  officeMaintenanceRig.zzzSprite.visible = false;
  const maintenanceCoffeeCup = new THREE.Mesh(
    new THREE.CylinderGeometry(0.07, 0.06, 0.16, 10),
    new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.34 })
  );
  maintenanceCoffeeCup.position.set(0, -0.28, 0.22);
  officeMaintenanceRig.leftArmPivot.add(maintenanceCoffeeCup);
  registerCharacterForFollow(officeMaintenanceRig.root, officeMaintenanceConfig.id);
  const officeMaintenance = {
    cfg: officeMaintenanceConfig,
    rig: officeMaintenanceRig,
    path: [],
    currentFloor: 1,
    targetFloor: 1,
    targetPosition: null,
    filename: '',
    area: 'general',
    activeUntil: 0,
    mode: 'IDLE_FASUM',
    walkPhase: 0,
  };
  const maintenanceSparkLight = new THREE.PointLight(0xffa31a, 0, 2.2);
  maintenanceSparkLight.position.set(0, -0.22, 0.62);
  officeMaintenanceRig.rightArmPivot.add(maintenanceSparkLight);

  const qaScanBeams = Array.from({ length: 18 }, (_, index) => {
    const material = new THREE.MeshBasicMaterial({
      color: index % 2 === 0 ? 0x39d353 : 0x38bdf8,
      transparent: true,
      opacity: 0.28,
      depthWrite: false,
    });
    const beam = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.035, 1, 7, 1, true), material);
    beam.visible = false;
    scene.add(beam);
    return beam;
  });
  const confettiCount = 150;
  const confettiMesh = new THREE.InstancedMesh(
    new THREE.BoxGeometry(0.16, 0.24, 0.05),
    new THREE.MeshStandardMaterial({ roughness: 0.42, metalness: 0.12 }),
    confettiCount
  );
  confettiMesh.instanceMatrix.setUsage(THREE.DynamicDrawUsage);
  confettiMesh.frustumCulled = false;
  confettiMesh.visible = false;
  scene.add(confettiMesh);
  const confettiParticles = Array.from({ length: confettiCount }, () => ({
    position: new THREE.Vector3(),
    velocity: new THREE.Vector3(),
    rotation: new THREE.Euler(),
    spin: new THREE.Vector3(),
    age: 0,
    lifetime: 0,
  }));
  const confettiDummy = new THREE.Object3D();
  const confettiPalette = [0x58a6ff, 0xf0f6fc, 0x39d353, 0xfbbf24, 0xec4899, 0xa855f7, 0xf97316];
  confettiParticles.forEach((particle, index) => {
    confettiMesh.setColorAt(index, new THREE.Color(confettiPalette[index % confettiPalette.length]));
    confettiDummy.position.set(0, 0, 0);
    confettiDummy.scale.setScalar(0);
    confettiDummy.updateMatrix();
    confettiMesh.setMatrixAt(index, confettiDummy.matrix);
    particle.age = 100;
  });
  confettiMesh.instanceMatrix.needsUpdate = true;
  if (confettiMesh.instanceColor) confettiMesh.instanceColor.needsUpdate = true;

  function celebrateTests() {
    const origin = new THREE.Vector3(0, MEZZ_Y + 1.8, -4.7);
    confettiParticles.forEach(particle => {
      particle.position.copy(origin).add(new THREE.Vector3(
        (Math.random() - 0.5) * 1.2,
        Math.random() * 0.7,
        (Math.random() - 0.5) * 1.2
      ));
      particle.velocity.set(
        (Math.random() - 0.5) * 5.2,
        3.2 + Math.random() * 5.8,
        (Math.random() - 0.5) * 5.2
      );
      particle.rotation.set(Math.random() * Math.PI, Math.random() * Math.PI, Math.random() * Math.PI);
      particle.spin.set((Math.random() - 0.5) * 10, (Math.random() - 0.5) * 10, (Math.random() - 0.5) * 10);
      particle.age = 0;
      particle.lifetime = 4.5 + Math.random() * 1.5;
    });
    confettiMesh.visible = true;
    notifyWorkDone();
  }

  function triggerSecurityAudit() {
    seniorQa.auditTimer = Math.max(seniorQa.auditTimer, 12);
    seniorQa.auditPulse += 1;
    if (seniorQa.state !== 'AUDIT_TRAVEL' && seniorQa.state !== 'AUDITING') {
      seniorQa.route = [];
      seniorQa.path = seniorQa.rig.root.position.z > 14
        ? routeFromFasum(seniorQa.rig.root.position, 3, seniorQa.cfg.workPos)
        : findBossPath(seniorQa.currentFloor, seniorQa.rig.root.position, 3, seniorQa.cfg.workPos);
      seniorQa.state = 'AUDIT_TRAVEL';
    }
  }

  function startSeniorQaPatrol() {
    seniorQa.route = [
      { floor: 3, position: new THREE.Vector3(9.2, FLOOR3_Y, -8.5 + LEVEL_Z_OFFSETS[3]) },
      { floor: 2, position: new THREE.Vector3(-10.2, MEZZ_Y, -8.2 + LEVEL_Z_OFFSETS[2]) },
      { floor: 1, position: new THREE.Vector3(-0.2, 0, 6.2) },
      { floor: 1, position: SENIOR_QA_PRAYER_SPOT.position.clone(), outdoor: true },
      { floor: 3, position: seniorQaBedStand.clone() },
    ];
    seniorQa.routeIndex = 0;
    seniorQa.routeType = 'PATROL';
    seniorQa.path = seniorQa.route[0].outdoor
      ? routeToFasum(seniorQa.currentFloor, seniorQa.rig.root.position, SENIOR_QA_PRAYER_SPOT)
      : findBossPath(seniorQa.currentFloor, seniorQa.rig.root.position, seniorQa.route[0].floor, seniorQa.route[0].position);
    seniorQa.state = 'PATROL_TRAVEL';
  }

  function returnSeniorQaToBed() {
    seniorQa.route = [{ floor: 3, position: seniorQaBedStand.clone() }];
    seniorQa.routeIndex = 0;
    seniorQa.routeType = 'REST';
    seniorQa.path = seniorQa.rig.root.position.z > 14
      ? routeFromFasum(seniorQa.rig.root.position, 3, seniorQaBedStand)
      : findBossPath(seniorQa.currentFloor, seniorQa.rig.root.position, 3, seniorQaBedStand);
    seniorQa.state = 'RETURNING_TO_BED';
  }

  function advanceSeniorQaRoute() {
    if (seniorQa.routeIndex >= seniorQa.route.length) {
      seniorQa.state = 'SLEEPING';
      seniorQa.currentFloor = 3;
      seniorQa.rig.root.position.copy(seniorQaBedPosition);
      seniorQa.patrolTimer = 25;
      return;
    }

    const destination = seniorQa.route[seniorQa.routeIndex];
    if (seniorQa.rig.root.position.z > 14 && !destination.outdoor) {
      seniorQa.path = routeFromFasum(seniorQa.rig.root.position, destination.floor, destination.position);
    } else if (destination.outdoor) {
      seniorQa.path = routeToFasum(seniorQa.currentFloor, seniorQa.rig.root.position, SENIOR_QA_PRAYER_SPOT);
    } else {
      seniorQa.path = findBossPath(seniorQa.currentFloor, seniorQa.rig.root.position, destination.floor, destination.position);
    }
    seniorQa.state = seniorQa.routeType === 'PATROL' ? 'PATROL_TRAVEL' : 'RETURNING_TO_BED';
  }

  function setSpecialistWork(roleId, filename, isNewStart = false) {
    const ag = agents[roleId];
    if (!ag) return;
    ag.activeFile = filename;
    if (isNewStart) {
      triggerBossWorkReaction(roleId, filename);
    }
    if (allHands.active) {
      ag.wantActive = true;
      return;
    }
    if (ag.wantActive && (ag.state === 'WORKING' || ag.state === 'WALKING_TO_WORK')) return;
    ag.wantActive = true;
    if (ag.state === 'IDLE_SLEEP') {
      ag.rig.root.position.copy(ag.bunk.stand);
      ag.rig.bodyRig.rotation.set(0, 0, 0);
      ag.rig.bodyRig.position.set(0, 0, 0);
      ag.rig.zzzSprite.visible = false;
      ag.currentFloor = 1;
    }
    ag.fasumProps.racket.visible = false;
    ag.fasumProps.fishingRod.visible = false;
    ag.fasumProps.coffeeCup.visible = false;
    ag.fasumProps.fishingLine.visible = false;
    ag.rig.bodyRig.rotation.set(0, 0, 0);
    ag.rig.bodyRig.position.set(0, 0, 0);
    ag.path = ag.rig.root.position.z > 14
      ? routeFromFasum(ag.rig.root.position, ag.cfg.floor, ag.cfg.workPos)
      : findMultiFloorPath(ag.currentFloor, ag.rig.root.position, ag.cfg.floor, ag.cfg.workPos);
    ag.state = 'WALKING_TO_WORK';
  }

  function setSpecialistIdle(roleId, wasActive = false) {
    const ag = agents[roleId];
    if (!ag) return;
    if (allHands.active) {
      ag.wantActive = false;
      ag.activeFile = null;
      return;
    }
    if (!ag.wantActive) return;
    ag.wantActive = false;
    ag.activeFile = null;
    sendToRest(ag);
    if (wasActive) {
      const remaining = Object.values(agents).some(a => a.wantActive);
      if (!remaining) notifyWorkDone();
    }
  }

  // ─────────────────────────────────────────────────────────────
  //  7B. 3 AI BOSSES / MANAGERS ON FLOOR 3 + ENERGY BEAMS + PATROL
  // ─────────────────────────────────────────────────────────────
  const BOSS_CONFIGS = [
    {
      id: 'antigravity',
      name: 'Boss Antigravity',
      hex: '#a855f7',
      beamHex: 0x22d3ee,
      beamColor: 0xa855f7,
      suitColor: 0x3b0764,
      tieColor: 0x22d3ee,
      pantsColor: 0x1e1b4b,
      crownColor: 0xc084fc,
      skinColor: 0xffd6b3,
      deskStandPos: new THREE.Vector3(-8.2, FLOOR3_Y, -8.85),
      deskFacePos:  new THREE.Vector3(-8.2, FLOOR3_Y, -5.0),
      tabletPos:    new THREE.Vector3(-8.2, FLOOR3_Y + 0.90, -7.38),
      loungeStand:  new THREE.Vector3(7.8,  FLOOR3_Y, -8.55),
      loungeLie:    new THREE.Vector3(7.8,  FLOOR3_Y + 0.58, -9.95),
      loungeRotY:   0,
      balconyPos:   new THREE.Vector3(8.2,  FLOOR3_Y, -5.45),
      balconyRotY:  0,
    },
    {
      id: 'kilocode',
      name: 'Boss Kilo Code',
      hex: '#f97316',
      beamHex: 0xfbbf24,
      beamColor: 0xf97316,
      suitColor: 0x451a03,
      tieColor: 0xfbbf24,
      pantsColor: 0x1c1917,
      crownColor: 0xf59e0b,
      skinColor: 0xf7c59f,
      deskStandPos: new THREE.Vector3(-0.8, FLOOR3_Y, -8.85),
      deskFacePos:  new THREE.Vector3(-0.8, FLOOR3_Y, -5.0),
      tabletPos:    new THREE.Vector3(-0.8, FLOOR3_Y + 0.90, -7.38),
      loungeStand:  new THREE.Vector3(11.4, FLOOR3_Y, -8.85),
      loungeLie:    new THREE.Vector3(11.4, FLOOR3_Y + 0.60, -10.1),
      loungeRotY:   Math.PI / 2,
      balconyPos:   new THREE.Vector3(11.8, FLOOR3_Y, -5.45),
      balconyRotY:  0,
    },
    {
      id: 'copilot',
      name: 'Boss Copilot',
      hex: '#58a6ff',
      beamHex: 0xf0f6fc,
      beamColor: 0x0969da,
      suitColor: 0x1f6feb,
      tieColor: 0xf0f6fc,
      pantsColor: 0x0d1117,
      crownColor: 0x58a6ff,
      skinColor: 0xf7c59f,
      deskStandPos: new THREE.Vector3(7.3, FLOOR3_Y, -8.85),
      deskFacePos:  new THREE.Vector3(7.3, FLOOR3_Y, -5.0),
      tabletPos:    new THREE.Vector3(7.3, FLOOR3_Y + 0.90, -7.38),
      loungeStand:  new THREE.Vector3(7.4, FLOOR3_Y, -5.35),
      loungeLie:    new THREE.Vector3(7.4, FLOOR3_Y + 0.66, -6.35),
      loungeRotY:   0,
      balconyPos:   new THREE.Vector3(7.4, FLOOR3_Y, -5.35),
      balconyRotY:  0,
    },
  ];
  BOSS_CONFIGS.forEach(cfg => {
    ['deskStandPos', 'deskFacePos', 'tabletPos', 'loungeStand', 'loungeLie', 'balconyPos'].forEach(key => {
      cfg[key].z += LEVEL_Z_OFFSETS[3];
    });
  });

  function createBossRig(cfg) {
    const root = new THREE.Group();
    const bodyRig = new THREE.Group();
    bodyRig.scale.setScalar(1.16);
    root.add(bodyRig);

    const skinMat = new THREE.MeshStandardMaterial({ color: cfg.skinColor, roughness: 0.6 });
    const suitMat = new THREE.MeshStandardMaterial({ color: cfg.suitColor, roughness: 0.45, metalness: 0.15 });
    const legMat  = new THREE.MeshStandardMaterial({ color: cfg.pantsColor, roughness: 0.65 });
    const trimMat = new THREE.MeshStandardMaterial({ color: cfg.tieColor, emissive: cfg.beamColor, emissiveIntensity: 0.35 });

    // Legs
    const leftLegPivot = new THREE.Group();
    leftLegPivot.position.set(-0.11, 0.36, 0);
    const lLeg = new THREE.Mesh(new THREE.CapsuleGeometry(0.065, 0.22, 4, 8), legMat);
    lLeg.position.y = -0.17; lLeg.castShadow = true;
    leftLegPivot.add(lLeg);
    bodyRig.add(leftLegPivot);

    const rightLegPivot = new THREE.Group();
    rightLegPivot.position.set(0.11, 0.36, 0);
    const rLeg = new THREE.Mesh(new THREE.CapsuleGeometry(0.065, 0.22, 4, 8), legMat);
    rLeg.position.y = -0.17; rLeg.castShadow = true;
    rightLegPivot.add(rLeg);
    bodyRig.add(rightLegPivot);

    // Executive Blazer Torso + Glowing Tie
    const torso = new THREE.Mesh(new THREE.CapsuleGeometry(0.21, 0.32, 6, 10), suitMat);
    torso.position.y = 0.59; torso.castShadow = true;
    bodyRig.add(torso);
    const tie = new THREE.Mesh(new THREE.BoxGeometry(0.07, 0.24, 0.04), trimMat);
    tie.position.set(0, 0.62, 0.21);
    bodyRig.add(tie);

    // Head + Glowing VIP Visor & Crown
    const headGroup = new THREE.Group();
    headGroup.position.y = 1.02;
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.20, 12, 12), skinMat);
    head.castShadow = true;
    headGroup.add(head);
    // Glowing tech glasses / eyes
    addBox(headGroup, 0.28, 0.07, 0.08, 0x0f172a, 0, 0.03, 0.17);
    addBox(headGroup, 0.22, 0.03, 0.09, cfg.tieColor, 0, 0.03, 0.18, { emissive: cfg.tieColor, emissiveIntensity: 0.9 });
    // Golden/Neon Boss Crown
    const crownBase = new THREE.Mesh(
      new THREE.CylinderGeometry(0.17, 0.15, 0.08, 6),
      new THREE.MeshStandardMaterial({ color: cfg.crownColor, emissive: cfg.beamColor, emissiveIntensity: 0.45, metalness: 0.7 })
    );
    crownBase.position.set(0, 0.21, 0);
    headGroup.add(crownBase);
    bodyRig.add(headGroup);

    // Arms
    const leftArmPivot = new THREE.Group();
    leftArmPivot.position.set(-0.27, 0.73, 0);
    const lArm = new THREE.Mesh(new THREE.CapsuleGeometry(0.055, 0.24, 4, 8), suitMat);
    lArm.position.y = -0.15; leftArmPivot.add(lArm);
    // Coffee Mug in Left Hand (visible when idle)
    const coffeeMug = new THREE.Group();
    coffeeMug.position.set(0, -0.26, 0.14);
    const cup = new THREE.Mesh(
      new THREE.CylinderGeometry(0.065, 0.055, 0.13, 10),
      new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.3 })
    );
    const coffeeTop = new THREE.Mesh(
      new THREE.CylinderGeometry(0.058, 0.058, 0.02, 10),
      new THREE.MeshBasicMaterial({ color: 0x451a03 })
    );
    coffeeTop.position.y = 0.06;
    coffeeMug.add(cup, coffeeTop);
    leftArmPivot.add(coffeeMug);
    bodyRig.add(leftArmPivot);

    const rightArmPivot = new THREE.Group();
    rightArmPivot.position.set(0.27, 0.73, 0);
    const rArm = new THREE.Mesh(new THREE.CapsuleGeometry(0.055, 0.24, 4, 8), suitMat);
    rArm.position.y = -0.15; rightArmPivot.add(rArm);
    // Megaphone in Right Hand (visible when commanding)
    const megaphone = new THREE.Group();
    megaphone.position.set(0, -0.25, 0.20);
    addBox(megaphone, 0.06, 0.06, 0.12, 0x1e293b, 0, 0, -0.06);
    const cone = new THREE.Mesh(
      new THREE.ConeGeometry(0.11, 0.22, 12, 1, true),
      new THREE.MeshStandardMaterial({ color: cfg.crownColor, emissive: cfg.beamColor, emissiveIntensity: 0.35, side: THREE.DoubleSide })
    );
    cone.rotation.x = -Math.PI / 2;
    cone.position.z = 0.08;
    megaphone.add(cone);
    megaphone.visible = false;
    rightArmPivot.add(megaphone);
    bodyRig.add(rightArmPivot);

    scene.add(root);
    return { root, bodyRig, headGroup, leftArmPivot, rightArmPivot, leftLegPivot, rightLegPivot, coffeeMug, megaphone };
  }

  const bosses = {};
  BOSS_CONFIGS.forEach((cfg, idx) => {
    const rig = createBossRig(cfg);
    registerCharacterForFollow(rig.root, cfg.id);
    const startBalcony = idx === 0;
    rig.root.position.copy(startBalcony ? cfg.balconyPos : cfg.loungeLie);
    rig.root.rotation.y = startBalcony ? cfg.balconyRotY : cfg.loungeRotY;

    bosses[cfg.id] = {
      cfg,
      rig,
      currentFloor: 3,
      wantActive: false,
      state: startBalcony ? 'IDLE_BALCONY' : 'IDLE_SOFA_LIE',
      nextIdleState: startBalcony ? 'IDLE_BALCONY' : 'IDLE_SOFA_LIE',
      idleTimer: 10 + idx * 4,
      path: [],
      walkPhase: idx * 1.1,
      patrolTimer: 15 + Math.random() * 5,
      inspectTimer: 0,
      inspectTargetId: null,
      inspectPos: null,
      inspectFacePos: null,
      pillMsg: null,
      pillTimer: 0,
      pillAlert: false,
      panicTimer: 0,
      clapTimer: 0,
      megaphoneTimer: 0,
    };
  });

  function createCeoRig() {
    const root = new THREE.Group();
    const bodyRig = new THREE.Group();
    root.add(bodyRig);
    const skinMat = new THREE.MeshStandardMaterial({ color: 0xf2c4a0, roughness: 0.62 });
    const suitMat = new THREE.MeshStandardMaterial({ color: 0x111217, roughness: 0.38, metalness: 0.18 });
    const goldMat = new THREE.MeshStandardMaterial({ color: 0xfbbf24, roughness: 0.28, metalness: 0.78, emissive: 0x8a5a08, emissiveIntensity: 0.32 });
    const pantsMat = new THREE.MeshStandardMaterial({ color: 0x171923, roughness: 0.66 });
    const leftLegPivot = new THREE.Group();
    leftLegPivot.position.set(-0.11, 0.35, 0);
    const rightLegPivot = new THREE.Group();
    rightLegPivot.position.set(0.11, 0.35, 0);
    [leftLegPivot, rightLegPivot].forEach((pivot, index) => {
      const leg = new THREE.Mesh(new THREE.CapsuleGeometry(0.07, 0.22, 4, 8), pantsMat);
      leg.position.y = -0.16;
      leg.castShadow = true;
      pivot.add(leg);
      bodyRig.add(pivot);
      if (index === 0) leftLegPivot.userData.leg = leg;
      else rightLegPivot.userData.leg = leg;
    });
    const torso = new THREE.Mesh(new THREE.CapsuleGeometry(0.22, 0.34, 6, 10), suitMat);
    torso.position.y = 0.6;
    torso.castShadow = true;
    bodyRig.add(torso);
    addBox(bodyRig, 0.08, 0.38, 0.045, 0xfbbf24, 0, 0.59, 0.205, { mat: goldMat });
    addBox(bodyRig, 0.1, 0.11, 0.06, 0xffd166, 0.13, 0.74, 0.17, { mat: goldMat });
    const headGroup = new THREE.Group();
    headGroup.position.y = 1.03;
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.2, 14, 12), skinMat);
    head.castShadow = true;
    headGroup.add(head);
    addBox(headGroup, 0.26, 0.035, 0.06, 0x111827, 0, 0.035, 0.18);
    const crownBase = new THREE.Mesh(new THREE.CylinderGeometry(0.16, 0.18, 0.08, 8), goldMat);
    crownBase.position.y = 0.19;
    headGroup.add(crownBase);
    [-0.11, -0.055, 0, 0.055, 0.11].forEach(x => {
      const point = new THREE.Mesh(new THREE.ConeGeometry(0.035, 0.13, 5), goldMat);
      point.position.set(x, 0.28, 0);
      headGroup.add(point);
    });
    bodyRig.add(headGroup);
    const leftArmPivot = new THREE.Group();
    leftArmPivot.position.set(-0.27, 0.72, 0);
    const rightArmPivot = new THREE.Group();
    rightArmPivot.position.set(0.27, 0.72, 0);
    [leftArmPivot, rightArmPivot].forEach(pivot => {
      const arm = new THREE.Mesh(new THREE.CapsuleGeometry(0.055, 0.24, 4, 8), suitMat);
      arm.position.y = -0.15;
      pivot.add(arm);
      bodyRig.add(pivot);
    });
    const coffeeMug = new THREE.Group();
    coffeeMug.position.set(0, -0.26, 0.15);
    const mug = new THREE.Mesh(new THREE.CylinderGeometry(0.065, 0.055, 0.14, 10), new THREE.MeshStandardMaterial({ color: 0xf8fafc, roughness: 0.32 }));
    const coffee = new THREE.Mesh(new THREE.CylinderGeometry(0.057, 0.057, 0.018, 10), new THREE.MeshBasicMaterial({ color: 0x451a03 }));
    coffee.position.y = 0.075;
    coffeeMug.add(mug, coffee);
    leftArmPivot.add(coffeeMug);
    const megaphone = new THREE.Mesh(new THREE.ConeGeometry(0.12, 0.28, 10), goldMat);
    megaphone.rotation.x = -Math.PI / 2;
    megaphone.position.set(0, -0.24, 0.3);
    megaphone.visible = false;
    rightArmPivot.add(megaphone);
    scene.add(root);
    return { root, bodyRig, headGroup, leftArmPivot, rightArmPivot, leftLegPivot, rightLegPivot, coffeeMug, megaphone };
  }

  const CEO_POSITIONS = {
    desk: new THREE.Vector3(17.45, FLOOR3_Y, -9.35 + LEVEL_Z_OFFSETS[3]),
    sofa: new THREE.Vector3(21.55, FLOOR3_Y, -9.72 + LEVEL_Z_OFFSETS[3]),
    balcony: new THREE.Vector3(24.1, FLOOR3_Y, -8.3 + LEVEL_Z_OFFSETS[3]),
  };
  const ceoRig = createCeoRig();
  const ceo = {
    rig: ceoRig,
    name: window._hqState?.ceoName || 'Muhammad Fadhil Mumin',
    mode: 'idle',
    path: [],
    currentFloor: 3,
    walkPhase: 0,
  };
  ceoRig.root.position.copy(CEO_POSITIONS.sofa);
  registerCharacterForFollow(ceoRig.root, 'ceo');
  const allHands = { active: false };

  // Energy Beam Pool (16 beams per Boss: 15 specialists + 1 urgent error beam)
  const UP_AXIS = new THREE.Vector3(0, 1, 0);
  const tmpBeamDir = new THREE.Vector3();
  const bossBeams = {};
  BOSS_CONFIGS.forEach(cfg => {
    bossBeams[cfg.id] = [];
    for (let i = 0; i < 16; i++) {
      const mat = new THREE.MeshBasicMaterial({
        color: i === 15 ? 0xf43f5e : cfg.beamColor,
        transparent: true,
        opacity: 0.42,
        depthWrite: false,
      });
      const mesh = new THREE.Mesh(new THREE.CylinderGeometry(0.022, 0.036, 1, 8, 1, true), mat);
      mesh.visible = false;
      scene.add(mesh);

      const coreMat = new THREE.MeshBasicMaterial({
        color: i === 15 ? 0xfef08a : cfg.beamHex,
        transparent: true,
        opacity: 0.85,
        depthWrite: false,
      });
      const orb = new THREE.Mesh(new THREE.SphereGeometry(0.075, 8, 8), coreMat);
      orb.visible = false;
      scene.add(orb);

      bossBeams[cfg.id].push({ mesh, orb, mat });
    }
  });

  function showBossPill(bossId, msg, duration = 2.8, isAlert = false) {
    const b = bosses[bossId];
    if (!b) return;
    b.pillMsg = msg;
    b.pillTimer = duration;
    b.pillAlert = isAlert;
  }

  function sendBossToRest(b) {
    const restChoice = Math.random();
    if (restChoice < 0.28) {
      b.fasumSpot = null;
      b.nextIdleState = 'IDLE_SOFA_LIE';
      b.path = b.rig.root.position.z > 14
        ? routeFromFasum(b.rig.root.position, 3, b.cfg.loungeStand)
        : findBossPath(b.currentFloor, b.rig.root.position, 3, b.cfg.loungeStand);
    } else if (restChoice < 0.5) {
      b.fasumSpot = null;
      b.nextIdleState = 'IDLE_BALCONY';
      b.path = b.rig.root.position.z > 14
        ? routeFromFasum(b.rig.root.position, 3, b.cfg.balconyPos)
        : findBossPath(b.currentFloor, b.rig.root.position, 3, b.cfg.balconyPos);
    } else {
      const spotIndex = { antigravity: 10, kilocode: 4, copilot: 7 }[b.cfg.id] || 10;
      b.fasumSpot = findAvailableFasumSpot(b, spotIndex);
      b.nextIdleState = 'IDLE_FASUM';
      b.path = b.rig.root.position.z > 14
        ? routeAlongGarden(b.rig.root.position, b.fasumSpot.position)
        : routeToFasum(b.currentFloor, b.rig.root.position, b.fasumSpot);
    }
    b.state = 'WALKING_TO_IDLE';
    b.idleTimer = 11 + Math.random() * 6;
  }

  function wakeBossFromIdle(b) {
    if (b.state === 'IDLE_SOFA_LIE') {
      b.rig.root.position.copy(b.cfg.loungeStand);
      b.rig.bodyRig.rotation.set(0, 0, 0);
      b.rig.bodyRig.position.set(0, 0, 0);
      b.currentFloor = 3;
    }
  }

  function setBossWanted(bossId, active) {
    const b = bosses[bossId];
    if (!b || b.wantActive === active) return;
    b.wantActive = active;
    if (allHands.active) return;
    if (active) {
      wakeBossFromIdle(b);
      b.path = b.rig.root.position.z > 14
        ? routeFromFasum(b.rig.root.position, 3, b.cfg.deskStandPos)
        : findBossPath(b.currentFloor, b.rig.root.position, 3, b.cfg.deskStandPos);
      b.state = 'WALKING_TO_DESK';
      b.patrolTimer = 15 + Math.random() * 5;
      if (!b.pillMsg) showBossPill(bossId, '⚡ Siap Komando!', 2.4);
    } else {
      sendBossToRest(b);
      if (b.clapTimer <= 0 && !b.pillMsg) {
        showBossPill(bossId, '☕ Santai VIP ah', 2.0);
      }
    }
  }

  let currentBossSync = { mode: 'auto', lastSelectedBoss: 'antigravity', laravelLogActive: false };

  function syncBossState(payload) {
    currentBossSync = { ...currentBossSync, ...payload };
    const { mode, lastSelectedBoss, agentFolderActive, projectActive } = currentBossSync;

    let wantAg = false;
    let wantKc = false;
    let wantCopilot = false;

    if (mode === 'antigravity') {
      wantAg = true;
    } else if (mode === 'kilocode') {
      wantKc = true;
    } else if (mode === 'copilot') {
      wantCopilot = true;
    } else if (mode === 'all' || mode === 'both') {
      wantAg = true;
      wantKc = true;
      wantCopilot = true;
    } else {
      // Otomatis mode:
      // 1. Jika ada aktivitas folder .agent/ -> Boss Antigravity aktif
      // 2. Jika ada perubahan file proyek umum (atau simulasi) tanpa .agent/ -> bangunkan Bos terakhir dipilih
      if (agentFolderActive) {
        wantAg = true;
      } else if (projectActive) {
        if (lastSelectedBoss === 'kilocode') wantKc = true;
        else if (lastSelectedBoss === 'copilot') wantCopilot = true;
        else if (lastSelectedBoss === 'all' || lastSelectedBoss === 'both') { wantAg = true; wantKc = true; wantCopilot = true; }
        else wantAg = true;
      }
    }

    setBossWanted('antigravity', wantAg);
    setBossWanted('kilocode', wantKc);
    setBossWanted('copilot', wantCopilot);
  }

  function setCeoMode(mode) {
    if (ceo.mode === mode && ceo.path.length > 0) return;
    ceo.mode = mode;
    const root = ceo.rig.root;
    const target = mode === 'meeting' ? outdoorFasum.meetingStage : (mode === 'monitoring' ? CEO_POSITIONS.desk : CEO_POSITIONS.sofa);
    if (mode === 'meeting') {
      ceo.path = root.position.z > 14
        ? routeAlongGarden(root.position, target)
        : routeToFasum(ceo.currentFloor, root.position, { position: target });
    } else {
      ceo.path = root.position.z > 14
        ? routeFromFasum(root.position, 3, target)
        : findBossPath(ceo.currentFloor, root.position, 3, target);
    }
  }

  function updateCeoMode() {
    const teamWorking = Object.values(agents).some(agent => agent.wantActive)
      || Object.values(bosses).some(boss => boss.wantActive);
    const desiredMode = allHands.active ? 'meeting' : (teamWorking ? 'monitoring' : 'idle');
    if (desiredMode !== ceo.mode) setCeoMode(desiredMode);
  }

  function setCeoName(name) {
    ceo.name = String(name || 'Muhammad Fadhil Mumin').trim().slice(0, 48) || 'Muhammad Fadhil Mumin';
    drawCeoPlaque(ceo.name);
  }

  function setUniformColor(color) {
    if (!/^#[0-9a-f]{6}$/i.test(color)) {
      throw new TypeError('Warna seragam harus berupa kode hex enam digit.');
    }
    Object.values(agents).forEach(agent => agent.rig.shirtMat.color.set(color));
  }

  function getMeetingPath(root, currentFloor, target) {
    const path = root.position.z > 14
      ? routeAlongGarden(root.position, target)
      : routeToFasum(currentFloor, root.position, { position: target });
    if (target.x < -9 && target.z < 37) {
      path.splice(
        -2,
        2,
        new THREE.Vector3(0, FASUM_SURFACES.path, 35),
        new THREE.Vector3(-10, FASUM_SURFACES.path, 35),
        new THREE.Vector3(-10, FASUM_SURFACES.path, target.z),
        target.clone()
      );
    }
    return path;
  }

  function startAllHands() {
    if (allHands.active) return;
    allHands.active = true;
    let slot = 0;
    const meetingTarget = index => new THREE.Vector3(
      -25 + (index % 6) * 2.0,
      FASUM_SURFACES.lawn,
      33.5 + Math.floor(index / 6) * 1.6
    );
    Object.values(agents).forEach(agent => {
      const root = agent.rig.root;
      agent.meetingSnapshot = {
        state: agent.state,
        currentFloor: agent.currentFloor,
        position: root.position.clone(),
        rotationY: root.rotation.y,
        fasumSpot: agent.fasumSpot,
      };
      agent.meetingTarget = meetingTarget(slot++);
      agent.fasumSpot = null;
      agent.fasumProps.racket.visible = false;
      agent.fasumProps.fishingRod.visible = false;
      agent.fasumProps.coffeeCup.visible = false;
      agent.fasumProps.fishingLine.visible = false;
      agent.path = getMeetingPath(root, agent.currentFloor, agent.meetingTarget);
      agent.nextRestState = 'ALL_HANDS';
      agent.state = 'WALKING_TO_REST';
    });
    Object.values(bosses).forEach(boss => {
      const root = boss.rig.root;
      boss.meetingSnapshot = {
        state: boss.state,
        currentFloor: boss.currentFloor,
        position: root.position.clone(),
        rotationY: root.rotation.y,
      };
      boss.meetingTarget = meetingTarget(slot++);
      boss.fasumSpot = null;
      boss.path = getMeetingPath(root, boss.currentFloor, boss.meetingTarget);
      boss.nextIdleState = 'ALL_HANDS';
      boss.state = 'WALKING_TO_IDLE';
    });
    setCeoMode('meeting');
  }

  function endAllHands() {
    allHands.active = false;
    Object.values(agents).forEach(agent => {
      const root = agent.rig.root;
      const snapshot = agent.meetingSnapshot;
      if (agent.wantActive) {
        agent.path = root.position.z > 14
          ? routeFromFasum(root.position, agent.cfg.floor, agent.cfg.workPos)
          : findMultiFloorPath(agent.currentFloor, root.position, agent.cfg.floor, agent.cfg.workPos);
        agent.nextRestState = 'RESTORE_WORK';
        agent.state = 'WALKING_TO_REST';
      } else if (snapshot && ['IDLE_SLEEP', 'IDLE_LOUNGE', 'IDLE_FASUM'].includes(snapshot.state)) {
        const target = snapshot.position;
        if (root.position.z > 14 && target.z > 14) {
          agent.path = routeAlongGarden(root.position, target);
        } else if (root.position.z > 14) {
          agent.path = routeFromFasum(root.position, snapshot.currentFloor, target);
        } else {
          agent.path = findMultiFloorPath(agent.currentFloor, root.position, snapshot.currentFloor, target);
        }
        agent.nextRestState = 'RESTORE_MEETING';
        agent.state = 'WALKING_TO_REST';
      } else {
        sendToRest(agent);
      }
    });
    Object.values(bosses).forEach(boss => {
      if (boss.wantActive) {
        boss.path = boss.rig.root.position.z > 14
          ? routeFromFasum(boss.rig.root.position, 3, boss.cfg.deskStandPos)
          : findBossPath(boss.currentFloor, boss.rig.root.position, 3, boss.cfg.deskStandPos);
        boss.state = 'WALKING_TO_DESK';
      } else {
        sendBossToRest(boss);
      }
    });
    updateCeoMode();
  }

  function toggleAllHands() {
    if (allHands.active) {
      endAllHands();
      return false;
    }
    startAllHands();
    return true;
  }

  const ROLE_COMMAND_PILLS = {
    ui_architect:      ['⚡ GAS! Rapikan UI-nya!', '🔥 SIKAT! Layout kece!'],
    css_artist:        ['⚡ GAS! Bikin estetik!', '🔥 SIKAT! Polish CSS!'],
    frontend_dev:      ['⚡ GAS! Skrip lincah!', '🔥 SIKAT! UX mulus!'],
    media_curator:     ['⚡ GAS! Cek aset foto!', '🔥 SIKAT! Galeri oke!'],
    backend_engineer:  ['⚡ GAS! Controller jos!', '🔥 SIKAT! Logika rapi!'],
    model_specialist:  ['⚡ GAS! Relasi ORM!', '🔥 SIKAT! Schema aman!'],
    api_integrator:    ['⚡ GAS! API ngebut!', '🔥 SIKAT! Endpoint siap!'],
    migration_builder: ['⚡ GAS! Migrasi DB!', '🔥 SIKAT! Struktur ok!'],
    storage_keeper:    ['⚡ GAS! Backup SQLite!', '🔥 SIKAT! Seeder masuk!'],
    system_architect:  ['⚡ GAS! Atur arsitektur!', '🔥 SIKAT! Route rapi!'],
    security_guard:    ['⚡ GAS! Jaga benteng!', '🔥 SIKAT! Auth aman!'],
    devops_manager:    ['⚡ GAS! Config mantap!', '🔥 SIKAT! Server stabil!'],
    qa_tester:         ['⚡ GAS! Hajar testing!', '🔥 SIKAT! Cek bug!'],
    bug_hunter:        ['💢 !? Padamkan Bug!', '🔥 SIKAT! Cek Log!'],
    docs_writer:       ['⚡ GAS! Catat docs!', '👍 SIKAT! Rapiin MD!'],
  };

  let lastReactAt = 0;
  function triggerBossWorkReaction(roleId, filename) {
    if (roleId === 'bug_hunter') {
      triggerBossError();
      return;
    }
    const now = performance.now();
    if (now - lastReactAt < 650) return; // Avoid spamming every tick when triggering all 15
    lastReactAt = now;

    const list = ROLE_COMMAND_PILLS[roleId] || ['⚡ GAS!', '🔥 SIKAT!'];
    const phrase = list[Math.floor(Math.random() * list.length)];
    Object.values(bosses).forEach(b => {
      if (b.wantActive) {
        b.megaphoneTimer = 2.8;
        showBossPill(b.cfg.id, phrase, 2.8);
      }
    });
  }

  function triggerBossError() {
    Object.values(bosses).forEach(b => {
      if (b.wantActive) {
        b.panicTimer = 3.6;
        showBossPill(b.cfg.id, '💢 !? Ada Error di Log!', 3.6, true);
      }
    });
  }

  function notifyWorkDone() {
    const doneMsgs = ['✨ GG!', '👍 MANTAP!', '✨ GG! Keren tim!', '👍 MANTAP! Beres!'];
    Object.values(bosses).forEach((b, i) => {
      if (b.wantActive) {
        b.clapTimer = 2.8;
        showBossPill(b.cfg.id, doneMsgs[(Math.floor(Math.random() * 2) + i * 2) % doneMsgs.length], 2.8);
      }
    });
  }

  function followCharacterById(id) {
    const root = agents[id]?.rig.root
      || bosses[id]?.rig.root
      || (id === 'ceo' ? ceo.rig.root : null)
      || (id === 'senior_qa' ? seniorQa.rig.root : null)
      || (id === 'git_courier' ? gitCourier.rig.root : null)
      || (id === 'office_maintenance' ? officeMaintenance.rig.root : null);
    if (root) followCharacter(root, id);
  }

  function getOfficeMaintenanceFloor() {
    const root = officeMaintenance.rig.root;
    if (root.position.x > WORKSHOP_DOOR_OUTSIDE.x + 0.2 && officeMaintenance.currentFloor === 0) {
      return 0;
    }
    if (root.position.y < MEZZ_Y / 2) return 1;
    if (root.position.y < (MEZZ_Y + FLOOR3_Y) / 2) return 2;
    return 3;
  }

  function routeOfficeMaintenanceToJob() {
    const root = officeMaintenance.rig.root;
    const target = officeMaintenance.targetPosition;
    const targetFloor = officeMaintenance.targetFloor;
    if (root.position.z > 14) {
      return routeFromFasum(root.position, targetFloor, target);
    }
    if (root.position.x > WORKSHOP_DOOR_OUTSIDE.x || officeMaintenance.currentFloor === 0) {
      return [
        WORKSHOP_DOOR_OUTSIDE.clone(),
        WORKSHOP_DOOR_INSIDE.clone(),
        ...findBossPath(1, WORKSHOP_DOOR_INSIDE, targetFloor, target),
      ];
    }

    return findBossPath(getOfficeMaintenanceFloor(), root.position, targetFloor, target);
  }

  function routeOfficeMaintenanceHome() {
    const root = officeMaintenance.rig.root;
    if (root.position.z > 14) {
      return [
        ...routeFromFasum(root.position, 1, WORKSHOP_DOOR_INSIDE),
        WORKSHOP_DOOR_OUTSIDE.clone(),
        OFFICE_WORKSHOP_HOME.clone(),
      ];
    }
    if (root.position.x > WORKSHOP_DOOR_OUTSIDE.x) {
      return [WORKSHOP_DOOR_OUTSIDE.clone(), OFFICE_WORKSHOP_HOME.clone()];
    }

    return [
      ...findBossPath(getOfficeMaintenanceFloor(), root.position, 1, WORKSHOP_DOOR_INSIDE),
      WORKSHOP_DOOR_OUTSIDE.clone(),
      OFFICE_WORKSHOP_HOME.clone(),
    ];
  }

  function dispatchOfficeMaintenance(filename, area = 'general', floor = 1, modifiedAt = 0) {
    const normalizedArea = String(area || 'general').toLowerCase();
    const floorMatch = normalizedArea.match(/(?:floor|lantai)[\s_-]*([123])/);
    const requestedFloor = Number(floorMatch?.[1] || floor);
    const targetFloor = [1, 2, 3].includes(requestedFloor) ? requestedFloor : 1;
    const targetChanged = officeMaintenance.targetFloor !== targetFloor;
    const shortName = String(filename || 'office-3d.blade.php').replace(/\\/g, '/').split('/').pop();
    const remaining = modifiedAt > 0
      ? Math.max(0, 25000 - Math.max(0, Date.now() - modifiedAt * 1000))
      : 25000;
    if (remaining <= 0) return;

    const targets = {
      1: new THREE.Vector3(0, 0, 2.4),
      2: new THREE.Vector3(-0.5, MEZZ_Y, -8.6 + LEVEL_Z_OFFSETS[2]),
      3: new THREE.Vector3(-1.8, FLOOR3_Y, -8.2 + LEVEL_Z_OFFSETS[3]),
    };
    officeMaintenance.filename = shortName;
    officeMaintenance.area = normalizedArea;
    officeMaintenance.targetFloor = targetFloor;
    officeMaintenance.targetPosition = targets[targetFloor];
    officeMaintenance.activeUntil = Date.now() + remaining;

    if (officeMaintenance.mode !== 'WORKING' || targetChanged) {
      officeMaintenance.path = routeOfficeMaintenanceToJob();
      officeMaintenance.mode = 'WALKING_TO_JOB';
    }
  }

  function startOfficeMaintenanceReturn() {
    officeMaintenance.path = routeOfficeMaintenanceHome();
    officeMaintenance.mode = 'WALKING_HOME';
    officeMaintenance.targetPosition = null;
  }

  // ─────────────────────────────────────────────────────────────
  //  8. WEB AUDIO WORK SOUND EFFECTS
  // ─────────────────────────────────────────────────────────────
  let audioCtx = null;
  let soundEnabled = true;

  function unlockAudio() {
    if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
  }
  window.addEventListener('pointerdown', unlockAudio, { once: true });

  function playRoleSfx(id) {
    if (!soundEnabled || !audioCtx || audioCtx.state !== 'running') return;
    try {
      const now = audioCtx.currentTime;
      const osc = audioCtx.createOscillator();
      const gain = audioCtx.createGain();
      osc.connect(gain); gain.connect(audioCtx.destination);
      if (id === 'backend_engineer' || id === 'model_specialist' || id === 'devops_manager') {
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(480, now);
        osc.frequency.exponentialRampToValueAtTime(220, now + 0.045);
        gain.gain.setValueAtTime(0.018, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.06);
        osc.start(now); osc.stop(now + 0.065);
      } else if (id === 'bug_hunter') {
        osc.type = 'sine';
        osc.frequency.setValueAtTime(980, now);
        gain.gain.setValueAtTime(0.015, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.1);
        osc.start(now); osc.stop(now + 0.11);
      } else {
        osc.type = 'square';
        osc.frequency.setValueAtTime(1350 + Math.random() * 350, now);
        osc.frequency.exponentialRampToValueAtTime(600, now + 0.025);
        gain.gain.setValueAtTime(0.01, now);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.04);
        osc.start(now); osc.stop(now + 0.045);
      }
    } catch (e) {}
  }

  window._office = {
    applyDayNight,
    setWeather,
    focusPreset,
    resetCamera,
    setXrayMode,
    followCharacter: followCharacterById,
    dispatchOfficeMaintenance,
    updateProjectBanner,
    setSound(on) { soundEnabled = on; if (on) unlockAudio(); },
    unlockAudio,
    setSpecialistWork,
    setSpecialistIdle,
    syncBossState,
    triggerBossError,
    triggerSecurityAudit,
    triggerGitSync,
    celebrateTests,
    notifyWorkDone,
    toggleAllHands,
    setCeoName,
    setUniformColor,
    setEmployeeName(roleId, name) {
      const state = window._hqState;
      if (state?.employeeNames && Object.prototype.hasOwnProperty.call(state.employeeNames, roleId)) {
        state.employeeNames[roleId] = String(name || '').slice(0, 32);
      }
    },
  };
  if (window._hqState) {
    setCeoName(window._hqState.ceoName);
    setUniformColor(window._hqState.uniformColor);
    setWeather(window._hqState.weatherMode);
  }

  // ─────────────────────────────────────────────────────────────
  //  9. ANIMATION LOOP (PATHFINDING + STAIRS + PROPS + BOSS + BADGES)
  // ─────────────────────────────────────────────────────────────
  const clock = new THREE.Clock();
  const WALK_SPEED = 4.0;
  const BOSS_WALK_SPEED = 4.2;
  const tmpHead = new THREE.Vector3();
  const tmpEnd = new THREE.Vector3();
  let lastCmdWallDraw = -1;
  let lastQaRadarDraw = -1;

  function updateCeo(dt, t) {
    updateCeoMode();
    const rig = ceo.rig;
    const root = rig.root;
    if (ceo.path.length > 0) {
      const target = ceo.path[0];
      const dx = target.x - root.position.x;
      const dy = target.y - root.position.y;
      const dz = target.z - root.position.z;
      const distance = Math.hypot(dx, dy, dz);
      if (distance < 0.11) {
        root.position.copy(target);
        ceo.path.shift();
      } else {
        const step = Math.min(distance, 3.6 * dt);
        root.position.x += dx / distance * step;
        root.position.y += dy / distance * step;
        root.position.z += dz / distance * step;
        ceo.currentFloor = root.position.y > FLOOR3_Y - 1.2 ? 3 : (root.position.y > 1.8 ? 2 : 1);
        if (Math.hypot(dx, dz) > 0.02) {
          const yaw = Math.atan2(dx, dz);
          let diff = yaw - root.rotation.y;
          while (diff > Math.PI) diff -= Math.PI * 2;
          while (diff < -Math.PI) diff += Math.PI * 2;
          root.rotation.y += diff * Math.min(1, dt * 10);
        }
        ceo.walkPhase += dt * 11;
        const swing = Math.sin(ceo.walkPhase);
        rig.leftLegPivot.rotation.x = swing * 0.5;
        rig.rightLegPivot.rotation.x = -swing * 0.5;
        rig.leftArmPivot.rotation.x = -swing * 0.38;
        rig.rightArmPivot.rotation.x = swing * 0.38;
        rig.bodyRig.position.y = Math.abs(Math.cos(ceo.walkPhase)) * 0.035;
      }
    } else {
      const target = ceo.mode === 'meeting'
        ? outdoorFasum.meetingStage
        : (ceo.mode === 'monitoring' ? CEO_POSITIONS.desk : CEO_POSITIONS.sofa);
      root.position.copy(target);
      root.rotation.y = ceo.mode === 'meeting' ? 0 : 0;
      rig.bodyRig.position.y = Math.sin(t * 1.5) * 0.012;
      rig.bodyRig.rotation.set(0, 0, 0);
      rig.leftLegPivot.rotation.set(0, 0, 0);
      rig.rightLegPivot.rotation.set(0, 0, 0);
      rig.coffeeMug.visible = ceo.mode === 'idle';
      rig.megaphone.visible = ceo.mode === 'meeting';
      if (ceo.mode === 'idle') {
        rig.leftLegPivot.rotation.x = 0.62;
        rig.rightLegPivot.rotation.x = 0.62;
        rig.leftArmPivot.rotation.set(-0.78 - Math.max(0, Math.sin(t * 0.9)) * 0.35, 0.16, 0);
        rig.rightArmPivot.rotation.set(0.08, 0, -0.12);
        rig.headGroup.rotation.set(0.04, Math.sin(t * 0.55) * 0.1, 0);
      } else if (ceo.mode === 'monitoring') {
        rig.leftLegPivot.rotation.x = 0.28;
        rig.rightLegPivot.rotation.x = 0.28;
        rig.leftArmPivot.rotation.set(-0.46 + Math.sin(t * 2.8) * 0.06, 0, 0.12);
        rig.rightArmPivot.rotation.set(-0.62 + Math.cos(t * 3.2) * 0.08, 0, -0.08);
        rig.headGroup.rotation.set(0.02, Math.sin(t * 0.7) * 0.13, 0);
      } else {
        rig.leftArmPivot.rotation.set(-0.16, 0, 0.12);
        rig.rightArmPivot.rotation.set(-1.0 + Math.sin(t * 2.4) * 0.12, 0, -0.16);
        rig.headGroup.rotation.set(0.02, Math.sin(t * 0.6) * 0.06, 0);
      }
    }

    const badge = document.getElementById('badge-ceo');
    const nameEl = document.getElementById('ceo-badge-name');
    const statusEl = document.getElementById('ceo-badge-status');
    const parts = ceo.name.trim().split(/\s+/);
    const shortName = parts.length >= 3 ? parts[1] : (parts[0] || 'Fadhil');
    if (nameEl) nameEl.textContent = `👑 CEO ${shortName} • Founder & CEO`;
    if (statusEl) {
      statusEl.textContent = ceo.mode === 'meeting'
        ? 'Memimpin All-Hands Meeting'
        : (ceo.mode === 'monitoring' ? 'Memantau Progress Tim' : 'Owner Mode • Santai');
    }
    tmpHead.set(root.position.x, root.position.y + 1.55, root.position.z);
    tmpHead.project(camera);
    if (!badge || tmpHead.z > 1 || tmpHead.z < -1) {
      if (badge) badge.style.display = 'none';
      return;
    }
    badge.style.display = 'flex';
    badge.style.left = `${Math.max(108, Math.min(window.innerWidth - 108, (tmpHead.x * 0.5 + 0.5) * window.innerWidth))}px`;
    badge.style.top = `${Math.max(72, Math.min(window.innerHeight - 22, (1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight))}px`;
    badge.classList.toggle('is-active', ceo.mode !== 'idle');
  }

  function animate() {
    requestAnimationFrame(animate);
    const dt = Math.min(clock.getDelta(), 0.08);
    const t = clock.getElapsedTime();
    if (qaHoloRig) {
      qaHoloRig.rotation.y = t * 0.55;
      qaHoloRig.children.forEach((child, index) => {
        if (child.geometry && child.geometry.type === 'CylinderGeometry' && index >= 3) {
          child.rotation.y = Math.sin(t * 1.4 + index) * 0.45;
        }
      });
    }

    // Smooth camera preset interpolation
    if (camAnim) {
      camAnim.progress = Math.min(1, camAnim.progress + dt * 2.2);
      const ease = 1 - Math.pow(1 - camAnim.progress, 3);
      camera.position.lerpVectors(camAnim.startPos, camAnim.endPos, ease);
      controls.target.lerpVectors(camAnim.startTarget, camAnim.endTarget, ease);
      camera.zoom = camAnim.startZoom + (camAnim.endZoom - camAnim.startZoom) * ease;
      camera.updateProjectionMatrix();
      if (camAnim.progress >= 1) camAnim = null;
    }
    if (cameraFollow && !camAnim) {
      const followTarget = cameraFollow.root.position.clone().add(new THREE.Vector3(0, 0.72, 0));
      controls.target.lerp(followTarget, Math.min(1, dt * 4.5));
      camera.position.lerp(followTarget.clone().add(cameraFollow.offset), Math.min(1, dt * 4.5));
      camera.zoom += (cameraFollow.zoom - camera.zoom) * Math.min(1, dt * 3);
      camera.updateProjectionMatrix();
    }

    // Props Animations
    const backendBusy = agents.backend_engineer.state === 'WORKING';
    const modelBusy = agents.model_specialist.state === 'WORKING';
    const storageBusy = agents.storage_keeper.state === 'WORKING' || agents.migration_builder.state === 'WORKING';
    const cssBusy = agents.css_artist.state === 'WORKING' || agents.ui_architect.state === 'WORKING';
    const qaBusy = agents.qa_tester.state === 'WORKING';
    const bugBusy = agents.bug_hunter.state === 'WORKING';
    const apiBusy = agents.api_integrator.state === 'WORKING';
    const secBusy = agents.security_guard.state === 'WORKING';
    const idleChatPartners = new Map();
    outdoorFasum.fishGroup.children.forEach(fish => {
      const angle = t * 0.48 + fish.userData.phase;
      const orbit = fish.userData.orbit;
      fish.position.set(-5.0 + Math.cos(angle) * orbit, FASUM_SURFACES.pond + 0.035, 31.0 + Math.sin(angle) * orbit);
      fish.rotation.y = -angle;
      fish.rotation.z = Math.sin(t * 2 + fish.userData.phase) * 0.08;
    });
    const shuttleFlight = (Math.sin(t * 1.65) + 1) / 2;
    outdoorFasum.badmintonShuttle.position.set(
      -20.1 + shuttleFlight * 3.4,
      FASUM_SURFACES.badminton + 0.48 + Math.abs(Math.sin(t * 3.3)) * 0.54,
      20.1 + Math.sin(t * 2.2) * 0.42
    );
    outdoorFasum.badmintonShuttle.rotation.z = Math.sin(t * 4) * 0.35;
    const availableChatters = Object.values(agents).filter(ag => ag.state === 'IDLE_LOUNGE' && ag.restSpot.social);
    availableChatters.forEach((ag, index) => {
      if (idleChatPartners.has(ag.cfg.id)) return;
      const partner = availableChatters
        .slice(index + 1)
        .find(candidate => !idleChatPartners.has(candidate.cfg.id)
          && candidate.rig.root.position.distanceTo(ag.rig.root.position) <= 3.2);
      if (partner) {
        idleChatPartners.set(ag.cfg.id, partner);
        idleChatPartners.set(partner.cfg.id, ag);
      }
    });

    serverLeds.forEach(l => {
      const on = Math.sin(t * (backendBusy ? 12 : 3.2) + l.phase) > 0;
      l.mat.color.setHex(on ? l.base : 0x0f172a);
    });
    if (reactorTurbine) reactorTurbine.rotation.x += dt * (backendBusy ? 10 : 2.2);
    dataPipeOrbs.forEach(o => {
      const cyc = (t * (modelBusy ? 1.4 : 0.4) + o.offset) % 1;
      o.mesh.position.y = 0.65 + cyc * 1.6;
    });
    if (vaultWheel) vaultWheel.rotation.z += dt * (storageBusy ? 2.8 : 0.2);
    floatingCubes.forEach(c => {
      c.mesh.position.y = c.baseY + (storageBusy ? Math.sin(t * 4 + c.phase) * 0.07 : 0);
    });
    if (cssEaselCtx && cssEaselTex) {
      drawCssEasel(cssEaselCtx, 300, 220, cssBusy ? t : 0);
      cssEaselTex.needsUpdate = true;
    }
    if (qaHammerPivot) {
      qaHammerPivot.rotation.z = qaBusy ? Math.sin(t * 10) * 0.55 : 0.25;
    }
    if (bugScreenCtx && bugScreenTex) {
      drawBugScreen(bugScreenCtx, 320, 170, bugBusy, t);
      bugScreenTex.needsUpdate = true;
    }
    if (bugBeaconMat && bugBeaconLight) {
      const f = bugBusy ? (0.5 + 0.5 * Math.sin(t * 9)) : 0;
      bugBeaconMat.color.setHex(bugBusy ? 0xef4444 : 0x22c55e);
      bugBeaconMat.emissive.setHex(bugBusy ? 0xef4444 : 0x16a34a);
      bugBeaconMat.emissiveIntensity = bugBusy ? 0.8 + f * 1.5 : 0.35;
      bugBeaconLight.intensity = bugBusy ? 2.2 * f : 0;
    }
    if (apiDishPivot) apiDishPivot.rotation.y += dt * (apiBusy ? 2.4 : 0.35);
    apiSignalRings.forEach(r => {
      const cyc = (t * (apiBusy ? 1.4 : 0.45) + r.offset) % 1;
      r.mesh.scale.setScalar(0.6 + cyc * 0.9);
      r.mesh.material.opacity = (1 - cyc) * (apiBusy ? 0.9 : 0.35);
    });
    if (securityBoomArm) {
      const tz = secBusy ? 0.55 + Math.sin(t * 3) * 0.1 : 0;
      securityBoomArm.rotation.z += (tz - securityBoomArm.rotation.z) * Math.min(1, dt * 6);
    }
    if (securityLedMat) securityLedMat.color.setHex(secBusy ? 0xfacc15 : 0x22c55e);
    steamPuffs.forEach(p => {
      const cyc = (t * 0.65 + p.offset) % 1;
      p.mesh.position.y = 1.62 + cyc * 0.68;
      p.mesh.material.opacity = (1 - cyc) * 0.42;
    });

    // Update 15 Specialists
    const fasumBadgePlacements = [];
    Object.values(agents).forEach((ag, idx) => {
      const rig = ag.rig;
      const root = rig.root;
      const chatPartner = idleChatPartners.get(ag.cfg.id);
      rig.sprayMesh.visible = false;

      if (ag.state === 'WALKING_TO_WORK' || ag.state === 'WALKING_TO_REST') {
        rig.zzzSprite.visible = false;
        rig.bodyRig.rotation.set(0, 0, 0);

        if (ag.path.length > 0) {
          const target = ag.path[0];
          const dx = target.x - root.position.x;
          const dy = target.y - root.position.y;
          const dz = target.z - root.position.z;
          const dist = Math.hypot(dx, dy, dz);

          if (dist < 0.11) {
            root.position.copy(target);
            ag.currentFloor = root.position.y > 1.8 ? 2 : 1;
            ag.path.shift();
          } else {
            const step = Math.min(dist, WALK_SPEED * dt);
            root.position.x += (dx / dist) * step;
            root.position.y += (dy / dist) * step;
            root.position.z += (dz / dist) * step;
            ag.currentFloor = root.position.y > 1.8 ? 2 : 1;

            if (Math.hypot(dx, dz) > 0.02) {
              const yaw = Math.atan2(dx, dz);
              let diff = yaw - root.rotation.y;
              while (diff > Math.PI) diff -= Math.PI * 2;
              while (diff < -Math.PI) diff += Math.PI * 2;
              root.rotation.y += diff * Math.min(1, dt * 12);
            }

            ag.walkPhase += dt * 12;
            const sw = Math.sin(ag.walkPhase);
            rig.leftLegPivot.rotation.x  =  sw * 0.55;
            rig.rightLegPivot.rotation.x = -sw * 0.55;
            rig.leftArmPivot.rotation.x  = -sw * 0.45;
            rig.rightArmPivot.rotation.x =  sw * 0.45;
            rig.bodyRig.position.y = Math.abs(Math.cos(ag.walkPhase)) * 0.05;
          }
        } else {
          rig.leftLegPivot.rotation.x = 0;
          rig.rightLegPivot.rotation.x = 0;
          rig.bodyRig.position.y = 0;
          if (ag.state === 'WALKING_TO_WORK') {
            ag.state = 'WORKING';
            ag.currentFloor = ag.cfg.floor;
          } else if (ag.nextRestState === 'IDLE_SLEEP') {
            ag.state = 'IDLE_SLEEP';
            ag.currentFloor = 1;
            root.position.copy(ag.bunk.sleep);
            root.rotation.y = ag.bunk.rotY;
          } else if (ag.nextRestState === 'IDLE_FASUM' && ag.fasumSpot) {
            ag.state = 'IDLE_FASUM';
            ag.currentFloor = 1;
            root.position.copy(ag.fasumSpot.position);
            root.rotation.y = ag.fasumSpot.rotation;
          } else if (ag.nextRestState === 'ALL_HANDS' && ag.meetingTarget) {
            ag.state = 'ALL_HANDS';
            ag.currentFloor = 1;
            root.position.copy(ag.meetingTarget);
            root.rotation.y = Math.PI;
          } else if (ag.nextRestState === 'RESTORE_WORK') {
            ag.state = 'WORKING';
            ag.currentFloor = ag.cfg.floor;
            root.position.copy(ag.cfg.workPos);
          } else if (ag.nextRestState === 'RESTORE_MEETING' && ag.meetingSnapshot) {
            const snapshot = ag.meetingSnapshot;
            ag.state = snapshot.state;
            ag.currentFloor = snapshot.currentFloor;
            ag.fasumSpot = snapshot.fasumSpot;
            root.position.copy(snapshot.position);
            root.rotation.y = snapshot.rotationY;
          } else {
            ag.state = 'IDLE_LOUNGE';
            ag.currentFloor = ag.restSpot.floor;
            root.position.copy(ag.restSpot.position);
          }
        }
      } else if (ag.state === 'WORKING') {
        rig.zzzSprite.visible = false;
        rig.bodyRig.rotation.set(0, 0, 0);
        rig.leftLegPivot.rotation.x = 0;
        rig.rightLegPivot.rotation.x = 0;

        const yaw = Math.atan2(ag.cfg.workFace.x - root.position.x, ag.cfg.workFace.z - root.position.z);
        let diff = yaw - root.rotation.y;
        while (diff > Math.PI) diff -= Math.PI * 2;
        while (diff < -Math.PI) diff += Math.PI * 2;
        root.rotation.y += diff * Math.min(1, dt * 10);

        const id = ag.cfg.id;
        if (id === 'backend_engineer' || id === 'qa_tester' || id === 'migration_builder') {
          rig.rightArmPivot.rotation.x = -0.95 + Math.sin(t * 11) * 0.55;
          rig.leftArmPivot.rotation.x = -0.35;
        } else if (id === 'bug_hunter') {
          rig.rightArmPivot.rotation.x = -1.15;
          rig.rightArmPivot.rotation.y = Math.sin(t * 6) * 0.3;
          rig.sprayMesh.visible = true;
          rig.sprayMesh.scale.setScalar(0.7 + 0.5 * Math.abs(Math.sin(t * 8)));
        } else if (id === 'css_artist' || id === 'ui_architect' || id === 'system_architect') {
          rig.rightArmPivot.rotation.x = -1.1 + Math.sin(t * 5.2) * 0.25;
          rig.rightArmPivot.rotation.z = Math.cos(t * 4.5) * 0.25;
        } else {
          rig.rightArmPivot.rotation.x = -0.8 + Math.sin(t * 9) * 0.22;
          rig.leftArmPivot.rotation.x = -0.8 + Math.cos(t * 9) * 0.22;
        }

        const interval = id === 'bug_hunter' ? 1.1 : 0.42;
        if (Math.floor((t + idx * 0.17) / interval) !== Math.floor((t - dt + idx * 0.17) / interval) && Math.random() > 0.4) {
          playRoleSfx(id);
        }
      } else if (ag.state === 'ALL_HANDS') {
        rig.zzzSprite.visible = false;
        ag.fasumProps.racket.visible = false;
        ag.fasumProps.fishingRod.visible = false;
        ag.fasumProps.coffeeCup.visible = false;
        ag.fasumProps.fishingLine.visible = false;
        rig.bodyRig.rotation.set(0, 0, 0);
        rig.bodyRig.position.y = Math.sin(t * 1.4 + idx) * 0.015;
        rig.leftArmPivot.rotation.set(0.06, 0, 0.04);
        rig.rightArmPivot.rotation.set(0.06, 0, -0.04);
        rig.leftLegPivot.rotation.set(0, 0, 0);
        rig.rightLegPivot.rotation.set(0, 0, 0);
        rig.headGroup.rotation.set(0.02, Math.sin(t * 0.7 + idx) * 0.04, 0);
      } else if (ag.state === 'IDLE_SLEEP') {
        root.position.copy(ag.bunk.sleep);
        root.rotation.y = ag.bunk.rotY;
        rig.bodyRig.rotation.x = -Math.PI / 2;
        rig.bodyRig.position.set(0, 0.08, 0.48);
        rig.leftArmPivot.rotation.set(0, 0, 0.12);
        rig.rightArmPivot.rotation.set(0, 0, -0.12);
        rig.leftLegPivot.rotation.set(0, 0, 0);
        rig.rightLegPivot.rotation.set(0, 0, 0);

        rig.zzzSprite.visible = true;
        rig.zzzSprite.position.set(0, 0.72 + Math.sin(t * 2.1 + idx) * 0.1, -0.45);

        ag.restTimer -= dt;
        if (ag.restTimer <= 0 && !ag.wantActive) {
          sendToRest(ag);
        }
      } else if (ag.state === 'IDLE_FASUM') {
        const activity = ag.fasumSpot?.activity;
        rig.bodyRig.rotation.set(0, 0, 0);
        rig.bodyRig.position.y = Math.sin(t * 2 + idx) * 0.018;
        rig.zzzSprite.visible = false;
        ag.fasumProps.racket.visible = activity === 'badminton';
        ag.fasumProps.fishingRod.visible = activity === 'fishing';
        ag.fasumProps.coffeeCup.visible = activity === 'coffee';
        ag.fasumProps.fishingLine.visible = activity === 'fishing';

        if (activity === 'badminton') {
          rig.rightArmPivot.rotation.set(-0.75 + Math.sin(t * 6.4 + idx) * 0.72, 0, 0.08);
          rig.leftArmPivot.rotation.set(0.18 + Math.sin(t * 4.3 + idx) * 0.08, 0, 0);
          rig.headGroup.rotation.set(Math.sin(t * 3 + idx) * 0.04, Math.sin(t * 1.1 + idx) * 0.08, 0);
        } else if (activity === 'fishing') {
          rig.rightArmPivot.rotation.set(-0.75 + Math.sin(t * 1.8 + idx) * 0.12, 0, -0.08);
          rig.leftArmPivot.rotation.set(-0.5 + Math.sin(t * 1.4 + idx) * 0.12, 0, 0.12);
          rig.bodyRig.position.y = -0.12 + Math.sin(t * 1.7 + idx) * 0.018;
          rig.leftLegPivot.rotation.x = 0.72;
          rig.rightLegPivot.rotation.x = 0.78;
          rig.headGroup.rotation.set(0.08 + Math.sin(t * 1.5 + idx) * 0.04, 0, 0);
          const lineStart = root.localToWorld(tmpFishingHand.set(0.25, 0.42, 0.78));
          tmpBeamDir.subVectors(fishingWaterTarget, lineStart);
          const lineLength = tmpBeamDir.length();
          ag.fasumProps.fishingLine.position.copy(lineStart).addScaledVector(tmpBeamDir, 0.5);
          ag.fasumProps.fishingLine.scale.set(1, lineLength, 1);
          ag.fasumProps.fishingLine.quaternion.setFromUnitVectors(UP_AXIS, tmpBeamDir.normalize());
        } else if (activity === 'prayer') {
          rig.leftArmPivot.rotation.set(0.06, 0, 0.04);
          rig.rightArmPivot.rotation.set(0.06, 0, -0.04);
          rig.bodyRig.rotation.x = Math.sin(t * 1.8 + idx) * 0.015;
          rig.headGroup.rotation.set(0.02, 0, 0);
        } else if (activity === 'coffee') {
          rig.bodyRig.position.y = -0.05 + Math.sin(t * 1.8 + idx) * 0.018;
          rig.leftLegPivot.rotation.x = 0.28;
          rig.rightLegPivot.rotation.x = 0.3;
          rig.leftArmPivot.rotation.set(-0.72 - Math.max(0, Math.sin(t * 1.1 + idx)) * 0.35, 0, 0);
          rig.rightArmPivot.rotation.set(-0.12 + Math.sin(t * 2 + idx) * 0.16, 0, 0);
          rig.headGroup.rotation.set(Math.sin(t * 2.2 + idx) * 0.06, Math.sin(t * 0.9 + idx) * 0.16, 0);
        } else {
          rig.bodyRig.position.y = -0.08 + Math.sin(t * 1.8 + idx) * 0.018;
          rig.leftLegPivot.rotation.x = 0.78;
          rig.rightLegPivot.rotation.x = 0.82;
          rig.leftArmPivot.rotation.set(-0.65 + Math.sin(t * 2.5 + idx) * 0.18, 0, 0.08);
          rig.rightArmPivot.rotation.set(-0.7 + Math.cos(t * 2.7 + idx) * 0.22, 0, -0.08);
          rig.headGroup.rotation.set(Math.sin(t * 2.8 + idx) * 0.08, 0, 0);
          if (Math.sin(t * 4.5 + idx) > 0.94) {
            rig.bodyRig.position.y = 0.04;
          }
        }

        setFasumStatus(ag.cfg.id, ag.fasumSpot?.status || 'Istirahat / Siap perintah');
        ag.restTimer -= dt;
        if (ag.restTimer <= 0 && !ag.wantActive) sendToRest(ag);
      } else {
        rig.zzzSprite.visible = false;
        rig.bodyRig.rotation.set(0, 0, 0);
        rig.bodyRig.position.y = Math.sin(t * 2 + idx) * 0.02;
        rig.leftArmPivot.rotation.set(0, 0, 0);
        rig.rightArmPivot.rotation.set(0, 0, 0);
        rig.leftLegPivot.rotation.set(0, 0, 0);
        rig.rightLegPivot.rotation.set(0, 0, 0);
        if (chatPartner) {
          const yaw = Math.atan2(chatPartner.rig.root.position.x - root.position.x, chatPartner.rig.root.position.z - root.position.z);
          let diff = yaw - root.rotation.y;
          while (diff > Math.PI) diff -= Math.PI * 2;
          while (diff < -Math.PI) diff += Math.PI * 2;
          root.rotation.y += diff * Math.min(1, dt * 2.5);
          rig.headGroup.rotation.x = Math.sin(t * 3.2 + idx) * 0.1;
          rig.headGroup.rotation.y = Math.sin(t * 1.1 + idx) * 0.12;
        } else {
          rig.headGroup.rotation.set(0, Math.sin(t * 0.9 + idx) * 0.25, 0);
        }

        ag.restTimer -= dt;
        if (ag.restTimer <= 0 && !ag.wantActive) {
          sendToRest(ag);
        }
      }

      // Project 3D head to floating pill badge (rapat di atas kepala)
      const badgeEl = document.getElementById('badge-' + ag.cfg.id);
      const chatEl = document.getElementById('chat-' + ag.cfg.id);
      if (badgeEl) {
        badgeEl.classList.toggle('fasum-pill', ag.state === 'IDLE_FASUM' || ag.state === 'ALL_HANDS');
        const statusEl = badgeEl.querySelector('.char-pill-status');
        if (statusEl) {
          const roleState = window._hqState?.roleStates?.[ag.cfg.id];
          statusEl.textContent = ag.state === 'ALL_HANDS'
            ? 'All-Hands Meeting'
            : (roleState?.file || roleState?.statusText || '');
        }
        const yOff = ag.state === 'IDLE_SLEEP' ? 0.58 : 1.24;
        tmpHead.set(root.position.x, root.position.y + yOff, root.position.z);
        tmpHead.project(camera);
        if (tmpHead.z > 1 || tmpHead.z < -1) {
          badgeEl.style.display = 'none';
        } else {
          const sx = (tmpHead.x * 0.5 + 0.5) * window.innerWidth;
          const sy = (1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight;
          const badgeMargin = ag.state === 'IDLE_FASUM' || ag.state === 'ALL_HANDS'
            ? (window.innerWidth < 640 ? 76 : 108)
            : 56;
          const cx = Math.max(badgeMargin, Math.min(window.innerWidth - badgeMargin, sx));
          const cy = Math.max(72, Math.min(window.innerHeight - 20, sy));
          let badgeTop = cy;
          if (ag.state === 'IDLE_FASUM' || ag.state === 'ALL_HANDS') {
            const badgeWidth = window.innerWidth < 640 ? 150 : 210;
            const badgeHeight = window.innerWidth < 640 ? 24 : 28;
            for (let attempt = 0; attempt < 12; attempt++) {
              const candidate = {
                left: cx - badgeWidth / 2,
                right: cx + badgeWidth / 2,
                top: badgeTop - badgeHeight,
                bottom: badgeTop,
              };
              const overlaps = fasumBadgePlacements.some(placed =>
                candidate.left < placed.right + 6
                && candidate.right + 6 > placed.left
                && candidate.top < placed.bottom + 5
                && candidate.bottom + 5 > placed.top
              );
              if (!overlaps) {
                fasumBadgePlacements.push(candidate);
                break;
              }
              badgeTop = Math.max(badgeHeight + 72, badgeTop - badgeHeight - 6);
            }
          }
          badgeEl.style.display = 'flex';
          badgeEl.style.left = cx + 'px';
          badgeEl.style.top = badgeTop + 'px';
        }
      }
      if (chatEl) {
        const noodlesReaction = ag.state === 'IDLE_FASUM'
          && ag.fasumSpot?.activity === 'noodles'
          && (t + idx * 0.6) % 4 < 1.4;
        const chatActive = (ag.state === 'IDLE_LOUNGE' && chatPartner && (t % 24 < 4)) || noodlesReaction;
        if (chatActive) {
          tmpHead.set(root.position.x, root.position.y + 1.5, root.position.z);
          tmpHead.project(camera);
          chatEl.style.display = tmpHead.z > 1 || tmpHead.z < -1 ? 'none' : 'block';
          chatEl.style.left = ((tmpHead.x * 0.5 + 0.5) * window.innerWidth) + 'px';
          chatEl.style.top = ((1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight) + 'px';
          chatEl.textContent = noodlesReaction ? (Math.floor(t * 2 + idx) % 2 ? '🔥' : '🍜') : (idx % 2 === 0 ? '☕' : '💬');
        } else {
          chatEl.style.display = 'none';
        }
      }
    });

    const maintenanceRoot = officeMaintenance.rig.root;
    const maintenanceRig = officeMaintenance.rig;
    maintenanceCoffeeCup.visible = officeMaintenance.mode === 'IDLE_FASUM';
    const nowMs = Date.now();
    if (officeMaintenance.activeUntil > 0
      && nowMs >= officeMaintenance.activeUntil
      && officeMaintenance.mode !== 'IDLE_WORKSHOP'
      && officeMaintenance.mode !== 'WALKING_HOME') {
      startOfficeMaintenanceReturn();
    }

    maintenanceRig.zzzSprite.visible = false;
    maintenanceRig.bodyRig.rotation.set(0, 0, 0);
    if (officeMaintenance.mode === 'WALKING_TO_JOB' || officeMaintenance.mode === 'WALKING_HOME') {
      if (officeMaintenance.path.length > 0) {
        const target = officeMaintenance.path[0];
        const dx = target.x - maintenanceRoot.position.x;
        const dy = target.y - maintenanceRoot.position.y;
        const dz = target.z - maintenanceRoot.position.z;
        const distance = Math.hypot(dx, dy, dz);
        const step = Math.min(distance, 3.35 * dt);
        if (distance <= 0.12) {
          maintenanceRoot.position.copy(target);
          officeMaintenance.path.shift();
        } else {
          maintenanceRoot.position.x += (dx / distance) * step;
          maintenanceRoot.position.y += (dy / distance) * step;
          maintenanceRoot.position.z += (dz / distance) * step;
        }

        if (maintenanceRoot.position.x < WORKSHOP_DOOR_OUTSIDE.x - 0.2 && officeMaintenance.currentFloor === 0) {
          officeMaintenance.currentFloor = 1;
        } else if (maintenanceRoot.position.x < WORKSHOP_DOOR_OUTSIDE.x - 0.2) {
          officeMaintenance.currentFloor = getOfficeMaintenanceFloor();
        }

        if (Math.hypot(dx, dz) > 0.02) {
          const yaw = Math.atan2(dx, dz);
          let diff = yaw - maintenanceRoot.rotation.y;
          while (diff > Math.PI) diff -= Math.PI * 2;
          while (diff < -Math.PI) diff += Math.PI * 2;
          maintenanceRoot.rotation.y += diff * Math.min(1, dt * 10);
        }
        officeMaintenance.walkPhase += dt * 12;
        const stride = Math.sin(officeMaintenance.walkPhase);
        maintenanceRig.leftLegPivot.rotation.x = stride * 0.52;
        maintenanceRig.rightLegPivot.rotation.x = -stride * 0.52;
        maintenanceRig.leftArmPivot.rotation.x = -stride * 0.3;
        maintenanceRig.rightArmPivot.rotation.x = stride * 0.42;
        maintenanceRig.bodyRig.position.y = Math.abs(Math.cos(officeMaintenance.walkPhase)) * 0.045;
      } else if (officeMaintenance.mode === 'WALKING_HOME') {
        officeMaintenance.mode = 'IDLE_WORKSHOP';
        officeMaintenance.currentFloor = 0;
        officeMaintenance.activeUntil = 0;
        officeMaintenance.filename = '';
        maintenanceRoot.position.copy(OFFICE_WORKSHOP_HOME);
        maintenanceRoot.rotation.y = Math.PI;
      } else {
        officeMaintenance.mode = 'WORKING';
        officeMaintenance.currentFloor = officeMaintenance.targetFloor;
        maintenanceRoot.position.copy(officeMaintenance.targetPosition);
      }
    } else if (officeMaintenance.mode === 'WORKING') {
      maintenanceRig.bodyRig.position.y = Math.sin(t * 7) * 0.018;
      maintenanceRig.rightArmPivot.rotation.x = -0.9 + Math.sin(t * 11) * 0.88;
      maintenanceRig.rightArmPivot.rotation.z = Math.cos(t * 9) * 0.18;
      maintenanceRig.leftArmPivot.rotation.x = -0.35 + Math.sin(t * 5) * 0.08;
      maintenanceRig.headGroup.rotation.x = Math.sin(t * 3) * 0.06;
    } else {
      maintenanceRig.bodyRig.position.y = Math.sin(t * 2.2) * 0.018;
      maintenanceRig.headGroup.rotation.x = 0.18 + Math.sin(t * 1.7) * 0.045;
      maintenanceRig.leftArmPivot.rotation.set(-0.15, 0, 0);
      maintenanceRig.rightArmPivot.rotation.set(-0.28 + Math.sin(t * 1.8) * 0.04, 0, 0);
      maintenanceRig.leftLegPivot.rotation.set(0, 0, 0);
      maintenanceRig.rightLegPivot.rotation.set(0, 0, 0);
    }

    const sparksOn = officeMaintenance.mode === 'WORKING' && Math.sin(t * 20) > 0.25;
    maintenanceRig.maintenanceSparks.forEach((spark, index) => {
      spark.visible = sparksOn && (index + Math.floor(t * 14)) % 3 !== 0;
      spark.position.y = -0.25 + Math.sin(t * 16 + index * 1.7) * 0.14;
      spark.scale.setScalar(0.7 + Math.abs(Math.sin(t * 13 + index)) * 0.8);
    });
    maintenanceSparkLight.intensity = sparksOn ? 0.5 + Math.abs(Math.sin(t * 18)) * 1.2 : 0;

    const maintenanceBadge = document.getElementById('badge-office-maintenance');
    const maintenanceStatus = document.getElementById('office-maintenance-status');
    const maintenanceDot = document.getElementById('office-maintenance-dot');
    tmpHead.set(maintenanceRoot.position.x, maintenanceRoot.position.y + 1.48, maintenanceRoot.position.z);
    tmpHead.project(camera);
    if (maintenanceBadge) {
      if (tmpHead.z > 1 || tmpHead.z < -1) {
        maintenanceBadge.style.display = 'none';
      } else {
        maintenanceBadge.style.display = 'flex';
        maintenanceBadge.style.left = Math.max(70, Math.min(window.innerWidth - 70, (tmpHead.x * 0.5 + 0.5) * window.innerWidth)) + 'px';
        maintenanceBadge.style.top = Math.max(76, Math.min(window.innerHeight - 24, (1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight)) + 'px';
        maintenanceBadge.classList.toggle('is-active', !['IDLE_WORKSHOP', 'IDLE_FASUM', 'WALKING_HOME'].includes(officeMaintenance.mode));
      }
    }
    if (maintenanceStatus) {
      maintenanceStatus.textContent = officeMaintenance.mode === 'IDLE_FASUM'
        ? 'Ngopi di Coffeeshop ☕'
        : officeMaintenance.mode === 'IDLE_WORKSHOP'
          ? 'Standby Bengkel'
          : officeMaintenance.mode === 'WALKING_HOME'
            ? 'Kembali ke Bengkel'
            : `Renovasi Kantor: ${officeMaintenance.filename || 'office-3d.blade.php'}`;
    }
    if (maintenanceDot) {
      maintenanceDot.classList.toggle('pulse', !['IDLE_WORKSHOP', 'IDLE_FASUM', 'WALKING_HOME'].includes(officeMaintenance.mode));
    }

    const courierRoot = gitCourier.rig.root;
    const courierRig = gitCourier.rig;
    if (gitCourier.state === 'PAUSING') {
      gitCourier.pauseTimer -= dt;
      courierRig.bodyRig.position.y = Math.sin(t * 3) * 0.02;
      courierRig.leftLegPivot.rotation.set(0, 0, 0);
      courierRig.rightLegPivot.rotation.set(0, 0, 0);
      if (gitCourier.pauseTimer <= 0) advanceGitCourierRoute();
    } else if (gitCourier.state === 'UPLOADING') {
      gitCourier.uploadTimer -= dt;
      if (gitCourier.uploadTimer <= 0) {
        gitCourier.state = 'IDLE';
        gitCourier.currentFloor = 1;
        courierRoot.position.copy(gitCourierLounge);
        courierRoot.rotation.y = Math.PI;
        courierCoffeeCup.visible = true;
        courierPackage.visible = false;
        drawGitTerminal(gitCourier.commitMessage);
      } else {
        courierRoot.rotation.y = -3 * Math.PI / 4;
        courierRig.bodyRig.position.y = Math.sin(t * 4) * 0.018;
        courierRig.leftArmPivot.rotation.set(-0.88, 0, -0.12);
        courierRig.rightArmPivot.rotation.set(-1.28 + Math.sin(t * 12) * 0.12, 0, 0.08);
        courierRig.headGroup.rotation.x = Math.sin(t * 3.5) * 0.06;
      }
    } else if (gitCourier.state === 'COLLECTING') {
      if (gitCourier.path.length > 0) {
        const target = gitCourier.path[0];
        const dx = target.x - courierRoot.position.x;
        const dy = target.y - courierRoot.position.y;
        const dz = target.z - courierRoot.position.z;
        const distance = Math.hypot(dx, dy, dz);
        if (distance <= 0.12) {
          courierRoot.position.copy(target);
          gitCourier.path.shift();
        } else {
          const step = Math.min(distance, 5.6 * dt);
          courierRoot.position.x += (dx / distance) * step;
          courierRoot.position.y += (dy / distance) * step;
          courierRoot.position.z += (dz / distance) * step;
          gitCourier.walkPhase += dt * 16;
          const stride = Math.sin(gitCourier.walkPhase);
          courierRig.leftLegPivot.rotation.x = stride * 0.58;
          courierRig.rightLegPivot.rotation.x = -stride * 0.58;
          courierRig.leftArmPivot.rotation.x = -stride * 0.46;
          courierRig.rightArmPivot.rotation.x = stride * 0.46;
          courierRig.bodyRig.position.y = Math.abs(Math.cos(gitCourier.walkPhase)) * 0.055;
          if (Math.hypot(dx, dz) > 0.02) {
            const yaw = Math.atan2(dx, dz);
            let diff = yaw - courierRoot.rotation.y;
            while (diff > Math.PI) diff -= Math.PI * 2;
            while (diff < -Math.PI) diff += Math.PI * 2;
            courierRoot.rotation.y += diff * Math.min(1, dt * 14);
          }
        }
        gitCourier.currentFloor = courierRoot.position.y > 1.8 ? 2 : 1;
      }
      if (gitCourier.path.length === 0) {
        const destination = gitCourier.route[gitCourier.routeIndex];
        if (destination.floor > 0) gitCourier.currentFloor = destination.floor;
        gitCourier.routeIndex += 1;
        gitCourier.pauseTimer = 0.55;
        gitCourier.state = 'PAUSING';
      }
    } else {
      courierCoffeeCup.visible = true;
      courierRig.bodyRig.position.y = Math.sin(t * 2.4) * 0.018;
      courierRig.headGroup.rotation.x = 0.12 + Math.sin(t * 1.7) * 0.04;
      courierRig.leftArmPivot.rotation.set(-0.35 - Math.max(0, Math.sin(t * 0.9)) * 0.36, 0, 0);
      courierRig.rightArmPivot.rotation.set(-0.18 + Math.sin(t * 1.8) * 0.08, 0, 0);
      courierRig.leftLegPivot.rotation.set(0, 0, 0);
      courierRig.rightLegPivot.rotation.set(0, 0, 0);
    }

    courierBackpack.material.emissiveIntensity = gitCourier.state === 'IDLE'
      ? 0.75
      : 1.2 + Math.abs(Math.sin(t * 10)) * 0.9;
    gitServerLeds.forEach((material, index) => {
      const active = gitCourier.state !== 'IDLE';
      material.emissiveIntensity = active ? 0.7 + Math.abs(Math.sin(t * 12 + index)) * 1.8 : 0.7;
    });
    if (gitUplinkBeam) {
      gitUplinkBeam.visible = gitCourier.state === 'UPLOADING';
      gitUplinkBeam.material.opacity = 0.28 + Math.abs(Math.sin(t * 8)) * 0.36;
    }

    const courierBadge = document.getElementById('badge-git-courier');
    const courierStatus = document.getElementById('git-courier-status');
    const courierDot = document.getElementById('git-courier-dot');
    tmpHead.set(courierRoot.position.x, courierRoot.position.y + 1.42, courierRoot.position.z);
    tmpHead.project(camera);
    if (courierBadge) {
      if (tmpHead.z > 1 || tmpHead.z < -1) {
        courierBadge.style.display = 'none';
      } else {
        courierBadge.style.display = 'flex';
        courierBadge.style.left = Math.max(70, Math.min(window.innerWidth - 70, (tmpHead.x * 0.5 + 0.5) * window.innerWidth)) + 'px';
        courierBadge.style.top = Math.max(76, Math.min(window.innerHeight - 24, (1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight)) + 'px';
        courierBadge.classList.toggle('is-active', gitCourier.state !== 'IDLE');
      }
    }
    if (courierStatus) {
      courierStatus.textContent = gitCourier.state === 'IDLE'
        ? 'Ngopi di Coffeeshop ☕'
        : gitCourier.state === 'UPLOADING'
          ? 'Uploading to GitHub...'
          : 'Mengumpulkan paket kode...';
    }
    if (courierDot) courierDot.classList.toggle('pulse', gitCourier.state !== 'IDLE');

    // Senior QA sleeps between audits and patrols, but wakes immediately for an audit.
    const qaRoot = seniorQa.rig.root;
    seniorQa.auditTimer = Math.max(0, seniorQa.auditTimer - dt);
    const qaActive = seniorQa.auditTimer > 0;
    if (qaCopilotProjection) {
      qaCopilotProjection.visible = qaActive;
      qaCopilotProjection.rotation.y = Math.sin(t * 0.8) * 0.08;
      qaCopilotProjection.children[0].position.y = 0.75 + Math.sin(t * 3) * 0.035;
    }
    if (!qaActive && (seniorQa.state === 'AUDIT_TRAVEL' || seniorQa.state === 'AUDITING')) {
      returnSeniorQaToBed();
    }
    if (seniorQa.state === 'SLEEPING') {
      seniorQa.patrolTimer -= dt;
      if (seniorQa.patrolTimer <= 0 && !qaActive) startSeniorQaPatrol();
    } else if (seniorQa.state === 'PATROL_PAUSE') {
      seniorQa.pauseTimer -= dt;
      if (seniorQa.pauseTimer <= 0) advanceSeniorQaRoute();
    }

    const qaMoving = ['PATROL_TRAVEL', 'AUDIT_TRAVEL', 'RETURNING_TO_BED'].includes(seniorQa.state);
    if (qaMoving) {
      if (seniorQa.path.length > 0) {
        const target = seniorQa.path[0];
        const dx = target.x - qaRoot.position.x;
        const dy = target.y - qaRoot.position.y;
        const dz = target.z - qaRoot.position.z;
        const distance = Math.hypot(dx, dy, dz);
        if (distance <= 0.12) {
          qaRoot.position.copy(target);
          seniorQa.path.shift();
        } else {
          const step = Math.min(distance, 4.4 * dt);
          qaRoot.position.x += (dx / distance) * step;
          qaRoot.position.y += (dy / distance) * step;
          qaRoot.position.z += (dz / distance) * step;
          seniorQa.walkPhase += dt * 13;
          const stride = Math.sin(seniorQa.walkPhase);
          seniorQa.rig.leftLegPivot.rotation.x = stride * 0.55;
          seniorQa.rig.rightLegPivot.rotation.x = -stride * 0.55;
          seniorQa.rig.leftArmPivot.rotation.x = -stride * 0.42;
          seniorQa.rig.rightArmPivot.rotation.x = stride * 0.42;
          seniorQa.rig.bodyRig.position.y = Math.abs(Math.cos(seniorQa.walkPhase)) * 0.05;
          if (Math.hypot(dx, dz) > 0.02) {
            const yaw = Math.atan2(dx, dz);
            let diff = yaw - qaRoot.rotation.y;
            while (diff > Math.PI) diff -= Math.PI * 2;
            while (diff < -Math.PI) diff += Math.PI * 2;
            qaRoot.rotation.y += diff * Math.min(1, dt * 12);
          }
        }
        seniorQa.currentFloor = qaRoot.position.y > FLOOR3_Y - 1.2 ? 3 : qaRoot.position.y > 1.8 ? 2 : 1;
      }

      if (seniorQa.path.length === 0) {
        if (seniorQa.state === 'AUDIT_TRAVEL') {
          seniorQa.currentFloor = 3;
          seniorQa.state = 'AUDITING';
        } else if (seniorQa.state === 'PATROL_TRAVEL') {
          seniorQa.currentFloor = seniorQa.route[seniorQa.routeIndex].floor;
          seniorQa.routeIndex += 1;
          seniorQa.pauseTimer = 2.2;
          seniorQa.state = 'PATROL_PAUSE';
        } else {
          seniorQa.currentFloor = 3;
          seniorQa.state = 'SLEEPING';
          seniorQa.patrolTimer = 25;
          qaRoot.position.copy(seniorQaBedPosition);
        }
      }
    }

    const qaSleeping = seniorQa.state === 'SLEEPING';
    seniorQa.rig.zzzSprite.visible = qaSleeping;
    if (qaSleeping) {
      qaRoot.position.copy(seniorQaBedPosition);
      qaRoot.rotation.y = Math.PI;
      seniorQa.rig.bodyRig.rotation.set(-Math.PI / 2, 0, 0);
      seniorQa.rig.bodyRig.position.set(0, 0.08, 0.48);
      seniorQa.rig.leftArmPivot.rotation.set(0, 0, 0.12);
      seniorQa.rig.rightArmPivot.rotation.set(0, 0, -0.12);
      seniorQa.rig.leftLegPivot.rotation.set(0, 0, 0);
      seniorQa.rig.rightLegPivot.rotation.set(0, 0, 0);
      seniorQa.rig.zzzSprite.position.set(0, 0.72 + Math.sin(t * 2.1) * 0.1, -0.45);
    } else {
      seniorQa.rig.bodyRig.rotation.set(0, 0, 0);
      if (seniorQa.state === 'AUDITING') {
        seniorQa.rig.leftArmPivot.rotation.set(-0.95 + Math.sin(t * 8) * 0.12, 0, 0);
        seniorQa.rig.rightArmPivot.rotation.set(-0.72, 0, Math.sin(t * 5) * 0.12);
        seniorQa.rig.headGroup.rotation.x = Math.sin(t * 4.5) * 0.08;
      } else if (!qaMoving) {
        seniorQa.rig.bodyRig.position.y = Math.sin(t * 2) * 0.02;
        seniorQa.rig.leftArmPivot.rotation.set(-0.12, 0, 0);
        seniorQa.rig.rightArmPivot.rotation.set(-0.08, 0, 0);
      }
    }

    const qaBadge = document.getElementById('badge-senior-qa');
    const qaStatus = document.getElementById('senior-qa-status');
    const qaDot = document.getElementById('senior-qa-dot');
    tmpHead.set(qaRoot.position.x, qaRoot.position.y + (qaSleeping ? 0.58 : 1.48), qaRoot.position.z);
    tmpHead.project(camera);
    if (qaBadge) {
      if (tmpHead.z > 1 || tmpHead.z < -1) {
        qaBadge.style.display = 'none';
      } else {
        qaBadge.style.display = 'flex';
        qaBadge.style.left = Math.max(66, Math.min(window.innerWidth - 66, (tmpHead.x * 0.5 + 0.5) * window.innerWidth)) + 'px';
        qaBadge.style.top = Math.max(76, Math.min(window.innerHeight - 24, (1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight)) + 'px';
        qaBadge.classList.toggle('is-active', qaActive);
      }
    }
    if (qaStatus) {
      const praying = seniorQa.state === 'PATROL_PAUSE'
        && seniorQa.route[seniorQa.routeIndex - 1]?.outdoor;
      qaStatus.textContent = qaActive
        ? 'Audit Bareng Boss Copilot'
        : (qaSleeping
          ? 'Tidur / Standby Audit'
          : (praying
            ? 'Ibadah di Masjid 🕌'
            : (seniorQa.state === 'RETURNING_TO_BED'
              ? 'Kembali ke Kamar Pribadi'
              : (seniorQa.currentFloor === 3 ? 'Menyapa para Bos' : `Patroli Lantai ${seniorQa.currentFloor}`))));
    }
    if (qaDot) qaDot.classList.toggle('pulse', qaActive);

    const qaTargets = [
      ...Object.values(agents).map(agent => agent.rig.root),
      ...Object.values(bosses).map(boss => boss.rig.root),
    ];
    const qaOrigin = qaRoot.position.clone().add(new THREE.Vector3(0, 1.1, 0));
    qaScanBeams.forEach((beam, index) => {
      const targetRoot = qaTargets[index];
      if (!qaActive || !targetRoot) {
        beam.visible = false;
        return;
      }
      tmpEnd.set(targetRoot.position.x, targetRoot.position.y + 1.08, targetRoot.position.z);
      tmpBeamDir.subVectors(tmpEnd, qaOrigin);
      const beamLength = tmpBeamDir.length();
      beam.position.copy(qaOrigin).addScaledVector(tmpBeamDir, 0.5);
      beam.scale.set(1, beamLength, 1);
      beam.quaternion.setFromUnitVectors(UP_AXIS, tmpBeamDir.normalize());
      beam.material.opacity = 0.22 + 0.2 * Math.abs(Math.sin(t * 8 + index * 0.4));
      beam.visible = beamLength > 0.05;
    });

    if (qaRadarCtx && qaRadarTex && t - lastQaRadarDraw >= 0.12) {
      lastQaRadarDraw = t;
      drawQaRadar(qaRadarCtx, 512, 288, qaActive, t);
      qaRadarTex.needsUpdate = true;
    }

    // ─────────────────────────────────────────────────────────────
    // UPDATE 3 AI BOSSES ON FLOOR 3 + ENERGY BEAMS + PATROL + COMMAND WALL
    // ─────────────────────────────────────────────────────────────
    const workingEmployees = Object.values(agents).filter(ag => ag.state === 'WORKING');
    const busyAnyWorker = Object.values(agents).some(ag => ag.wantActive);
    const activeBossList = Object.values(bosses).filter(b => b.wantActive);

    // Executive chair gentle idle/active swivel
    if (agSwivelChair) agSwivelChair.rotation.y = Math.sin(t * 0.7) * (bosses.antigravity.wantActive ? 0.12 : 0.25);
    if (kcSwivelChair) kcSwivelChair.rotation.y = Math.cos(t * 0.7) * (bosses.kilocode.wantActive ? 0.12 : 0.25);
    if (copilotSwivelChair) copilotSwivelChair.rotation.y = Math.sin(t * 0.65) * (bosses.copilot.wantActive ? 0.12 : 0.25);

    Object.entries(bosses).forEach(([bossId, b], bIdx) => {
      const rig = b.rig;
      const root = rig.root;
      const cfg = b.cfg;

      if (b.pillTimer > 0) {
        b.pillTimer -= dt;
        if (b.pillTimer <= 0) {
          b.pillMsg = null;
          b.pillAlert = false;
        }
      }
      if (b.panicTimer > 0) b.panicTimer -= dt;
      if (b.clapTimer > 0) b.clapTimer -= dt;
      if (b.megaphoneTimer > 0) b.megaphoneTimer -= dt;

      // Movement along multi-floor path
      if (b.path.length > 0) {
        rig.bodyRig.rotation.set(0, 0, 0);
        rig.coffeeMug.visible = !b.wantActive && b.state === 'WALKING_TO_IDLE';
        rig.megaphone.visible = b.wantActive && (b.state === 'WALKING_TO_DESK');

        const target = b.path[0];
        const dx = target.x - root.position.x;
        const dy = target.y - root.position.y;
        const dz = target.z - root.position.z;
        const dist = Math.hypot(dx, dy, dz);

        if (dist < 0.11) {
          root.position.copy(target);
          b.currentFloor = root.position.y > FLOOR3_Y - 1.2 ? 3 : root.position.y > 1.8 ? 2 : 1;
          b.path.shift();
        } else {
          const step = Math.min(dist, BOSS_WALK_SPEED * dt);
          root.position.x += (dx / dist) * step;
          root.position.y += (dy / dist) * step;
          root.position.z += (dz / dist) * step;
          b.currentFloor = root.position.y > FLOOR3_Y - 1.2 ? 3 : root.position.y > 1.8 ? 2 : 1;

          if (Math.hypot(dx, dz) > 0.02) {
            const yaw = Math.atan2(dx, dz);
            let diff = yaw - root.rotation.y;
            while (diff > Math.PI) diff -= Math.PI * 2;
            while (diff < -Math.PI) diff += Math.PI * 2;
            root.rotation.y += diff * Math.min(1, dt * 12);
          }

          b.walkPhase += dt * 12;
          const sw = Math.sin(b.walkPhase);
          rig.leftLegPivot.rotation.set(sw * 0.52, 0, 0);
          rig.rightLegPivot.rotation.set(-sw * 0.52, 0, 0);
          rig.leftArmPivot.rotation.set(-sw * 0.42, 0, 0);
          rig.rightArmPivot.rotation.set(sw * 0.42, 0, 0);
          rig.bodyRig.position.y = Math.abs(Math.cos(b.walkPhase)) * 0.05;
        }
      } else {
        rig.leftLegPivot.rotation.set(0, 0, 0);
        rig.rightLegPivot.rotation.set(0, 0, 0);
        rig.bodyRig.position.y = 0;

        if (b.state === 'WALKING_TO_IDLE') {
          if (b.nextIdleState === 'IDLE_SOFA_LIE') {
            b.state = 'IDLE_SOFA_LIE';
            root.position.copy(cfg.loungeLie);
            root.rotation.y = cfg.loungeRotY;
            b.currentFloor = 3;
          } else if (b.nextIdleState === 'IDLE_FASUM' && b.fasumSpot) {
            b.state = 'IDLE_FASUM';
            root.position.copy(b.fasumSpot.position);
            root.rotation.y = b.fasumSpot.rotation;
            b.currentFloor = 1;
          } else if (b.nextIdleState === 'ALL_HANDS' && b.meetingTarget) {
            b.state = 'ALL_HANDS';
            root.position.copy(b.meetingTarget);
            root.rotation.y = Math.PI;
            b.currentFloor = 1;
          } else {
            b.state = 'IDLE_BALCONY';
            root.position.copy(cfg.balconyPos);
            root.rotation.y = cfg.balconyRotY;
            b.currentFloor = 3;
          }
        } else if (b.state === 'WALKING_TO_DESK' || b.state === 'PATROL_RETURNING') {
          b.state = 'ACTIVE_AT_DESK';
          b.currentFloor = 3;
        } else if (b.state === 'PATROL_GOING') {
          b.state = 'PATROL_INSPECTING';
          b.inspectTimer = 5.0;
          showBossPill(bossId, '👀 Sidak langsung!', 4.8);
        }
      }

      // Stationary poses when path is empty
      if (b.path.length === 0) {
        if (b.state === 'ALL_HANDS') {
          rig.bodyRig.rotation.set(0, 0, 0);
          rig.bodyRig.position.y = Math.sin(t * 1.4 + bIdx) * 0.015;
          rig.coffeeMug.visible = false;
          rig.megaphone.visible = false;
          rig.leftArmPivot.rotation.set(0.06, 0, 0.04);
          rig.rightArmPivot.rotation.set(0.06, 0, -0.04);
          rig.headGroup.rotation.set(0.02, Math.sin(t * 0.7 + bIdx) * 0.04, 0);
        } else if (b.state === 'IDLE_SOFA_LIE') {
          rig.coffeeMug.visible = false;
          rig.megaphone.visible = false;
          root.position.copy(cfg.loungeLie);
          root.rotation.y = cfg.loungeRotY;
          rig.bodyRig.rotation.set(-Math.PI / 2, 0, 0);
          rig.bodyRig.position.set(0, 0.08, 0.52);
          rig.leftArmPivot.rotation.set(0, 0, 0.16);
          rig.rightArmPivot.rotation.set(0, 0, -0.16);
          rig.headGroup.rotation.set(0, Math.sin(t * 0.8 + bIdx) * 0.15, 0);

          b.idleTimer -= dt;
          if (b.idleTimer <= 0 && !b.wantActive) {
            sendBossToRest(b);
          }
        } else if (b.state === 'IDLE_BALCONY') {
          rig.bodyRig.rotation.set(0, 0, 0);
          rig.bodyRig.position.y = Math.sin(t * 1.8 + bIdx) * 0.02;
          rig.coffeeMug.visible = true;
          rig.megaphone.visible = false;
          // Gently sip coffee overlooking balcony
          const sip = Math.max(0, Math.sin(t * 0.9 + bIdx * 1.4));
          rig.leftArmPivot.rotation.set(-0.65 - sip * 0.55, 0.25, 0);
          rig.rightArmPivot.rotation.set(0, 0, -0.08);
          rig.headGroup.rotation.set(0.08, Math.sin(t * 0.6 + bIdx) * 0.28, 0);

          const yaw = Math.atan2(0, 5);
          let diff = yaw - root.rotation.y;
          while (diff > Math.PI) diff -= Math.PI * 2;
          while (diff < -Math.PI) diff += Math.PI * 2;
          root.rotation.y += diff * Math.min(1, dt * 8);

          b.idleTimer -= dt;
          if (b.idleTimer <= 0 && !b.wantActive) {
            sendBossToRest(b);
          }
        } else if (b.state === 'IDLE_FASUM' && b.fasumSpot) {
          rig.bodyRig.rotation.set(0, 0, 0);
          rig.bodyRig.position.y = Math.sin(t * 1.8 + bIdx) * 0.02;
          rig.coffeeMug.visible = b.fasumSpot.activity === 'coffee';
          rig.megaphone.visible = false;
          if (b.fasumSpot.activity === 'fishing') {
            rig.leftArmPivot.rotation.set(-0.56 + Math.sin(t * 1.2 + bIdx) * 0.1, 0, 0);
            rig.rightArmPivot.rotation.set(-0.72 + Math.sin(t * 1.6 + bIdx) * 0.08, 0, 0);
            rig.bodyRig.position.y -= 0.22;
          } else if (b.fasumSpot.activity === 'prayer') {
            rig.leftArmPivot.rotation.set(0.06, 0, 0.04);
            rig.rightArmPivot.rotation.set(0.06, 0, -0.04);
            rig.headGroup.rotation.set(0.02, 0, 0);
          } else if (b.fasumSpot.activity === 'badminton') {
            rig.rightArmPivot.rotation.set(-0.72 + Math.sin(t * 5.8 + bIdx) * 0.5, 0, 0);
            rig.leftArmPivot.rotation.set(0.12, 0, 0);
          } else {
            const sip = Math.max(0, Math.sin(t * 0.9 + bIdx * 1.4));
            rig.leftArmPivot.rotation.set(-0.65 - sip * 0.48, 0.2, 0);
            rig.rightArmPivot.rotation.set(-0.1 + Math.sin(t * 2 + bIdx) * 0.14, 0, 0);
            rig.headGroup.rotation.set(0.04, Math.sin(t * 0.7 + bIdx) * 0.16, 0);
          }
          b.idleTimer -= dt;
          if (b.idleTimer <= 0 && !b.wantActive) sendBossToRest(b);
        } else if (b.state === 'PATROL_INSPECTING') {
          // Berdiri berkacak pinggang sambil mengangguk mengawasi selama 5 detik!
          rig.bodyRig.rotation.set(0, 0, 0);
          rig.coffeeMug.visible = false;
          rig.megaphone.visible = false;
          // Hands on hips (kacak pinggang)
          rig.leftArmPivot.rotation.set(-0.22, 0.25, -0.42);
          rig.rightArmPivot.rotation.set(-0.22, -0.25, 0.42);
          // Nodding head firmly
          rig.headGroup.rotation.set(Math.sin(t * 5.2) * 0.16, 0, 0);

          const inspectedAg = agents[b.inspectTargetId];
          const lookTarget = inspectedAg ? inspectedAg.rig.root.position : b.inspectFacePos;
          if (lookTarget) {
            const yaw = Math.atan2(lookTarget.x - root.position.x, lookTarget.z - root.position.z);
            let diff = yaw - root.rotation.y;
            while (diff > Math.PI) diff -= Math.PI * 2;
            while (diff < -Math.PI) diff += Math.PI * 2;
            root.rotation.y += diff * Math.min(1, dt * 10);
          }

          b.inspectTimer -= dt;
          if (b.inspectTimer <= 0) {
            b.state = 'PATROL_RETURNING';
            b.path = findBossPath(b.currentFloor, root.position, 3, cfg.deskStandPos);
            b.patrolTimer = 15 + Math.random() * 5;
            showBossPill(bossId, '👑 Balik Penthouse!', 2.2);
          }
        } else if (b.state === 'ACTIVE_AT_DESK') {
          rig.bodyRig.rotation.set(0, 0, 0);
          rig.coffeeMug.visible = false;

          const yaw = Math.atan2(cfg.deskFacePos.x - root.position.x, cfg.deskFacePos.z - root.position.z);
          let diff = yaw - root.rotation.y;
          while (diff > Math.PI) diff -= Math.PI * 2;
          while (diff < -Math.PI) diff += Math.PI * 2;
          root.rotation.y += diff * Math.min(1, dt * 10);

          if (b.panicTimer > 0) {
            // Panik waving both arms when laravel.log error occurs!
            rig.megaphone.visible = false;
            rig.leftArmPivot.rotation.set(-2.3 + Math.sin(t * 16) * 0.45, 0, -0.35);
            rig.rightArmPivot.rotation.set(-2.3 + Math.cos(t * 16) * 0.45, 0, 0.35);
            rig.bodyRig.position.y = Math.abs(Math.sin(t * 10)) * 0.08;
            rig.headGroup.rotation.set(0, Math.sin(t * 14) * 0.25, 0);
          } else if (b.clapTimer > 0) {
            // Bertepuk tangan saat pekerjaan selesai!
            rig.megaphone.visible = false;
            const clapWave = 0.25 + Math.abs(Math.sin(t * 14)) * 0.42;
            rig.leftArmPivot.rotation.set(-1.1, 0.55 - clapWave * 0.6, 0);
            rig.rightArmPivot.rotation.set(-1.1, -0.55 + clapWave * 0.6, 0);
            rig.headGroup.rotation.set(Math.sin(t * 6) * 0.1, 0, 0);
          } else if (busyAnyWorker) {
            // Mengangkat megaphone & memberi komando!
            rig.megaphone.visible = true;
            const megLift = b.megaphoneTimer > 0 ? -1.42 + Math.sin(t * 8) * 0.18 : -1.05 + Math.sin(t * 2.8) * 0.14;
            rig.rightArmPivot.rotation.set(megLift, 0, 0.1);
            rig.leftArmPivot.rotation.set(-0.55 + Math.sin(t * 3.5) * 0.12, 0.25, 0);
            rig.headGroup.rotation.set(0.06, Math.sin(t * 1.4 + bIdx) * 0.24, 0);
          } else {
            // Mengawasi siap di meja
            rig.megaphone.visible = true;
            rig.rightArmPivot.rotation.set(-0.45, 0, 0.05);
            rig.leftArmPivot.rotation.set(-0.35, 0, -0.05);
            rig.headGroup.rotation.set(0, Math.sin(t * 0.8 + bIdx) * 0.2, 0);
          }

          // Patrol Sidak Turun Tangga setiap 15-20 detik saat aktif & ada karyawan bekerja
          if (b.wantActive && workingEmployees.length > 0 && b.panicTimer <= 0) {
            b.patrolTimer -= dt;
            if (b.patrolTimer <= 0) {
              const targetEmp = workingEmployees[(bIdx + Math.floor(Math.random() * workingEmployees.length)) % workingEmployees.length];
              // Compute standing position strictly BEHIND the working employee
              const behindDir = new THREE.Vector3().subVectors(targetEmp.cfg.workPos, targetEmp.cfg.workFace).setY(0);
              if (behindDir.lengthSq() < 0.001) behindDir.set(0, 0, 1);
              behindDir.normalize().multiplyScalar(0.85);
              const inspectSpot = targetEmp.cfg.workPos.clone().add(behindDir);

              b.inspectTargetId = targetEmp.cfg.id;
              b.inspectPos = inspectSpot;
              b.inspectFacePos = targetEmp.cfg.workPos.clone();
              b.state = 'PATROL_GOING';
              b.path = findBossPath(3, root.position, targetEmp.cfg.floor, inspectSpot);
              b.patrolTimer = 15 + Math.random() * 5;
              showBossPill(bossId, `🔍 Sidak L${targetEmp.cfg.floor}!`, 2.6);
            }
          }
        }
      }

      // Holographic Energy Beams (from Boss desk/tablet on Floor 3 down through Floor 2 & 1 to working heads)
      const myBeams = bossBeams[bossId];
      myBeams.forEach(bm => { bm.mesh.visible = false; bm.orb.visible = false; });

      if (b.wantActive && (workingEmployees.length > 0 || b.panicTimer > 0)) {
        const beamOrigin = (b.state === 'ACTIVE_AT_DESK' && b.path.length === 0)
          ? cfg.tabletPos
          : (b.currentFloor === 3 ? cfg.tabletPos : root.position.clone().add(new THREE.Vector3(0, 1.05, 0)));

        // Split working employees cleanly across active bosses if both are active
        const activeBossIndex = activeBossList.indexOf(b);
        const myTargets = activeBossList.length > 1
          ? workingEmployees.filter((_, idx) => (idx % activeBossList.length) === activeBossIndex)
          : workingEmployees;

        myTargets.slice(0, 15).forEach((emp, i) => {
          const bm = myBeams[i];
          tmpEnd.set(emp.rig.root.position.x, emp.rig.root.position.y + 1.08, emp.rig.root.position.z);
          tmpBeamDir.subVectors(tmpEnd, beamOrigin);
          const len = tmpBeamDir.length();
          if (len > 0.05) {
            bm.mesh.position.copy(beamOrigin).addScaledVector(tmpBeamDir, 0.5);
            bm.mesh.scale.set(1, len, 1);
            bm.mesh.quaternion.setFromUnitVectors(UP_AXIS, tmpBeamDir.normalize());
            bm.mat.opacity = 0.28 + 0.22 * Math.abs(Math.sin(t * 5.0 + i * 0.7));
            bm.mesh.visible = true;

            const pulseProg = (t * 1.15 + i * 0.19) % 1;
            bm.orb.position.lerpVectors(beamOrigin, tmpEnd, pulseProg);
            bm.orb.visible = true;
          }
        });

        // Urgent Crimson Error Signal to Bug Hunter when laravel.log error occurs!
        if (b.panicTimer > 0 || currentBossSync.laravelLogActive) {
          const bugEmp = agents.bug_hunter;
          const errBm = myBeams[15];
          if (bugEmp && errBm) {
            const bugHead = new THREE.Vector3(
              bugEmp.rig.root.position.x,
              bugEmp.rig.root.position.y + 1.15,
              bugEmp.rig.root.position.z
            );
            tmpBeamDir.subVectors(bugHead, beamOrigin);
            const errLen = tmpBeamDir.length();
            if (errLen > 0.05) {
              errBm.mesh.position.copy(beamOrigin).addScaledVector(tmpBeamDir, 0.5);
              errBm.mesh.scale.set(1.5, errLen, 1.5);
              errBm.mesh.quaternion.setFromUnitVectors(UP_AXIS, tmpBeamDir.normalize());
              errBm.mat.opacity = 0.45 + 0.45 * Math.abs(Math.sin(t * 12));
              errBm.mesh.visible = true;

              errBm.orb.position.lerpVectors(beamOrigin, bugHead, (t * 2.4) % 1);
              errBm.orb.visible = true;
            }
          }
        }
      }

      // Project Boss floating badge + slim reaction pill
      const badgeEl = document.getElementById('badge-boss-' + bossId);
      const pillEl = document.getElementById('boss-pill-' + bossId);
      const statusIds = {
        antigravity: ['boss-ag-status', 'boss-ag-dot'],
        kilocode: ['boss-kc-status', 'boss-kc-dot'],
        copilot: ['boss-copilot-status', 'boss-copilot-dot'],
      }[bossId];
      const statusEl = document.getElementById(statusIds[0]);
      const dotEl = document.getElementById(statusIds[1]);

      const yOff = b.state === 'IDLE_SOFA_LIE' ? 0.72 : 1.48;
      tmpHead.set(root.position.x, root.position.y + yOff, root.position.z);
      tmpHead.project(camera);

      if (tmpHead.z > 1 || tmpHead.z < -1) {
        if (badgeEl) badgeEl.style.display = 'none';
        if (pillEl) pillEl.style.display = 'none';
      } else {
        const sx = (tmpHead.x * 0.5 + 0.5) * window.innerWidth;
        const sy = (1 - (tmpHead.y * 0.5 + 0.5)) * window.innerHeight;
        const cx = Math.max(66, Math.min(window.innerWidth - 66, sx));
        const cy = Math.max(76, Math.min(window.innerHeight - 24, sy));
        let badgeTop = cy;
        if (b.state === 'ALL_HANDS') {
          const badgeWidth = 132;
          const badgeHeight = 28;
          for (let attempt = 0; attempt < 12; attempt++) {
            const candidate = {
              left: cx - badgeWidth / 2,
              right: cx + badgeWidth / 2,
              top: badgeTop - badgeHeight,
              bottom: badgeTop,
            };
            const overlaps = fasumBadgePlacements.some(placed =>
              candidate.left < placed.right + 6
              && candidate.right + 6 > placed.left
              && candidate.top < placed.bottom + 5
              && candidate.bottom + 5 > placed.top
            );
            if (!overlaps) {
              fasumBadgePlacements.push(candidate);
              break;
            }
            badgeTop = Math.max(badgeHeight + 72, badgeTop - badgeHeight - 6);
          }
        }

        if (badgeEl) {
          badgeEl.style.display = 'flex';
          badgeEl.style.left = cx + 'px';
          badgeEl.style.top = badgeTop + 'px';
          badgeEl.classList.toggle('is-active', b.wantActive);
        }
        if (dotEl) dotEl.classList.toggle('pulse', b.wantActive);
        if (statusEl) {
          if (b.state === 'ALL_HANDS') {
            statusEl.textContent = 'All-Hands Meeting';
          } else if (bossId === 'copilot' && qaActive) {
            statusEl.textContent = b.wantActive ? '🤝 Pairing Senior QA' : '🤝 Audit Senior QA';
          } else {
            statusEl.textContent = !b.wantActive
              ? (b.state === 'IDLE_FASUM' ? (b.fasumSpot?.status || 'Santai di Fasum') : 'Santai VIP ☕')
              : (b.state === 'PATROL_INSPECTING' ? '👀 Sidak L' + b.currentFloor : (busyAnyWorker ? '📢 Memerintah' : '👁️ Standby VIP'));
          }
        }
        if (pillEl) {
          if (b.pillMsg) {
            pillEl.style.display = 'block';
            pillEl.style.left = cx + 'px';
            pillEl.style.top = Math.max(32, cy - 34) + 'px';
            pillEl.style.borderColor = b.pillAlert ? '#f43f5e' : cfg.hex;
            pillEl.style.color = b.pillAlert ? '#fecdd3' : '#ffffff';
            pillEl.textContent = b.pillMsg;
          } else {
            pillEl.style.display = 'none';
          }
        }
      }
    });

    // Update Command Wall Screen (~8 FPS throttle for smooth crisp CanvasTexture)
    if (commandWallCtx && commandWallTex && (t - lastCmdWallDraw >= 0.12)) {
      lastCmdWallDraw = t;
      const activeDivs = Object.values(agents)
        .filter(ag => ag.wantActive)
        .map(ag => {
          const meta = SPECIALIST_META.find(m => m.id === ag.cfg.id) || {};
          return {
            short: meta.short || ag.cfg.id.slice(0, 6),
            floor: ag.cfg.floor,
            hex: meta.hex || '#38bdf8',
            file: ag.activeFile || '',
          };
        });
      drawCommandWall(commandWallCtx, 1024, 256, activeDivs, {
        agActive: bosses.antigravity.wantActive,
        kcActive: bosses.kilocode.wantActive,
        copilotActive: bosses.copilot.wantActive,
        errActive: !!currentBossSync.laravelLogActive || Object.values(bosses).some(b => b.panicTimer > 0),
        t,
      });
      commandWallTex.needsUpdate = true;
    }

    let confettiActive = false;
    confettiParticles.forEach((particle, index) => {
      if (particle.age >= particle.lifetime) {
        confettiDummy.position.set(0, -1000, 0);
        confettiDummy.scale.setScalar(0);
      } else {
        confettiActive = true;
        particle.age += dt;
        particle.velocity.y -= 3.2 * dt;
        particle.position.addScaledVector(particle.velocity, dt);
        particle.rotation.x += particle.spin.x * dt;
        particle.rotation.y += particle.spin.y * dt;
        particle.rotation.z += particle.spin.z * dt;
        confettiDummy.position.copy(particle.position);
        confettiDummy.rotation.copy(particle.rotation);
        confettiDummy.scale.setScalar(Math.max(0.18, 1 - particle.age / particle.lifetime));
      }
      confettiDummy.updateMatrix();
      confettiMesh.setMatrixAt(index, confettiDummy.matrix);
    });
    confettiMesh.visible = confettiActive;
    if (confettiActive) confettiMesh.instanceMatrix.needsUpdate = true;

    if (helicopterRotor) helicopterRotor.rotation.y = t * 1.15;
    if (cargoDrone) {
      const hqState = window._hqState;
      const buildRunning = !!(hqState?.simAllActive || hqState?.activeCount > 0);
      cargoDrone.visible = buildRunning;
      if (buildRunning) {
        const flight = (t * 3.2) % 60;
        cargoDrone.position.set(-30 + flight, 12.6 + Math.sin(t * 2.4) * 0.3, -12.7 + Math.sin(t * 0.35) * 1.6);
        cargoDrone.rotation.y = Math.PI / 2;
        cargoDrone.userData.rotors.forEach(rotor => { rotor.rotation.y += dt * 25; });
      }
    }
    if (rainParticles.visible) {
      for (let i = 0; i < rainCount; i++) {
        rainPositions[i * 3 + 1] -= rainSpeeds[i] * dt;
        rainPositions[i * 3] += 1.1 * dt;
        if (rainPositions[i * 3 + 1] < -0.04) {
          rainPositions[i * 3] = (Math.random() - 0.5) * 70;
          rainPositions[i * 3 + 1] = 23 + Math.random() * 4;
          rainPositions[i * 3 + 2] = Math.random() * 65 - 5;
        }
      }
      rainGeometry.attributes.position.needsUpdate = true;
    }
    updateCeo(dt, t);

    controls.update();
    renderer.render(scene, camera);
  }
  animate();
  </script>
</body>
</html>
