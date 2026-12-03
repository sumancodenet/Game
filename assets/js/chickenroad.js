/* ==========================================================================
   LuckyX chickenroad.js — solo Chicken Road game client
   ========================================================================== */
(function () {
  'use strict';

  var FALLBACK_LANE = 64;
  var FALLBACK_FOCUS = 24;

  var CAR_COLORS = [
    ['#ff9a6b', '#d9532b'],
    ['#6bc9ff', '#1f7fbf'],
    ['#ffd166', '#d99b1c'],
    ['#b98cff', '#7a4fd0'],
    ['#7ef0b6', '#2fae7c'],
    ['#eef2f8', '#aab3c4'],
    ['#ff7b93', '#c92f4d']
  ];

  var state = {
    configs: [],
    selected: 'hard',
    game: null,
    minBet: 10,
    maxBet: 10000,
    balance: 0,
    busy: false,
    stepping: false,
    outcome: null,
    final: false,
    resetTimer: null,
  };

  var el = {};
  var view = {
    sig: '',
    stage: null,
    track: null,
    sprite: null,
    badge: null,
    flash: null,
    lanes: {},
  };

  function $(id) { return document.getElementById(id); }

  function rnd(min, max) { return min + Math.random() * (max - min); }

  function cfgFor(key) {
    for (var i = 0; i < state.configs.length; i++) {
      if (state.configs[i].key === key) return state.configs[i];
    }
    return state.configs[0] || { key: 'medium', label: 'Medium', lanes: 12, multipliers: [1] };
  }

  function currentGame() {
    return (state.game && (state.game.status === 'active' || state.final)) ? state.game : null;
  }

  function activeCfg() {
    var game = currentGame();
    return cfgFor(game ? game.difficulty : state.selected);
  }

  function multiplierAt(cfg, lane) {
    var table = cfg.multipliers || [1];
    return Number(table[lane] || table[table.length - 1] || 1);
  }

  function money(value) {
    return WX.fmtInr(value);
  }

  function setBalance(value) {
    state.balance = Math.max(0, Number(value || 0));
    var formatted = money(state.balance);
    if (el.balance) el.balance.textContent = formatted;
    document.querySelectorAll('.balance-val').forEach(function (item) {
      item.textContent = formatted.replace('₹', '');
    });
    document.querySelectorAll('.balance-val-full').forEach(function (item) {
      item.textContent = formatted;
    });
  }

  /* ---------------------------------------------------------------- stage */

  function readLaneH() {
    if (!view.stage) return FALLBACK_LANE;
    var value = parseFloat(getComputedStyle(view.stage).getPropertyValue('--lane-h'));
    return value > 0 ? value : FALLBACK_LANE;
  }

  function readFocus() {
    if (!view.stage) return FALLBACK_FOCUS;
    var value = parseFloat(getComputedStyle(view.stage).getPropertyValue('--cr-focus'));
    return value >= 0 ? value : FALLBACK_FOCUS;
  }

  function carHtml(opts) {
    opts = opts || {};
    var color = CAR_COLORS[Math.floor(Math.random() * CAR_COLORS.length)];
    var dir = typeof opts.dir === 'number' ? opts.dir : (Math.random() < 0.5 ? 1 : -1);
    var dur = typeof opts.dur === 'number' ? opts.dur : rnd(1.6, 3.0);
    var delay = typeof opts.delay === 'number' ? opts.delay : -rnd(0, dur * 1.8);
    var type = opts.type || (Math.random() < 0.15 ? 'truck' : (Math.random() < 0.3 ? 'wide' : 'sedan'));
    var top = typeof opts.top === 'number' ? opts.top : rnd(28, 50);
    var wideCls = type === 'wide' ? ' cr-car-wide' : (type === 'truck' ? ' cr-car-truck' : '');

    return '<span class="cr-car' + wideCls + '" data-dir="' + dir + '" style="'
      + '--dur:' + dur.toFixed(2) + 's;'
      + '--delay:' + delay.toFixed(2) + 's;'
      + '--car-a:' + color[0] + ';'
      + '--car-b:' + color[1] + ';'
      + '--car-top:' + top.toFixed(1) + '%;'
      + '">'
      + '<span class="cr-car-shadow"></span>'
      + '<span class="cr-car-body"></span>'
      + '<span class="cr-car-cabin"></span>'
      + '<span class="cr-car-window cr-car-window-front"></span>'
      + '<span class="cr-car-window cr-car-window-rear"></span>'
      + '<span class="cr-car-light-front"></span>'
      + '<span class="cr-car-light-rear"></span>'
      + '<span class="cr-car-beam"></span>'
      + '<span class="cr-car-wheel cr-car-wheel-a"></span>'
      + '<span class="cr-car-wheel cr-car-wheel-b"></span>'
      + '<span class="cr-car-exhaust"></span>'
      + '</span>';
  }

  function startLaneHtml() {
    return '<div class="cr-lane cr-lane-start" data-lane="0">'
      + '<span class="cr-lane-tag">🏁 Start</span>'
      + '<span class="cr-lane-mult">1.00x</span>'
      + '</div>';
  }

  function roadLaneHtml(lane, maxLane, cfg) {
    var finish = lane === maxLane;
    var laneDir = Math.random() < 0.5 ? 1 : -1;
    var cars = '';
    if (!finish) {
      var count = Math.random() < 0.45 ? 1 : 2;
      var baseDur = rnd(2.2, 3.6);
      for (var c = 0; c < count; c++) {
        cars += carHtml({
          dir: laneDir,
          dur: baseDur,
          delay: -(rnd(0, baseDur) + c * (baseDur * 0.5)),
          top: rnd(26, 52),
        });
      }
    }
    return '<div class="cr-lane cr-lane-road' + (finish ? ' cr-lane-finish' : '') + '" data-lane="' + lane + '" data-dir="' + laneDir + '">'
      + '<span class="cr-lane-mult">' + multiplierAt(cfg, lane).toFixed(2) + 'x</span>'
      + (finish ? '<span class="cr-lane-tag">Finish</span>' : '')
      + cars
      + '</div>';
  }

  function fillerLaneHtml() {
    return '<div class="cr-lane cr-lane-road cr-lane-filler">'
      + carHtml({ dur: rnd(4.2, 6.8), delay: -rnd(0, 6), top: rnd(30, 50) })
      + '</div>';
  }

  function buildStage(cfg, maxLane) {
    if (!view.stage) return;
    var sig = cfg.key + ':' + maxLane;
    if (view.sig === sig) return;
    view.sig = sig;

    var stageH = view.stage.clientHeight || 340;
    var laneH = readLaneH();
    var focus = readFocus();
    var topCount = Math.min(3, Math.ceil((stageH - focus) / laneH) + 1);
    var bottomCount = 0;

    var html = '';
    for (var t = 0; t < topCount; t++) html += fillerLaneHtml();
    for (var i = maxLane; i >= 1; i--) html += roadLaneHtml(i, maxLane, cfg);
    html += startLaneHtml();
    for (var b = 0; b < bottomCount; b++) html += fillerLaneHtml();

    view.track.innerHTML = html;
    view.lanes = {};
    Array.prototype.forEach.call(view.track.querySelectorAll('[data-lane]'), function (node) {
      view.lanes[node.getAttribute('data-lane')] = node;
    });
    view.stage.style.setProperty('--cr-lane-w', String(view.stage.clientWidth || 360));
  }

  function scrollToLane(lane, animate) {
    var node = view.lanes[lane];
    if (!node) return;
    var focus = readFocus();
    var ty = (view.stage.clientHeight || 340) - focus - (node.offsetTop + node.offsetHeight / 2);
    view.track.style.transition = animate ? 'transform 0.48s cubic-bezier(0.22, 0.61, 0.36, 1)' : 'none';
    view.track.style.transform = 'translate3d(0,' + Math.round(ty) + 'px,0)';
  }

  function clearCrashCars() {
    if (!view.track) return;
    Array.prototype.forEach.call(view.track.querySelectorAll('.cr-car-hit'), function (node) {
      node.remove();
    });
  }

  function applyCrashCar(lane) {
    var node = view.lanes[lane];
    if (!node || node.querySelector('.cr-car-hit')) return;
    var car = document.createElement('span');
    car.className = 'cr-car cr-car-hit';
    car.style.setProperty('--car-a', '#ff6b6b');
    car.style.setProperty('--car-b', '#a82020');
    car.innerHTML = '<span class="cr-car-body"><span class="cr-car-glass"></span><span class="cr-car-light"></span></span>'
      + '<span class="cr-car-wheel cr-car-wheel-a"></span>'
      + '<span class="cr-car-wheel cr-car-wheel-b"></span>';
    node.appendChild(car);
  }

  function updateBadge(game, lane) {
    if (!view.badge) return;
    var text = 'Ready';
    var tone = '';
    if (game) {
      if (game.status === 'lost') {
        text = 'Crash!';
        tone = 'is-bad';
      } else if (game.status === 'won') {
        text = 'Cashed out';
        tone = 'is-good';
      } else if (lane <= 0) {
        text = 'Go!';
        tone = 'is-go';
      } else {
        text = 'Lane ' + lane + ' · ' + Number(game.multiplier).toFixed(2) + 'x';
        tone = 'is-good';
      }
    }
    view.badge.textContent = text;
    view.badge.className = 'cr-stage-badge' + (tone ? ' ' + tone : '');
  }

  function renderStage(animate) {
    if (!view.stage) return;
    var cfg = activeCfg();
    var game = currentGame();
    var maxLane = game ? game.max_lane : cfg.lanes;

    buildStage(cfg, maxLane);

    var lane = game ? Number(game.lane) : 0;
    var lost = !!(game && game.status === 'lost');
    var won = !!(game && game.status === 'won');
    var hit = lost ? Number(game.hit_lane || 0) : 0;

    Object.keys(view.lanes).forEach(function (key) {
      var node = view.lanes[key];
      var i = Number(key);
      node.classList.remove('is-done', 'is-current', 'is-next', 'is-crash', 'is-win');
      if (!game) return;
      if (lost) {
        if (i > 0 && i < hit) node.classList.add('is-done');
        else if (i === hit) node.classList.add('is-crash');
        return;
      }
      if (i > 0 && i < lane) node.classList.add('is-done');
      if (i === lane) node.classList.add(won ? 'is-win' : 'is-current');
      if (!won && i === lane + 1) node.classList.add('is-next');
    });

    // Barricades on the side the car came from (only on safely crossed lanes);
    // remove cars from those lanes so they stay clear.
    Object.keys(view.lanes).forEach(function (key) {
      var node = view.lanes[key];
      var existing = node.querySelector('.cr-barricade');
      if (node.classList.contains('is-done') || node.classList.contains('is-current')) {
        if (!existing) {
          var dir = Number(node.getAttribute('data-dir') || 1);
          var b = document.createElement('span');
          b.className = 'cr-barricade ' + (dir === 1 ? 'is-left' : 'is-right');
          node.appendChild(b);
        }
        // Remove cars from barricaded (done) lanes and the current lane.
        if (node.classList.contains('is-done') || node.classList.contains('is-current')) {
          Array.prototype.forEach.call(node.querySelectorAll('.cr-car'), function (car) { car.remove(); });
        }
      } else if (existing) {
        existing.remove();
      }
    });

    scrollToLane(lost ? hit : lane, animate);
    if (lost) applyCrashCar(hit);
    updateBadge(game, lane);
  }

  function dustBurst() {
    if (!view.stage) return;
    for (var i = 0; i < 6; i++) {
      var d = document.createElement('span');
      d.className = 'cr-dust';
      d.style.bottom = 'calc(var(--cr-focus) - 18px)';
      d.style.left = '50%';
      view.stage.appendChild(d);
      (function (node, dx, dy) {
        var anim = node.animate([
          { transform: 'translate(-50%, 0) scale(0.4)', opacity: 0.7 },
          { transform: 'translate(calc(-50% + ' + dx + 'px), ' + dy + 'px) scale(1.2)', opacity: 0.4, offset: 0.5 },
          { transform: 'translate(calc(-50% + ' + (dx * 1.4) + 'px), ' + (dy + 10) + 'px) scale(0.6)', opacity: 0 }
        ], { duration: 520, easing: 'cubic-bezier(0.2, 0.7, 0.4, 1)' });
        anim.onfinish = function () { node.remove(); };
      })(d, rnd(-26, 26), rnd(-18, -6));
    }
  }

  function floatMultiplier(value) {
    if (!view.stage || !view.sprite) return;
    var popup = document.createElement('span');
    popup.className = 'cr-float-mult';
    popup.textContent = Number(value).toFixed(2) + 'x';
    popup.style.bottom = '40px';
    popup.style.left = '50%';
    view.stage.appendChild(popup);
    var anim = popup.animate([
      { transform: 'translate(-50%, 0) scale(0.6)', opacity: 0 },
      { transform: 'translate(-50%, -20px) scale(1.15)', opacity: 1, offset: 0.3 },
      { transform: 'translate(-50%, -60px) scale(1)', opacity: 0 }
    ], { duration: 900, easing: 'cubic-bezier(0.2, 0.7, 0.3, 1)' });
    anim.onfinish = function () { popup.remove(); };
  }

  function hopChicken() {
    if (!view.sprite || !view.sprite.animate) return;
    view.sprite.classList.add('is-walking');
    dustBurst();
    view.sprite.animate([
      { transform: 'translateY(0) scale(1, 1)' },
      { transform: 'translateY(-48px) scale(0.92, 1.12)', offset: 0.4 },
      { transform: 'translateY(-6px) scale(1.08, 0.92)', offset: 0.78 },
      { transform: 'translateY(0) scale(1, 1)' }
    ], { duration: 480, easing: 'cubic-bezier(0.34, 1.35, 0.64, 1)' }).onfinish = function () {
      view.sprite.classList.remove('is-walking');
    };
  }

  function crashEffect() {
    if (!view.stage) return;
    view.stage.classList.add('is-shake');
    if (view.flash) view.flash.classList.add('is-crash');

    // Skid mark on the crash lane.
    var node = view.lanes && view.lanes[crashLaneNumber()];
    if (node && !node.querySelector('.cr-skid')) {
      var skid = document.createElement('span');
      skid.className = 'cr-skid';
      node.appendChild(skid);
    }

    // Explosion burst.
    for (var i = 0; i < 14; i++) {
      var e = document.createElement('span');
      e.className = 'cr-explode';
      e.style.left = '50%';
      e.style.top = '50%';
      view.stage.appendChild(e);
      (function (node, ang, dist) {
        var rad = (ang * Math.PI) / 180;
        var dx = Math.cos(rad) * dist;
        var dy = Math.sin(rad) * dist;
        var anim = node.animate([
          { transform: 'translate(-50%, -50%) scale(0.3)', opacity: 1 },
          { transform: 'translate(calc(-50% + ' + dx + 'px), calc(-50% + ' + dy + 'px)) scale(1)', opacity: 0.9, offset: 0.4 },
          { transform: 'translate(calc(-50% + ' + (dx * 1.3) + 'px), calc(-50% + ' + (dy * 1.3 + 20) + 'px)) scale(0.4)', opacity: 0 }
        ], { duration: 700, easing: 'cubic-bezier(0.2, 0.7, 0.3, 1)' });
        anim.onfinish = function () { node.remove(); };
      })(e, i * 25.7, rnd(30, 70));
    }

    if (view.sprite && view.sprite.animate) {
      view.sprite.animate([
        { transform: 'translateY(0) rotate(0deg) scale(1)' },
        { transform: 'translateY(-16px) rotate(-20deg) scale(1.12)', offset: 0.22 },
        { transform: 'translateY(8px) rotate(16deg) scale(0.9)', offset: 0.55 },
        { transform: 'translateY(0) rotate(0deg) scale(1)' }
      ], { duration: 640, easing: 'ease-out' });
    }
    setTimeout(function () {
      view.stage.classList.remove('is-shake');
      if (view.flash) view.flash.classList.remove('is-crash');
    }, 680);
  }

  function crashLaneNumber() {
    var g = currentGame();
    return g && g.status === 'lost' ? Number(g.hit_lane) : 0;
  }

  function coinBurst() {
    if (!view.stage) return;
    for (var i = 0; i < 9; i++) {
      var coin = document.createElement('span');
      coin.className = 'cr-coin';
      coin.textContent = '🪙';
      coin.style.bottom = 'var(--cr-focus)';
      view.stage.appendChild(coin);

      (function (node, dx, dy, dur) {
        var anim = node.animate([
          { transform: 'translate(-50%, 0) scale(0.4)', opacity: 0 },
          { transform: 'translate(calc(-50% + ' + dx + 'px), ' + dy + 'px) scale(1)', opacity: 1, offset: 0.35 },
          { transform: 'translate(calc(-50% + ' + (dx * 1.25) + 'px), ' + (dy + 46) + 'px) scale(0.7)', opacity: 0 }
        ], { duration: dur, easing: 'cubic-bezier(0.2, 0.7, 0.4, 1)' });
        anim.onfinish = function () { node.remove(); };
      })(coin, rnd(-96, 96), rnd(-120, -54), 820 + Math.random() * 320);
    }
  }

  function winEffect() {
    if (view.flash) view.flash.classList.add('is-win');
    coinBurst();
    setTimeout(function () {
      if (view.flash) view.flash.classList.remove('is-win');
    }, 760);
  }

  /* -------------------------------------------------------------- content */

  function renderDifficulty() {
    if (el.difficulty) el.difficulty.style.display = 'none';
    var wrap = el.difficulty && el.difficulty.parentElement;
    if (wrap) {
      var field = wrap.closest ? wrap.closest('.field') : null;
      if (field) field.style.display = 'none';
    }
  }

  function renderResult() {
    if (!el.result) return;
    if (!state.outcome) {
      el.result.hidden = true;
      el.result.className = 'cr-result';
      el.result.innerHTML = '';
      return;
    }
    var win = state.outcome.type === 'win';
    el.result.hidden = false;
    el.result.className = 'cr-result ' + (win ? 'win' : 'lose');
    el.result.innerHTML = '<strong>' + WX.esc(state.outcome.title) + '</strong>'
      + '<span>' + WX.esc(state.outcome.text) + '</span>';
  }

  function renderCaption() {
    if (!el.caption) return;
    var game = currentGame();
    if (!game) {
      el.caption.textContent = 'Pick a stake to start.';
      return;
    }
    if (game.status === 'lost') {
      el.caption.textContent = 'A car was waiting on lane ' + game.hit_lane + '. You lost ' + money(game.stake) + '.';
      return;
    }
    if (game.status === 'won') {
      el.caption.textContent = 'You cashed out at ' + Number(game.multiplier).toFixed(2) + 'x and won ' + money(game.payout) + '.';
      return;
    }
    if (game.lane <= 0) {
      el.caption.textContent = 'Chicken is at the start line. Cross to win your first multiplier.';
    } else {
      el.caption.textContent = 'Safe on lane ' + game.lane + '/' + game.max_lane
        + ' · cash out ' + money(game.cashout_value)
        + ' or cross for ' + Number(game.next_multiplier).toFixed(2) + 'x.';
    }
  }

  function render(animate) {
    var game = currentGame();
    var playing = !!(game && game.status === 'active');
    var cfg = activeCfg();

    if (el.mult) el.mult.textContent = (game ? Number(game.multiplier) : 1).toFixed(2) + 'x';
    if (el.lane) el.lane.textContent = (game ? game.lane : 0) + ' / ' + (game ? game.max_lane : cfg.lanes);

    renderStage(!!animate);
    renderCaption();
    renderResult();

    if (el.setup) el.setup.hidden = playing;
    if (el.controls) el.controls.hidden = !playing;

    if (el.cashout) {
      el.cashout.disabled = !playing || game.lane <= 0 || state.busy;
      el.cashout.textContent = playing && game.lane > 0
        ? 'Cash out ' + money(game.cashout_value)
        : 'Cash out';
    }
    if (el.cross) {
      el.cross.disabled = !playing || state.busy || (game && game.lane >= game.max_lane);
      el.cross.textContent = playing
        ? 'Cross · ' + Number(game.next_multiplier).toFixed(2) + 'x'
        : 'Cross';
    }
    if (el.start) el.start.disabled = state.busy;
  }

  function updatePreview() {
    var cfg = cfgFor(state.selected);
    var amount = parseFloat(el.amount && el.amount.value) || 0;
    var first = multiplierAt(cfg, 1);
    if (el.firstPay) el.firstPay.textContent = money(amount * first);
  }

  function setBusy(value) {
    state.busy = !!value;
    render(false);
  }

  /* ---------------------------------------------------------------- loads */

  async function loadConfig() {
    var data = await WX.request('/user/chickenroad?action=config');
    if (!data || !data.success) {
      WX.showToast((data && data.message) || 'Could not load Chicken Road', 'error');
      return;
    }
    state.configs = data.difficulties || [];
    state.minBet = Number(data.min_bet || 10);
    state.maxBet = Number(data.max_bet || 10000);
    if (el.amount) {
      el.amount.min = String(state.minBet);
      el.amount.max = String(state.maxBet);
    }
    renderDifficulty();
    updatePreview();
    render(false);
  }

  async function loadState() {
    var data = await WX.request('/user/chickenroad?action=state');
    if (!data || !data.success) return;
    state.game = data.game || null;
    state.final = false;
    setBalance(data.balance);
    if (data.difficulties && !state.configs.length) {
      state.configs = data.difficulties;
      renderDifficulty();
    }
    if (state.game) {
      state.selected = state.game.difficulty;
      renderDifficulty();
      if (state.game.status === 'lost') {
        state.final = true;
        state.outcome = {
          type: 'lose',
          title: 'Crashed on lane ' + state.game.hit_lane,
          text: 'You lost ' + money(state.game.stake) + '.',
        };
      } else if (state.game.status === 'won') {
        state.final = true;
        state.outcome = {
          type: 'win',
          title: 'You won ' + money(state.game.payout),
          text: 'Cashed out at ' + Number(state.game.multiplier).toFixed(2) + 'x.',
        };
      }
    }
    render(false);
  }

  async function loadHistory() {
    var data = await WX.request('/user/chickenroad?action=history');
    if (!data || !data.success || !el.history) return;
    var rows = data.history || [];
    if (!rows.length) {
      el.history.innerHTML = '<div class="history-empty">No games yet. Your results will appear here.</div>';
      return;
    }
    el.history.innerHTML = rows.map(function (row) {
      var won = row.status === 'won';
      var title = won ? 'Won ' + money(row.payout) : 'Lost ' + money(row.stake);
      var detail = won
        ? 'Lane ' + row.lane + '/' + row.max_lane + ' · ' + Number(row.multiplier).toFixed(2) + 'x'
        : 'Hit on lane ' + (row.hit_lane || '-') + ' of ' + row.max_lane;
      return '<div class="cr-history-row">'
        + '<span class="cr-history-detail">' + WX.esc(detail) + '</span>'
        + '<span class="cr-history-amount ' + (won ? 'won' : 'lost') + '">' + WX.esc(title) + '</span>'
        + '</div>';
    }).join('');
  }

  /* --------------------------------------------------------------- action */

  async function startGame() {
    if (state.busy || state.stepping) return;
    state.stepping = true;
    if (el.start) el.start.disabled = true;
    var amount = parseFloat(el.amount && el.amount.value) || 0;
    if (amount <= 0) {
      state.stepping = false;
      if (el.start) el.start.disabled = false;
      WX.showToast('Enter a valid stake amount', 'error');
      return;
    }
    if (amount < state.minBet || amount > state.maxBet) {
      state.stepping = false;
      if (el.start) el.start.disabled = false;
      WX.showToast('Stake must be between ' + money(state.minBet) + ' and ' + money(state.maxBet), 'error');
      return;
    }

    clearTimeout(state.resetTimer);
    state.resetTimer = null;
    setBusy(true);
    state.outcome = null;
    state.final = false;
    var data = await WX.api('/user/chickenroad', {
      action: 'start',
      amount: amount,
      difficulty: state.selected,
    });
    state.busy = false;
    state.stepping = false;
    if (el.start) { el.start.disabled = false; el.start.style.pointerEvents = ''; }
    if (!data || !data.success) {
      render(false);
      WX.showToast((data && data.message) || 'Could not start the game', 'error');
      return;
    }
    state.selected = data.game.difficulty;
    state.game = data.game;
    setBalance(data.balance);
    clearCrashCars();
    view.sig = '';
    renderDifficulty();
    render(false);
    hopChicken();
    WX.showToast(data.message || 'Game started', 'success');
  }

  async function cross() {
    if (state.stepping || state.busy || !state.game || state.game.status !== 'active') return;
    state.stepping = true;
    if (el.cross) { el.cross.disabled = true; el.cross.style.pointerEvents = 'none'; }
    setBusy(true);
    var data = await WX.api('/user/chickenroad', { action: 'step', gameId: state.game.id });
    state.busy = false;

    if (!data || !data.success) {
      state.stepping = false;
      if (el.cross) { el.cross.disabled = false; el.cross.style.pointerEvents = ''; }
      render(false);
      WX.showToast((data && data.message) || 'Could not cross', 'error');
      return;
    }

    var lost = data.game.status === 'lost';
    var won = data.game.status === 'won';

    state.game = data.game;
    if (typeof data.balance !== 'undefined') setBalance(data.balance);

    if (lost) {
      state.final = true;
      state.outcome = {
        type: 'lose',
        title: 'Crashed on lane ' + data.game.hit_lane,
        text: 'You lost ' + money(data.game.stake) + '. Try again!',
      };
    } else if (won) {
      state.final = true;
      state.outcome = {
        type: 'win',
        title: 'Finish line! You won ' + money(data.game.payout),
        text: 'Reached the end at ' + Number(data.game.multiplier).toFixed(2) + 'x.',
      };
    }

    render(true);
    hopChicken();
    floatMultiplier(data.game.multiplier);

    if (lost) {
      setTimeout(crashEffect, 380);
      WX.showToast('A car got you!', 'error');
      loadHistory();
      setTimeout(function () {
        state.stepping = false;
        if (el.cross) { el.cross.disabled = false; el.cross.style.pointerEvents = ''; }
      }, 680);
      clearTimeout(state.resetTimer);
      state.resetTimer = setTimeout(function () {
        if (state.game && state.game.id === data.game.id && state.game.status !== 'active') {
          clearCrashCars();
          if (view.track) {
            Array.prototype.forEach.call(view.track.querySelectorAll('.cr-skid, .cr-explode, .cr-dust, .cr-float-mult'), function (n) { n.remove(); });
            Array.prototype.forEach.call(view.track.querySelectorAll('.cr-barricade'), function (n) { n.remove(); });
          }
          state.game = null;
          state.final = false;
          render(false);
        }
      }, 10000);
    } else if (won) {
      setTimeout(winEffect, 320);
      WX.showToast('You reached the finish line!', 'success');
      loadHistory();
      setTimeout(function () {
        state.stepping = false;
        if (el.cross) { el.cross.disabled = false; el.cross.style.pointerEvents = ''; }
      }, 500);
      clearTimeout(state.resetTimer);
      state.resetTimer = setTimeout(function () {
        if (state.game && state.game.id === data.game.id && state.game.status !== 'active') {
          state.game = null;
          state.final = false;
          render(false);
        }
      }, 1600);
    } else {
      // Active: keep stepping locked until the step animation completes.
      setTimeout(function () {
        state.stepping = false;
        if (el.cross) { el.cross.disabled = false; el.cross.style.pointerEvents = ''; }
        render(false);
      }, 520);
    }
  }

  async function cashout() {
    if (state.stepping || state.busy || !state.game || state.game.status !== 'active') return;
    state.stepping = true;
    if (el.cashout) { el.cashout.disabled = true; el.cashout.style.pointerEvents = 'none'; }
    setBusy(true);
    var data = await WX.api('/user/chickenroad', { action: 'cashout', gameId: state.game.id });
    state.busy = false;

    if (!data || !data.success) {
      state.stepping = false;
      if (el.cashout) { el.cashout.disabled = false; el.cashout.style.pointerEvents = ''; }
      render(false);
      WX.showToast((data && data.message) || 'Could not cash out', 'error');
      return;
    }

    state.game = data.game;
    if (typeof data.balance !== 'undefined') setBalance(data.balance);
    state.final = true;
    state.outcome = {
      type: 'win',
      title: 'You won ' + money(data.game.payout),
      text: 'Cashed out at ' + Number(data.game.multiplier).toFixed(2) + 'x.',
    };
    render(true);
    setTimeout(winEffect, 260);
    WX.showToast('Cashed out ' + money(data.game.payout), 'success');
    loadHistory();
    setTimeout(function () {
      state.stepping = false;
      if (el.cashout) { el.cashout.disabled = false; el.cashout.style.pointerEvents = ''; }
    }, 450);
    clearTimeout(state.resetTimer);
    state.resetTimer = setTimeout(function () {
      if (state.game && state.game.id === data.game.id && state.game.status !== 'active') {
        state.game = null;
        state.final = false;
        render(false);
      }
    }, 1600);
  }

  /* ----------------------------------------------------------------- bind */

  function bind() {
    el = {
      stage: $('cr-stage'),
      track: $('cr-track'),
      caption: $('cr-caption'),
      mult: $('cr-mult'),
      lane: $('cr-lane'),
      balance: $('cr-balance'),
      result: $('cr-result'),
      setup: $('cr-setup'),
      controls: $('cr-controls'),
      amount: $('cr-amount'),
      max: $('cr-max'),
      difficulty: $('cr-difficulty'),
      firstPay: $('cr-first-pay'),
      start: $('cr-start'),
      cross: $('cr-cross'),
      cashout: $('cr-cashout'),
      history: $('cr-history'),
    };

    view.stage = el.stage;
    view.track = el.track;
    view.sprite = $('cr-chicken-sprite');
    view.badge = $('cr-stage-badge');
    view.flash = $('cr-flash');

    if (el.amount) {
      el.amount.addEventListener('input', updatePreview);
    }
    if (el.max) {
      el.max.addEventListener('click', function () {
        if (el.amount) {
          el.amount.value = String(Math.floor(state.balance * 100) / 100 || state.minBet);
          updatePreview();
        }
      });
    }
    Array.prototype.forEach.call(document.querySelectorAll('[data-cr-amount]'), function (btn) {
      btn.addEventListener('click', function () {
        var value = btn.getAttribute('data-cr-amount');
        if (el.amount) el.amount.value = value;
        Array.prototype.forEach.call(document.querySelectorAll('[data-cr-amount]'), function (other) {
          other.classList.toggle('active', other === btn);
        });
        updatePreview();
      });
    });
    if (el.start) el.start.addEventListener('click', startGame);
    if (el.cross) el.cross.addEventListener('click', cross);
    if (el.cashout) el.cashout.addEventListener('click', cashout);

    var resizeTimer = null;
    window.addEventListener('resize', function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () {
        if (!view.stage) return;
        view.sig = '';
        view.stage.style.setProperty('--cr-lane-w', String(view.stage.clientWidth || 360));
        render(false);
      }, 180);
    });
  }

  var pendingNavUrl = null;

  function setupExitGuard() {
    var modal = $('cr-exit-modal');
    var stayBtn = $('cr-exit-stay');
    var leaveBtn = $('cr-exit-leave');
    if (!modal) return;

    function hasActiveGame() {
      return !!(state.game && state.game.status === 'active');
    }

    function showModal() {
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
    }

    function hideModal() {
      modal.hidden = true;
      document.body.style.overflow = '';
      pendingNavUrl = null;
    }

    if (stayBtn) stayBtn.addEventListener('click', hideModal);
    if (leaveBtn) leaveBtn.addEventListener('click', function () {
      var url = pendingNavUrl;
      hideModal();
      if (url) window.location.href = url;
    });

    // Intercept clicks on links when a game is active.
    document.addEventListener('click', function (e) {
      if (!hasActiveGame()) return;
      var target = e.target;
      while (target && target !== document) {
        if (target.tagName === 'A' && target.getAttribute('href')) {
          var href = target.getAttribute('href');
          // Allow same-page anchors and javascript: links.
          if (href.indexOf('javascript:') === 0 || href.charAt(0) === '#') return;
          e.preventDefault();
          pendingNavUrl = href;
          showModal();
          return;
        }
        target = target.parentNode;
      }
    }, true);
  }

  WX.onReady(async function () {
    bind();
    setupExitGuard();
    render(false);
    await loadConfig();
    await loadState();
    loadHistory();
  });
})();
