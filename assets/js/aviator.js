/* ==========================================================================
   LuckyX aviator.js — live crash game with canvas flight animation
   ========================================================================== */
(function () {
  'use strict';

  var state = {
    round: null,
    roundId: 0,
    phase: 'betting',
    lastPhase: null,
    serverOffset: 0,
    synced: false,
    bettingEndsAt: 0,
    flightStart: 0,
    endedAt: 0,
    growthRate: 0.09,
    resultPause: 5,
    crashMultiplier: null,
    crashedAnimated: false,
    myBet: null,
    canCashout: false,
    balance: 0,
    minBet: 10,
    maxBet: 10000,
    stats: null,
    polling: false,
    pollTimer: null,
    refreshAgain: false,
    sound: localStorage.getItem('wx_sound') !== 'off',
    audioHintShown: false,
    lastTickSecond: null,
    placing: false,
    cashing: false,

    canvas: null,
    ctx: null,
    dpr: 1,
    w: 0,
    h: 0,
    stars: [],
    clouds: [],
    trail: [],
    particles: [],
    shockwaves: [],
    lastFrame: 0,
    lastBarScale: null,
    lastDanger: null,
    lastMultText: '',
    lastMultTone: '',
    lastClockText: '',
    lastClockLabel: '',
    lastMultLabel: '',
    lastNoteText: '',
    lastCashMult: '',
    lastCashValue: '',
    endPollRoundId: 0,
  };

  var el = {};
  var audioCtx = null;

  /* ---------------------------------------------------------------- cache */

  function cache() {
    el.round = document.getElementById('avi-round');
    el.players = document.getElementById('avi-players');
    el.status = document.getElementById('avi-status');
    el.statusText = document.getElementById('avi-status-text');
    el.stage = document.getElementById('avi-stage');
    el.canvas = document.getElementById('avi-canvas');
    el.flash = document.getElementById('avi-flash');
    el.crashBadge = document.getElementById('avi-crash-badge');
    el.mult = document.getElementById('avi-mult');
    if (el.mult) {
      el.mult.innerHTML = '<span class="avi-mult-num">1.00</span><span class="avi-mult-x">×</span>';
      el.multNum = el.mult.querySelector('.avi-mult-num');
    }
    el.multLabel = document.getElementById('avi-mult-label');
    el.clock = document.getElementById('avi-clock');
    el.clockLabel = document.getElementById('avi-clock-label');
    el.timerBar = document.getElementById('avi-timer-bar');
    el.pot = document.getElementById('avi-pot');
    el.betZone = document.getElementById('avi-bet-zone');
    el.betForm = document.getElementById('avi-bet-form');
    el.amount = document.getElementById('avi-amount');
    el.max = document.getElementById('avi-max');
    el.place = document.getElementById('avi-place');
    el.balance = document.getElementById('avi-balance');
    el.wait = document.getElementById('avi-wait');
    el.waitStake = document.getElementById('avi-wait-stake');
    el.cashWrap = document.getElementById('avi-cashout-wrap');
    el.cashBtn = document.getElementById('avi-cashout');
    el.cashMult = document.getElementById('avi-cashout-mult');
    el.cashValue = document.getElementById('avi-cashout-value');
    el.myBet = document.getElementById('avi-my-bet');
    el.myStake = document.getElementById('avi-my-stake');
    el.myState = document.getElementById('avi-my-state');
    el.note = document.getElementById('avi-note');
    el.liveFeed = document.getElementById('avi-live-feed');
    el.liveCount = document.getElementById('avi-live-count');
    el.history = document.getElementById('avi-history');
    el.soundToggle = document.getElementById('avi-sound-toggle');
    el.soundOn = document.querySelector('#avi-sound-toggle .sound-on-icon');
    el.soundOff = document.querySelector('#avi-sound-toggle .sound-off-icon');
  }

  /* ---------------------------------------------------------------- audio */

  function ensureAudio() {
    if (!audioCtx) {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return null;
      audioCtx = new Ctx();
    }
    if (audioCtx.state !== 'running') {
      try { audioCtx.resume(); } catch (e) { /* ignore */ }
    }
    return audioCtx;
  }

  function unlockAudio() {
    var ctx = ensureAudio();
    if (!ctx || ctx.state === 'running') return;
    try {
      if (ctx.state === 'suspended') ctx.resume();
      var buffer = ctx.createBuffer(1, 1, 22050);
      var src = ctx.createBufferSource();
      src.buffer = buffer;
      src.connect(ctx.destination);
      src.start(0);
    } catch (e) { /* ignore */ }
  }

  function tone(freq, duration, type, delay, volume) {
    if (!state.sound) return;
    var ctx = ensureAudio();
    if (!ctx) return;
    var play = function () {
      try {
        var start = ctx.currentTime + (delay || 0);
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.type = type || 'sine';
        osc.frequency.setValueAtTime(freq, start);
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(volume || 0.16, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(start);
        osc.stop(start + duration + 0.02);
      } catch (e) { /* ignore */ }
    };
    if (ctx.state === 'suspended') {
      var res = ctx.resume();
      if (res && res.then) res.then(play).catch(function () {});
      else play();
    } else {
      play();
    }
  }

  function updateSoundButton() {
    if (!el.soundToggle) return;
    el.soundToggle.classList.toggle('muted', !state.sound);
    el.soundToggle.setAttribute('title', state.sound ? 'Mute sounds' : 'Enable sounds');
    if (el.soundOn) el.soundOn.classList.toggle('hidden', !state.sound);
    if (el.soundOff) el.soundOff.classList.toggle('hidden', state.sound);
  }

  /* --------------------------------------------------------------- format */

  function pad(n) { return String(n).padStart(2, '0'); }

  function formatClock(seconds) {
    var s = Math.max(0, Math.floor(seconds));
    return pad(Math.floor(s / 60)) + ':' + pad(s % 60);
  }

  function roundPeriod(round) {
    if (!round) return '#------';
    return '#' + String(round.round_no || round.id || 0).padStart(6, '0');
  }

  function nowServer() {
    return Date.now() + state.serverOffset;
  }

  function setBalance(balance) {
    var value = Math.max(0, Number(balance) || 0);
    state.balance = value;
    if (el.balance) el.balance.textContent = fmtInr(value);
    document.querySelectorAll('.balance-val').forEach(function (item) {
      item.textContent = fmtInr(value).replace('₹', '');
    });
  }

  async function refreshBalance() {
    var data = await request('/user/wallet?action=balance');
    if (data && data.success) {
      setBalance(data.balance);
      return state.balance;
    }
    return null;
  }

  /* --------------------------------------------------------------- canvas */

  function resizeCanvas() {
    if (!el.canvas) return;
    var rect = el.canvas.getBoundingClientRect();
    state.dpr = Math.min(2, window.devicePixelRatio || 1);
    state.w = Math.max(1, rect.width);
    state.h = Math.max(1, rect.height);
    el.canvas.width = Math.round(state.w * state.dpr);
    el.canvas.height = Math.round(state.h * state.dpr);
    state.ctx = el.canvas.getContext('2d');
    if (state.ctx) {
      state.ctx.setTransform(state.dpr, 0, 0, state.dpr, 0, 0);
    }
    initSky();
  }

  function initSky() {
    state.stars = [];
    for (var i = 0; i < 46; i++) {
      state.stars.push({
        x: Math.random() * state.w,
        y: Math.random() * state.h * 0.72,
        r: 0.5 + Math.random() * 1.6,
        phase: Math.random() * Math.PI * 2,
        speed: 0.6 + Math.random() * 1.6,
      });
    }
    state.clouds = [];
    for (var j = 0; j < 4; j++) {
      state.clouds.push({
        x: Math.random() * state.w,
        y: state.h * (0.24 + Math.random() * 0.46),
        scale: 0.5 + Math.random() * 0.9,
        speed: 4 + Math.random() * 9,
      });
    }
  }

  function flightPoint(p) {
    p = Math.max(0, Math.min(1, p));
    var x0 = state.w * 0.09;
    var y0 = state.h * 0.82;
    var cx = state.w * 0.38;
    var cy = state.h * 0.62;
    var x1 = state.w * 0.90;
    var y1 = state.h * 0.18;
    var mt = 1 - p;
    return {
      x: mt * mt * x0 + 2 * mt * p * cx + p * p * x1,
      y: mt * mt * y0 + 2 * mt * p * cy + p * p * y1,
    };
  }

  function flightTangent(p) {
    p = Math.max(0, Math.min(1, p));
    var x0 = state.w * 0.09;
    var y0 = state.h * 0.82;
    var cx = state.w * 0.38;
    var cy = state.h * 0.62;
    var x1 = state.w * 0.90;
    var y1 = state.h * 0.18;
    var dx = 2 * (1 - p) * (cx - x0) + 2 * p * (x1 - cx);
    var dy = 2 * (1 - p) * (cy - y0) + 2 * p * (y1 - cy);
    return Math.atan2(dy, dx);
  }

  function flightProgress(elapsed) {
    if (!isFinite(elapsed) || elapsed <= 0) return 0;
    return Math.min(1, Math.pow(elapsed / 30, 1.35));
  }

  function currentMultiplier() {
    if (state.phase === 'result') return state.crashMultiplier || 1;
    if (state.phase !== 'flying') return 1;
    var elapsed = Math.max(0, (nowServer() - state.flightStart) / 1000);
    return Math.max(1, Math.exp(state.growthRate * elapsed));
  }

  function crashProgress() {
    var crash = state.crashMultiplier || 1;
    if (crash <= 1) return 0;
    var elapsed = Math.log(crash) / state.growthRate;
    return flightProgress(elapsed);
  }

  function spawnExplosion(x, y) {
    var palette = ['#ffd166', '#fb923c', '#ff4d6d', '#fff7ed', '#7dd3fc'];
    for (var i = 0; i < 74; i++) {
      var angle = Math.random() * Math.PI * 2;
      var speed = 40 + Math.random() * 230;
      state.particles.push({
        x: x,
        y: y,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed - 40,
        life: 0.55 + Math.random() * 0.9,
        maxLife: 0.55 + Math.random() * 0.9,
        size: 1.2 + Math.random() * 4.2,
        color: palette[Math.floor(Math.random() * palette.length)],
        gravity: 120 + Math.random() * 160,
      });
    }
    state.shockwaves.push({ x: x, y: y, r: 6, life: 0.7, maxLife: 0.7 });
  }

  function spawnCashoutBurst(x, y) {
    var palette = ['#22e58c', '#a7f3d0', '#ffd166', '#7dd3fc'];
    for (var i = 0; i < 34; i++) {
      var angle = -Math.PI / 2 + (Math.random() - 0.5) * 1.8;
      var speed = 60 + Math.random() * 160;
      state.particles.push({
        x: x,
        y: y,
        vx: Math.cos(angle) * speed,
        vy: Math.sin(angle) * speed,
        life: 0.45 + Math.random() * 0.6,
        maxLife: 0.45 + Math.random() * 0.6,
        size: 1 + Math.random() * 3,
        color: palette[Math.floor(Math.random() * palette.length)],
        gravity: 90,
      });
    }
  }

  function drawStars(time) {
    var ctx = state.ctx;
    for (var i = 0; i < state.stars.length; i++) {
      var star = state.stars[i];
      var twinkle = 0.35 + 0.65 * (0.5 + 0.5 * Math.sin(time * 0.001 * star.speed + star.phase));
      ctx.globalAlpha = twinkle;
      ctx.fillStyle = i % 5 === 0 ? '#7dd3fc' : '#e2e8f0';
      ctx.beginPath();
      ctx.arc(star.x, star.y, star.r, 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.globalAlpha = 1;
  }

  function drawClouds(dt) {
    var ctx = state.ctx;
    for (var i = 0; i < state.clouds.length; i++) {
      var c = state.clouds[i];
      c.x += c.speed * dt;
      if (c.x > state.w + 80 * c.scale) c.x = -90 * c.scale;
      ctx.save();
      ctx.globalAlpha = 0.10;
      ctx.fillStyle = '#dbeafe';
      ctx.translate(c.x, c.y);
      ctx.scale(c.scale, c.scale);
      ctx.beginPath();
      ctx.ellipse(0, 0, 34, 11, 0, 0, Math.PI * 2);
      ctx.ellipse(24, 3, 24, 8, 0, 0, Math.PI * 2);
      ctx.ellipse(-26, 4, 22, 7, 0, 0, Math.PI * 2);
      ctx.fill();
      ctx.restore();
    }
    ctx.globalAlpha = 1;
  }

  function drawPath() {
    var ctx = state.ctx;
    ctx.save();
    ctx.setLineDash([5, 8]);
    ctx.strokeStyle = 'rgba(125, 211, 252, 0.18)';
    ctx.lineWidth = 1.2;
    ctx.beginPath();
    var start = flightPoint(0);
    var mid = flightPoint(0.5);
    var end = flightPoint(1);
    ctx.moveTo(start.x, start.y);
    ctx.quadraticCurveTo(mid.x, mid.y, end.x, end.y);
    ctx.stroke();
    ctx.restore();
  }

  function drawPlane(x, y, angle, idle, time) {
    var ctx = state.ctx;
    var bob = idle ? Math.sin(time * 0.003) * 2.6 : 0;
    ctx.save();
    ctx.translate(x, y + bob);
    ctx.rotate(angle);

    // engine flame
    var flick = 9 + Math.random() * 9;
    var flame = ctx.createLinearGradient(-18, 0, -18 - flick, 0);
    flame.addColorStop(0, 'rgba(255, 209, 102, 0.95)');
    flame.addColorStop(0.55, 'rgba(251, 146, 60, 0.8)');
    flame.addColorStop(1, 'rgba(255, 77, 109, 0)');
    ctx.fillStyle = flame;
    ctx.beginPath();
    ctx.moveTo(-17, -4.5);
    ctx.lineTo(-18 - flick, 0);
    ctx.lineTo(-17, 4.5);
    ctx.closePath();
    ctx.fill();

    // body
    var body = ctx.createLinearGradient(-20, -8, 24, 8);
    body.addColorStop(0, '#cbd5e1');
    body.addColorStop(0.5, '#ffffff');
    body.addColorStop(1, '#94a3b8');
    ctx.fillStyle = body;
    ctx.beginPath();
    ctx.moveTo(24, 0);
    ctx.quadraticCurveTo(12, -7.5, -14, -5);
    ctx.quadraticCurveTo(-20, -3.5, -20, 0);
    ctx.quadraticCurveTo(-20, 3.5, -14, 5);
    ctx.quadraticCurveTo(12, 7.5, 24, 0);
    ctx.closePath();
    ctx.fill();

    // wings
    ctx.fillStyle = '#fb923c';
    ctx.beginPath();
    ctx.moveTo(2, -1);
    ctx.lineTo(-11, -16);
    ctx.lineTo(-3, -16);
    ctx.lineTo(10, -1);
    ctx.closePath();
    ctx.fill();
    ctx.beginPath();
    ctx.moveTo(2, 1);
    ctx.lineTo(-11, 16);
    ctx.lineTo(-3, 16);
    ctx.lineTo(10, 1);
    ctx.closePath();
    ctx.fill();

    // tail
    ctx.fillStyle = '#38bdf8';
    ctx.beginPath();
    ctx.moveTo(-12, 0);
    ctx.lineTo(-21, -11);
    ctx.lineTo(-16, -2);
    ctx.closePath();
    ctx.fill();
    ctx.beginPath();
    ctx.moveTo(-12, 0);
    ctx.lineTo(-21, 11);
    ctx.lineTo(-16, 2);
    ctx.closePath();
    ctx.fill();

    // cockpit
    ctx.fillStyle = '#0ea5e9';
    ctx.beginPath();
    ctx.ellipse(9, -2.4, 4.6, 2.2, -0.2, 0, Math.PI * 2);
    ctx.fill();

    // stripe
    ctx.strokeStyle = 'rgba(14, 165, 233, 0.65)';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(-9, 2.5);
    ctx.lineTo(15, 2.5);
    ctx.stroke();

    ctx.restore();
  }

  function drawTrail() {
    var ctx = state.ctx;
    for (var i = 0; i < state.trail.length; i++) {
      var t = state.trail[i];
      var alpha = Math.max(0, t.life) * 0.55;
      ctx.globalAlpha = alpha;
      ctx.fillStyle = t.hot ? '#fb923c' : '#7dd3fc';
      ctx.beginPath();
      ctx.arc(t.x, t.y, 1.1 + t.life * 3.4, 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.globalAlpha = 1;
  }

  function drawParticles(dt) {
    var ctx = state.ctx;
    for (var i = state.particles.length - 1; i >= 0; i--) {
      var p = state.particles[i];
      p.life -= dt;
      if (p.life <= 0) {
        state.particles.splice(i, 1);
        continue;
      }
      p.vy += p.gravity * dt;
      p.x += p.vx * dt;
      p.y += p.vy * dt;
      var a = Math.max(0, p.life / p.maxLife);
      ctx.globalAlpha = a;
      ctx.fillStyle = p.color;
      ctx.beginPath();
      ctx.arc(p.x, p.y, p.size * (0.35 + a * 0.65), 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.globalAlpha = 1;

    for (var j = state.shockwaves.length - 1; j >= 0; j--) {
      var s = state.shockwaves[j];
      s.life -= dt;
      if (s.life <= 0) {
        state.shockwaves.splice(j, 1);
        continue;
      }
      s.r += 280 * dt;
      var sa = Math.max(0, s.life / s.maxLife);
      ctx.globalAlpha = sa * 0.5;
      ctx.strokeStyle = '#ffd166';
      ctx.lineWidth = 2;
      ctx.beginPath();
      ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
      ctx.stroke();
    }
    ctx.globalAlpha = 1;
  }

  function drawFrame(now) {
    if (!state.ctx) return;
    var dt = state.lastFrame ? Math.min(0.05, (now - state.lastFrame) / 1000) : 0.016;
    state.lastFrame = now;

    var ctx = state.ctx;
    ctx.clearRect(0, 0, state.w, state.h);
    drawStars(now);
    drawClouds(dt);
    drawPath();

    var pos;
    var angle;
    var time = now;

    if (state.phase === 'result') {
      pos = flightPoint(crashProgress());
      angle = flightTangent(crashProgress());
      // Debris / smoke remains only through particles.
    } else if (state.phase === 'flying') {
      var elapsed = Math.max(0, (nowServer() - state.flightStart) / 1000);
      var p = flightProgress(elapsed);
      pos = flightPoint(p);
      angle = flightTangent(p);

      state.trail.push({ x: pos.x, y: pos.y, life: 1, hot: Math.random() > 0.55 });
      for (var i = state.trail.length - 1; i >= 0; i--) {
        state.trail[i].life -= dt * 1.35;
        if (state.trail[i].life <= 0) state.trail.splice(i, 1);
      }
      if (state.trail.length > 46) state.trail.splice(0, state.trail.length - 46);
      drawTrail();
      drawPlane(pos.x, pos.y, angle, false, time);
    } else {
      pos = flightPoint(0);
      angle = flightTangent(0);
      drawPlane(pos.x, pos.y, angle, true, time);
    }

    drawParticles(dt);

    // Keep a faint contrail during the result phase.
    if (state.phase === 'result' && state.trail.length) {
      for (var k = state.trail.length - 1; k >= 0; k--) {
        state.trail[k].life -= dt * 0.8;
        if (state.trail[k].life <= 0) state.trail.splice(k, 1);
      }
      drawTrail();
    }

    updateHud();
    requestAnimationFrame(drawFrame);
  }

  /* ---------------------------------------------------------------- round */

  function statusLabel(phase) {
    if (phase === 'flying') return 'In flight';
    if (phase === 'result') return 'Crashed';
    return 'Betting open';
  }

  function setRoundUI(round) {
    if (el.round) el.round.textContent = roundPeriod(round);
    if (el.statusText) el.statusText.textContent = statusLabel(state.phase);
    if (el.status) el.status.classList.toggle('closed', state.phase !== 'betting');
    if (el.stage) {
      el.stage.classList.toggle('is-flying', state.phase === 'flying');
      if (state.phase !== 'result') {
        el.stage.classList.remove('is-crashed');
      }
    }
  }

  function resetRound(round) {
    var wasBetting = state.roundId > 0 && state.phase === 'betting';
    state.roundId = round.id;
    state.phase = round.status === 'flying' ? 'flying' : (round.status === 'result' ? 'result' : 'betting');
    state.lastPhase = state.phase;
    state.endPollRoundId = 0;
    state.bettingEndsAt = round.betting_ends_at_iso ? new Date(round.betting_ends_at_iso).getTime() : Date.now();
    state.flightStart = round.flight_started_at_iso
      ? new Date(round.flight_started_at_iso).getTime()
      : state.bettingEndsAt;
    // Defensive: never let flightStart be 0 or in the future once flying.
    if (state.phase === 'flying' && (!state.flightStart || state.flightStart > Date.now() + state.serverOffset + 1000)) {
      state.flightStart = Date.now() + state.serverOffset;
    }
    state.endedAt = round.ended_at_iso ? new Date(round.ended_at_iso).getTime() : 0;
    state.growthRate = Number(round.growth_rate) || 0.09;
    state.resultPause = Number(round.result_pause) || 5;
    state.crashMultiplier = round.crash_multiplier ? Number(round.crash_multiplier) : null;
    state.crashedAnimated = state.phase === 'result';
    state.trail = [];
    state.particles = [];
    state.shockwaves = [];
    state.lastTickSecond = null;
    if (el.crashBadge) el.crashBadge.hidden = true;
    if (el.mult) el.mult.classList.remove('is-crashed');
    setRoundUI(round);
    if (wasBetting && state.phase === 'flying') {
      triggerTakeoff();
      state.trail = [];
    }
    updateBetUI();
  }

  function triggerTakeoff() {
    tone(330, 0.16, 'sawtooth', 0, 0.08);
    tone(494, 0.16, 'sawtooth', 0.12, 0.08);
    tone(659, 0.22, 'sawtooth', 0.24, 0.08);
  }

  function triggerCrash() {
    var crash = state.crashMultiplier || 1;
    var pos = flightPoint(crashProgress());

    state.crashedAnimated = true;
    spawnExplosion(pos.x, pos.y);
    if (el.flash) {
      el.flash.classList.remove('is-crash');
      void el.flash.offsetWidth;
      el.flash.classList.add('is-crash');
    }
    if (el.stage) {
      el.stage.classList.remove('is-crashed');
      void el.stage.offsetWidth;
      el.stage.classList.add('is-crashed');
    }
    if (el.crashBadge) {
      el.crashBadge.hidden = false;
      el.crashBadge.textContent = 'FLEW AWAY AT ' + fmtMult(crash);
    }
    if (el.mult) {
      el.mult.classList.remove('is-crashed');
      void el.mult.offsetWidth;
      el.mult.classList.add('is-crashed');
    }

    tone(220, 0.6, 'sawtooth', 0, 0.18);
    tone(130, 0.75, 'square', 0.08, 0.14);
    tone(80, 0.9, 'triangle', 0.16, 0.12);

    setTimeout(function () {
      if (el.flash) el.flash.classList.remove('is-crash');
      if (el.stage) el.stage.classList.remove('is-crashed');
    }, 720);
  }

  function fmtMult(value) {
    var n = Number(value) || 1;
    return n.toFixed(2) + '×';
  }

  function syncRound(round) {
    if (!round) return;
    if (state.roundId !== round.id) {
      resetRound(round);
      return;
    }

    var nextPhase = round.status === 'flying' ? 'flying' : (round.status === 'result' ? 'result' : 'betting');
    var previous = state.phase;

    state.round = round;
    state.phase = nextPhase;
    state.bettingEndsAt = round.betting_ends_at_iso ? new Date(round.betting_ends_at_iso).getTime() : state.bettingEndsAt;
    state.flightStart = round.flight_started_at_iso
      ? new Date(round.flight_started_at_iso).getTime()
      : state.flightStart;
    if (nextPhase === 'flying' && (!state.flightStart || state.flightStart > Date.now() + state.serverOffset + 1000)) {
      state.flightStart = Date.now() + state.serverOffset;
    }
    state.endedAt = round.ended_at_iso ? new Date(round.ended_at_iso).getTime() : state.endedAt;
    state.growthRate = Number(round.growth_rate) || state.growthRate;
    state.resultPause = Number(round.result_pause) || state.resultPause;

    if (nextPhase === 'result' && round.crash_multiplier) {
      state.crashMultiplier = Number(round.crash_multiplier);
    }

    if (previous === 'betting' && nextPhase === 'flying') {
      triggerTakeoff();
      state.trail = [];
    }
    if (previous !== 'result' && nextPhase === 'result' && !state.crashedAnimated) {
      triggerCrash();
      loadHistory();
      loadLiveBets();
    }
    if (nextPhase !== 'result' && el.crashBadge) {
      el.crashBadge.hidden = true;
    }

    state.lastPhase = nextPhase;
    setRoundUI(round);
  }

  function setTextCached(node, key, text) {
    if (!node || state[key] === text) return;
    state[key] = text;
    node.textContent = text;
  }

  function setTimerBar(fraction, isDanger) {
    if (!el.timerBar) return;
    var clamped = Math.min(1, Math.max(0, fraction));
    if (state.lastBarScale === null || Math.abs(clamped - state.lastBarScale) > 0.0008) {
      state.lastBarScale = clamped;
      el.timerBar.style.transform = 'scaleX(' + clamped.toFixed(4) + ')';
    }
    if (isDanger !== state.lastDanger) {
      state.lastDanger = isDanger;
      el.timerBar.classList.toggle('danger', isDanger);
    }
  }

  function setMultDisplay(numText, tone) {
    if (el.multNum && state.lastMultText !== numText) {
      state.lastMultText = numText;
      el.multNum.textContent = numText;
    }
    if (el.mult && state.lastMultTone !== tone) {
      state.lastMultTone = tone;
      el.mult.classList.toggle('is-hot', tone === 'hot');
      el.mult.classList.toggle('is-danger', tone === 'danger');
    }
  }

  function updateHud() {
    var now = nowServer();
    var remaining = Math.max(0, (state.bettingEndsAt - now) / 1000);

    if (state.phase === 'betting') {
      setTextCached(el.clock, 'lastClockText', formatClock(remaining));
      setTextCached(el.clockLabel, 'lastClockLabel', 'Betting closes in');
      var span = Math.max(1, (state.bettingEndsAt - (state.round && state.round.started_at_iso
        ? new Date(state.round.started_at_iso).getTime()
        : state.bettingEndsAt - 10000)) / 1000);
      setTimerBar(remaining / span, remaining <= 3);
      setMultDisplay('1.00', '');
      setTextCached(el.multLabel, 'lastMultLabel', 'Next flight in ' + Math.max(0, Math.ceil(remaining)) + 's');
      setTextCached(el.note, 'lastNoteText', state.myBet && state.myBet.status === 'pending'
        ? 'Bet locked in. Wait for takeoff — cash out anytime during the flight.'
        : 'Place your bet before takeoff. Cash out before the plane crashes.');
      var sec = Math.ceil(remaining);
      if (sec <= 5 && sec >= 0 && sec !== state.lastTickSecond) {
        state.lastTickSecond = sec;
        if (sec === 5 && state.sound && (!audioCtx || audioCtx.state !== 'running') && !state.audioHintShown) {
          state.audioHintShown = true;
          showToast('Tap anywhere once to enable countdown sound', 'info');
        }
        tone(sec === 0 ? 520 : 880, 0.1, 'square', 0, 0.07);
      }
      if (remaining <= 0 && state.roundId && state.endPollRoundId !== state.roundId && !state.polling) {
        state.endPollRoundId = state.roundId;
        schedulePoll(120);
      }
    } else if (state.phase === 'flying') {
      var elapsed = Math.max(0, (now - state.flightStart) / 1000);
      var mult = currentMultiplier();
      setTextCached(el.clock, 'lastClockText', formatClock(elapsed));
      setTextCached(el.clockLabel, 'lastClockLabel', 'Flight time');
      setTimerBar(flightProgress(elapsed), false);
      setMultDisplay(mult.toFixed(2), mult >= 10 ? 'danger' : (mult >= 2 ? 'hot' : ''));
      setTextCached(el.multLabel, 'lastMultLabel', 'Current multiplier');
      setTextCached(el.note, 'lastNoteText', state.myBet && state.myBet.status === 'pending'
        ? 'Cash out before the plane crashes!'
        : 'You are watching this flight. Join the next round.');
      if (state.myBet && state.myBet.status === 'pending') {
        setTextCached(el.cashMult, 'lastCashMult', fmtMult(mult));
        setTextCached(el.cashValue, 'lastCashValue', fmtInr(state.myBet.amount * mult));
      }
    } else {
      setTextCached(el.clock, 'lastClockText', '00:00');
      setTextCached(el.clockLabel, 'lastClockLabel', 'Flew away at');
      setTimerBar(1, true);
      setMultDisplay((Number(state.crashMultiplier) || 1).toFixed(2), 'danger');
      var nextIn = state.endedAt ? Math.max(0, Math.ceil((state.endedAt + state.resultPause * 1000 - now) / 1000)) : 0;
      setTextCached(el.multLabel, 'lastMultLabel', nextIn > 0 ? 'Next round in ' + nextIn + 's' : 'Next round starting…');
      setTextCached(el.note, 'lastNoteText', 'The plane has flown away. Get ready for the next round.');
      if (nextIn <= 0 && state.roundId && state.endPollRoundId !== -state.roundId && !state.polling) {
        state.endPollRoundId = -state.roundId;
        schedulePoll(150);
      }
    }
  }

  function updateBetUI() {
    var hasBet = !!(state.myBet && state.myBet.amount > 0);
    var pending = hasBet && state.myBet.status === 'pending';
    var won = hasBet && state.myBet.status === 'won';

    if (el.betForm) el.betForm.hidden = !(state.phase === 'betting' && !hasBet);
    if (el.wait) el.wait.hidden = !(state.phase === 'betting' && pending);
    if (el.cashWrap) el.cashWrap.hidden = !(state.phase === 'flying' && pending && state.canCashout);
    if (el.myBet) el.myBet.hidden = !(hasBet && state.phase !== 'betting');

    if (el.waitStake) el.waitStake.textContent = hasBet ? fmtInr(state.myBet.amount) : '₹0.00';
    if (el.myStake) el.myStake.textContent = hasBet ? fmtInr(state.myBet.amount) : '₹0.00';

    if (el.myState) {
      el.myState.className = 'avi-my-state';
      if (won) {
        el.myState.textContent = 'Cashed out at ' + fmtMult(state.myBet.cashout_multiplier) + ' · ' + fmtInr(state.myBet.payout);
        el.myState.classList.add('is-win');
      } else if (hasBet && state.myBet.status === 'lost') {
        el.myState.textContent = 'Lost ' + fmtInr(state.myBet.amount);
        el.myState.classList.add('is-loss');
      } else if (pending && state.phase === 'flying') {
        el.myState.textContent = 'In flight · cash out anytime';
      } else if (pending) {
        el.myState.textContent = 'Waiting for takeoff';
      } else {
        el.myState.textContent = '';
      }
    }

    if (el.cashBtn) {
      el.cashBtn.disabled = state.cashing || !state.canCashout;
    }
  }

  function renderLiveBets(bets) {
    if (!el.liveFeed) return;
    bets = bets || [];
    if (el.liveCount) el.liveCount.textContent = String(bets.length);
    if (!bets.length) {
      el.liveFeed.innerHTML = '<div class="empty-state" style="padding:20px 10px;">'
        + '<div class="empty-title">No bets yet this round</div>'
        + '<div class="empty-text">Be the first to board the flight.</div></div>';
      return;
    }
    el.liveFeed.innerHTML = bets.map(function (bet) {
      var tag = '';
      if (bet.status === 'won' && bet.cashout_multiplier) {
        tag = '<span class="avi-feed-mult">' + fmtMult(bet.cashout_multiplier) + '</span>';
      } else if (bet.status === 'lost') {
        tag = '<span class="avi-feed-lost">Lost</span>';
      } else {
        tag = '<span class="avi-feed-mult" style="background:rgba(251,146,60,.12);color:#fdba74;">In flight</span>';
      }
      return '<div class="feed-row">'
        + '<span class="avatar avatar-sm">' + esc(initials(bet.username)) + '</span>'
        + '<span class="feed-user">' + esc(bet.username) + '</span>'
        + '<span class="feed-sel">' + fmtInr(bet.amount) + '</span>'
        + tag
        + '</div>';
    }).join('');
  }

  function renderHistory(history) {
    if (!el.history) return;
    if (!history || !history.length) {
      el.history.innerHTML = '<div class="history-empty">No completed rounds yet.</div>';
      return;
    }
    el.history.innerHTML = history.slice(0, 12).map(function (row) {
      var crash = Number(row.crash_multiplier) || 1;
      var tone = crash < 1.5 ? 'low' : (crash < 3 ? 'mid' : 'high');
      return '<div class="avi-history-row">'
        + '<span class="period-cell">#' + String(row.round_no || row.id || 0).padStart(6, '0') + '</span>'
        + '<span class="avi-crash-chip ' + tone + '">' + fmtMult(crash) + '</span>'
        + '<span class="avi-history-time">' + esc(fmtTime(row.ended_at_iso)) + '</span>'
        + '</div>';
    }).join('');
  }

  async function loadLiveBets() {
    var roundId = state.roundId || (state.round ? state.round.id : 0);
    if (!roundId) return;
    var data = await request('/user/aviator?action=live-bets&roundId=' + encodeURIComponent(roundId));
    if (data && data.success) renderLiveBets(data.bets || []);
  }

  async function loadHistory() {
    var data = await request('/user/aviator?action=history');
    if (data && data.success) renderHistory(data.history || []);
  }

  function schedulePoll(delay) {
    clearTimeout(state.pollTimer);
    state.pollTimer = setTimeout(fetchRound, delay);
  }

  async function fetchRound() {
    if (state.polling) return;
    state.polling = true;
    try {
      var data = await request('/user/aviator?action=round');
      if (!data || !data.success) {
        schedulePoll(1800);
        return;
      }

      if (data.server_now) {
        var candidate = new Date(data.server_now).getTime() - Date.now();
        if (!state.synced) {
          state.serverOffset = candidate;
          state.synced = true;
        } else if (Math.abs(candidate - state.serverOffset) > 2500) {
          state.serverOffset = candidate;
        }
      }

      if (data.balance !== undefined) setBalance(data.balance);
      state.minBet = Number(data.min_bet || state.minBet || 10);
      state.maxBet = Number(data.max_bet || state.maxBet || 10000);
      if (el.amount) {
        el.amount.min = String(state.minBet);
        el.amount.max = String(state.maxBet);
      }

      var round = data.round;
      if (!round) {
        schedulePoll(1800);
        return;
      }

      state.round = round;
      syncRound(round);
      state.stats = data.stats || null;
      state.myBet = data.stats && data.stats.my_bet ? data.stats.my_bet : null;
      state.canCashout = !!data.can_cashout;

      if (el.players && data.stats) {
        el.players.textContent = (data.stats.players || 0) + ' players';
      }
      if (el.pot && data.stats) el.pot.textContent = fmtInr(data.stats.total_stake || 0);
      if (data.live_bets) renderLiveBets(data.live_bets);

      updateHud();
      updateBetUI();

      var delay = state.phase === 'betting' ? 900 : (state.phase === 'flying' ? 600 : 750);
      schedulePoll(delay);
    } finally {
      state.polling = false;
      if (state.refreshAgain) {
        state.refreshAgain = false;
        setTimeout(fetchRound, 120);
      }
    }
  }

  /* --------------------------------------------------------------- betting */

  function openBetForm() {
    if (state.phase !== 'betting') {
      showToast('Betting is closed for this round.', 'warning');
      return;
    }
    if (el.betForm) el.betForm.hidden = false;
  }

  async function placeBet() {
    if (state.placing) return;
    if (!state.round || state.phase !== 'betting') {
      showToast('Betting is closed — wait for the next round.', 'warning');
      return;
    }
    if (state.myBet) {
      showToast('You already have a bet in this round.', 'warning');
      return;
    }

    var amount = parseFloat(el.amount ? el.amount.value : 0) || 0;
    if (!amount || amount <= 0) {
      showToast('Enter a valid bet amount.', 'error');
      return;
    }
    if (amount < state.minBet || amount > state.maxBet) {
      showToast('Bet must be between ' + fmtInr(state.minBet) + ' and ' + fmtInr(state.maxBet) + '.', 'error');
      return;
    }
    if (amount > state.balance) {
      showToast('Insufficient balance. Add ' + fmtInr(amount - state.balance) + ' to place this bet.', 'error');
      return;
    }

    state.placing = true;
    setLoading(el.place, true);
    var data = await api('/user/aviator', {
      action: 'bet',
      amount: amount,
      roundId: state.round.id,
    });
    state.placing = false;
    setLoading(el.place, false);

    if (data && data.success) {
      showToast('Bet placed · ' + fmtInr(amount), 'success');
      tone(660, 0.12, 'triangle');
      state.myBet = {
        amount: amount,
        payout: 0,
        status: 'pending',
        cashout_multiplier: null,
      };
      if (data.balance !== undefined) setBalance(data.balance);
      updateBetUI();
      if (state.polling) state.refreshAgain = true;
      else setTimeout(fetchRound, 100);
      loadLiveBets();
    } else {
      var message = (data && data.message) || 'Bet could not be placed.';
      showToast(message, 'error');
      if (/closed|ended|already|flying/i.test(message)) {
        if (state.polling) state.refreshAgain = true;
        else setTimeout(fetchRound, 150);
      }
    }
  }

  async function cashOut() {
    if (state.cashing || !state.round) return;
    if (state.phase !== 'flying') {
      showToast('Cash out is only available while the plane is flying.', 'warning');
      return;
    }
    if (!state.myBet || state.myBet.status !== 'pending') {
      showToast('You have no active bet in this round.', 'warning');
      return;
    }

    state.cashing = true;
    if (el.cashBtn) el.cashBtn.disabled = true;
    var data = await api('/user/aviator', {
      action: 'cashout',
      roundId: state.round.id,
    });
    state.cashing = false;

    if (data && data.success) {
      var pos = flightPoint(flightProgress(Math.max(0, (nowServer() - state.flightStart) / 1000)));
      spawnCashoutBurst(pos.x, pos.y);
      showToast('Cashed out at ' + fmtMult(data.multiplier) + ' · ' + fmtInr(data.payout), 'success');
      tone(523, 0.16, 'sine');
      tone(659, 0.16, 'sine', 0.1);
      tone(784, 0.28, 'sine', 0.2);
      state.myBet = {
        amount: state.myBet.amount,
        payout: Number(data.payout) || 0,
        status: 'won',
        cashout_multiplier: Number(data.multiplier) || 1,
      };
      state.canCashout = false;
      if (data.balance !== undefined) setBalance(data.balance);
      updateBetUI();
      loadLiveBets();
      if (state.polling) state.refreshAgain = true;
      else setTimeout(fetchRound, 200);
    } else {
      showToast((data && data.message) || 'Cash out failed.', 'error');
      if (el.cashBtn) el.cashBtn.disabled = false;
      if (state.polling) state.refreshAgain = true;
      else setTimeout(fetchRound, 150);
    }
  }

  /* ---------------------------------------------------------------- events */

  function bindEvents() {
    document.querySelectorAll('[data-avi-amount]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        if (el.amount) el.amount.value = chip.getAttribute('data-avi-amount');
        document.querySelectorAll('[data-avi-amount]').forEach(function (c) {
          c.classList.remove('active');
        });
        chip.classList.add('active');
      });
    });

    if (el.amount) {
      el.amount.addEventListener('input', function () {
        document.querySelectorAll('[data-avi-amount]').forEach(function (c) {
          c.classList.remove('active');
        });
      });
      el.amount.addEventListener('focus', function () {
        try { this.select(); } catch (e) {}
      });
    }

    if (el.max) {
      el.max.addEventListener('click', async function () {
        var balance = await refreshBalance();
        if (balance === null) {
          showToast('Could not refresh wallet balance. Please try again.', 'error');
          return;
        }
        if (el.amount) el.amount.value = balance > 0 ? String(Math.min(balance, state.maxBet)) : '';
        document.querySelectorAll('[data-avi-amount]').forEach(function (c) {
          c.classList.remove('active');
        });
      });
    }

    if (el.place) el.place.addEventListener('click', placeBet);
    if (el.cashBtn) el.cashBtn.addEventListener('click', cashOut);

    if (el.soundToggle) {
      el.soundToggle.addEventListener('click', function () {
        state.sound = !state.sound;
        localStorage.setItem('wx_sound', state.sound ? 'on' : 'off');
        updateSoundButton();
        if (state.sound) tone(660, 0.1, 'triangle');
      });
    }

    ['pointerdown', 'touchstart', 'touchend', 'mousedown', 'click', 'keydown'].forEach(function (evt) {
      document.addEventListener(evt, unlockAudio, { passive: true });
    });

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) {
        ensureAudio();
        fetchRound();
        loadLiveBets();
        loadHistory();
      }
    });

    var onResize = function () { resizeCanvas(); };
    window.addEventListener('resize', onResize);
    window.addEventListener('orientationchange', function () { setTimeout(onResize, 250); });
  }

  async function init() {
    cache();
    updateSoundButton();
    bindEvents();
    resizeCanvas();
    setBalance(0);
    updateHud();
    updateBetUI();

    await fetchRound();
    requestAnimationFrame(drawFrame);
    await Promise.all([loadLiveBets(), loadHistory()]);

    setInterval(function () {
      if (state.phase === 'betting') loadLiveBets();
    }, 5000);

    setInterval(loadHistory, 20000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
