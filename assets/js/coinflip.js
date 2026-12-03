/* ==========================================================================
   LuckyX coinflip.js — live 30-second Coin Flip client
   ========================================================================== */
(function () {
  'use strict';

  const state = {
    round: null,
    timerRoundId: null,
    endsAt: 0,
    startedAt: 0,
    duration: 30,
    serverOffset: 0,
    serverSynced: false,
    rafId: null,
    pollTimer: null,
    polling: false,
    pollingLive: false,
    refreshAgain: false,
    closed: false,
    closedRoundId: null,
    full: false,
    flipping: false,
    coinSide: 'heads',
    flipResultId: null,
    side: null,
    inlineOpen: false,
    lastResultShown: null,
    sound: localStorage.getItem('wx_sound') !== 'off',
    audioHintShown: false,
    lastTickSecond: null,
    balance: 0,
    minBet: 10,
    maxBet: 10000,
    stats: null,
    flipTimer: null,
    badgeTimer: null,
    spinSoundTimer: null,
    spinStopTimer: null,
    lastBarScale: null,
    lastDanger: null,
    lastTimerNote: '',
  };

  const el = {};
  let audioCtx = null;

  function cache() {
    el.round = document.getElementById('coin-round');
    el.players = document.getElementById('coin-players-text');
    el.status = document.getElementById('coin-status');
    el.statusText = document.getElementById('coin-status-text');
    el.timer = document.getElementById('coin-timer');
    el.timerNote = document.getElementById('coin-timer-note');
    el.timerBar = document.getElementById('coin-timer-bar');
    el.coin = document.getElementById('coin');
    el.resultBadge = document.getElementById('coin-result-badge');
    el.betZone = document.getElementById('coin-bet-zone');
    el.panel = document.getElementById('coin-bet-panel');
    el.betSide = document.getElementById('coin-bet-side');
    el.betSub = document.getElementById('coin-bet-sub');
    el.amount = document.getElementById('coin-amount');
    el.potential = document.getElementById('coin-potential');
    el.balance = document.getElementById('coin-balance');
    el.max = document.getElementById('coin-max');
    el.place = document.getElementById('coin-place');
    el.closePanel = document.getElementById('coin-bet-close');
    el.plHeads = document.getElementById('coin-pl-heads');
    el.plTails = document.getElementById('coin-pl-tails');
    el.liveFeed = document.getElementById('coin-live-feed');
    el.liveCount = document.getElementById('coin-live-count');
    el.history = document.getElementById('coin-history');
    el.suspend = document.getElementById('coin-suspend');
    el.suspendTitle = document.getElementById('coin-suspend-title');
    el.suspendText = document.getElementById('coin-suspend-text');
    el.soundToggle = document.getElementById('coin-sound-toggle');
    el.soundOn = document.querySelector('.sound-on-icon');
    el.soundOff = document.querySelector('.sound-off-icon');
  }

  /* ---------------------------------------------------------------- audio */

  function ensureAudio() {
    if (!audioCtx) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return null;
      audioCtx = new Ctx();
    }
    if (audioCtx.state !== 'running') {
      try { audioCtx.resume(); } catch (e) { /* ignore */ }
    }
    return audioCtx;
  }

  function unlockAudio() {
    const ctx = ensureAudio();
    if (!ctx) return;
    if (ctx.state === 'running') return;
    try {
      if (ctx.state === 'suspended') ctx.resume();
      const buffer = ctx.createBuffer(1, 1, 22050);
      const src = ctx.createBufferSource();
      src.buffer = buffer;
      src.connect(ctx.destination);
      src.start(0);
    } catch (e) { /* ignore */ }
  }

  function tone(freq, duration, type, delay) {
    if (!state.sound) return;
    const ctx = ensureAudio();
    if (!ctx) return;

    const play = function () {
      try {
        const start = ctx.currentTime + (delay || 0);
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = type || 'sine';
        osc.frequency.setValueAtTime(freq, start);
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.18, start + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(start);
        osc.stop(start + duration + 0.02);
      } catch (e) { /* never let audio break the timer */ }
    };

    if (ctx.state === 'suspended') {
      const res = ctx.resume();
      if (res && typeof res.then === 'function') {
        res.then(play).catch(function () { /* blocked until gesture */ });
      } else {
        play();
      }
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

  /* ---------------------------------------------------------------- format */

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  function formatClock(seconds) {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return pad(m) + ':' + pad(s);
  }

  function roundPeriod(round) {
    if (!round) return '#------';
    const no = round.round_no || round.id || 0;
    return '#' + String(no).padStart(6, '0');
  }

  function sideLabel(side) {
    return side === 'tails' ? 'Tails' : 'Heads';
  }

  function signedInr(value) {
    const num = Number(value) || 0;
    const sign = num > 0 ? '+' : (num < 0 ? '-' : '');
    return sign + fmtInr(Math.abs(num));
  }

  /* ---------------------------------------------------------------- timer */

  function updateTimerUI() {
    if (!state.round) return;
    const now = Date.now() + state.serverOffset;
    const remainingMs = Math.max(0, state.endsAt - now);
    const remaining = Math.ceil(remainingMs / 1000);

    if (el.timer) {
      const text = formatClock(remaining);
      if (el.timer.textContent !== text) el.timer.textContent = text;
    }

    // Tick sound for every second from 10 down to 0.
    if (remaining > 10) {
      state.lastTickSecond = null;
    } else if (state.round.status === 'betting' && !state.closed
             && remaining >= 0 && remaining !== state.lastTickSecond) {
      state.lastTickSecond = remaining;
      if (remaining === 10 && state.sound && !state.audioHintShown
          && (!audioCtx || audioCtx.state !== 'running') && typeof showToast === 'function') {
        state.audioHintShown = true;
        showToast('Tap anywhere once to enable countdown sound', 'info');
      }
      tone(remaining === 0 ? 500 : 900, 0.14, 'square');
      if (el.timer) {
        el.timer.classList.remove('tick');
        void el.timer.offsetWidth;
        el.timer.classList.add('tick');
      }
    }

    if (el.timerBar) {
      const durationMs = Math.max(1, state.duration) * 1000;
      const fraction = Math.min(1, Math.max(0, remainingMs / durationMs));
      if (state.lastBarScale === null || Math.abs(fraction - state.lastBarScale) > 0.0008) {
        state.lastBarScale = fraction;
        el.timerBar.style.transform = 'scaleX(' + fraction.toFixed(4) + ')';
      }
      const isDanger = remaining <= 10;
      if (isDanger !== state.lastDanger) {
        state.lastDanger = isDanger;
        el.timerBar.classList.toggle('danger', isDanger);
      }
    }

    if (el.timerNote && !state.closed && !state.full && !state.flipping) {
      const note = remaining <= 10 ? 'Hurry! Betting closes soon' : 'Place your bet now';
      if (state.lastTimerNote !== note) {
        state.lastTimerNote = note;
        el.timerNote.textContent = note;
      }
    }

    if (remainingMs <= 0 && !state.closed) {
      markClosed('The coin is flipping…');
    }
  }

  function startTimerLoop() {
    if (state.rafId !== null) cancelAnimationFrame(state.rafId);
    const loop = function () {
      try {
        updateTimerUI();
      } catch (e) {
        if (window.console && console.error) console.error(e);
      }
      state.rafId = requestAnimationFrame(loop);
    };
    state.rafId = requestAnimationFrame(loop);
  }

  /* ------------------------------------------------------------ UI state */

  function setStatus(kind, text) {
    if (el.status) el.status.classList.toggle('closed', kind !== 'open');
    if (el.statusText) el.statusText.textContent = text;
  }

  function setSuspended(suspended, title, text, loading) {
    if (el.betZone) el.betZone.classList.toggle('suspended', suspended);
    if (el.suspend) el.suspend.hidden = !suspended;
    if (title && el.suspendTitle) el.suspendTitle.textContent = title;
    if (el.suspendText) {
      if (text) { el.suspendText.textContent = text; el.suspendText.hidden = false; }
      else { el.suspendText.textContent = ''; el.suspendText.hidden = true; }
    }
    if (suspended) closeBetPanel();
  }

  function setTimerNote(text) {
    state.lastTimerNote = text;
    if (el.timerNote && el.timerNote.textContent !== text) {
      el.timerNote.textContent = text;
    }
  }

  function markClosed(reason) {
    if (state.closed && state.closedRoundId === (state.round ? state.round.id : null)) return;
    state.closed = true;
    state.full = false;
    state.closedRoundId = state.round ? state.round.id : null;
    setStatus('closed', 'Awaiting result');
    setTimerNote('Result is being declared…');
    setSuspended(true, 'Suspended', '', false);
    if (!state.polling) schedulePoll(400);
  }

  function markOpen() {
    state.closed = false;
    state.full = false;
    state.closedRoundId = null;
    setStatus('open', 'Betting open');
    setTimerNote('Place your bet now');
    setSuspended(false);
  }

  function markFull(maxPlayers) {
    state.closed = false;
    state.closedRoundId = null;
    state.full = true;
    setStatus('closed', 'Players full');
    setTimerNote('Waiting for the flip');
    setSuspended(true, 'Suspended', '', false);
  }

  function setBalance(balance) {
    const value = Math.max(0, Number(balance) || 0);
    state.balance = value;
    if (el.balance) el.balance.textContent = fmtInr(value);
    document.querySelectorAll('.balance-val').forEach(function (item) {
      item.textContent = fmtInr(value).replace('₹', '');
    });
  }

  async function refreshBalance() {
    const data = await request('/user/wallet?action=balance');
    if (data && data.success) {
      setBalance(data.balance);
      return state.balance;
    }
    return null;
  }

  function setPL(node, value) {
    if (!node) return;
    node.hidden = false;
    const cls = value > 0 ? ' positive' : (value < 0 ? ' negative' : '');
    node.className = 'coin-choice-pl' + cls;
    node.textContent = signedInr(value);
  }

  function renderPL(stats) {
    const total = Number(stats && stats.my_total) || 0;
    if (total <= 0) {
      if (el.plHeads) el.plHeads.hidden = true;
      if (el.plTails) el.plTails.hidden = true;
      return;
    }
    const heads = Number(stats.my_heads) || 0;
    const tails = Number(stats.my_tails) || 0;
    // Net profit/loss for each possible flip. A 100 bet on Heads shows
    // +100 on Heads and -100 on Tails, exactly as requested.
    setPL(el.plHeads, heads * 2 - total);
    setPL(el.plTails, tails * 2 - total);
  }

  function updateStats(stats) {
    if (!stats || !stats.max_players) return;
    state.stats = stats;
    if (el.players) {
      el.players.textContent = stats.players + ' / ' + stats.max_players + ' players';
    }
    if (el.liveCount) el.liveCount.textContent = String(stats.bets || 0);
    if (el.amount) {
      el.amount.min = String(state.minBet);
      el.amount.max = String(state.maxBet);
    }
    renderPL(stats);
  }

  /* --------------------------------------------------------------- round */

  function renderRound(round, stats) {
    if (!round) return;
    if (el.round) el.round.textContent = roundPeriod(round);

    // Only reset the countdown when the round actually changes.
    if (state.timerRoundId !== round.id) {
      const endsAt = round.betting_ends_at_iso ? new Date(round.betting_ends_at_iso).getTime() : Date.now();
      const startedAt = round.started_at_iso
        ? new Date(round.started_at_iso).getTime()
        : endsAt - (round.duration || 30) * 1000;
      state.endsAt = endsAt;
      state.startedAt = startedAt;
      state.duration = Math.max(1, Math.round((endsAt - startedAt) / 1000));
      state.timerRoundId = round.id;
      state.lastTickSecond = null;
    }

    if (round.status !== 'betting') {
      markClosed('The coin is flipping…');
    } else if (state.closedRoundId === round.id) {
      // Same round we already closed locally — keep it suspended.
    } else if (state.flipping) {
      // Keep the board suspended while the coin is still flipping.
      setSuspended(true, 'Suspended', '', false);
    } else if (stats && (Number(stats.players) >= Number(stats.max_players)
             || Number(stats.bets) >= Number(stats.max_players))) {
      markFull(stats.max_players);
    } else {
      markOpen();
    }

    updateTimerUI();
  }

  async function fetchRound() {
    if (state.polling) return;
    state.polling = true;
    try {
      const data = await request('/user/coinflip?action=round');
      if (!data || !data.success) {
        schedulePoll(2000);
        return;
      }

      if (data.server_now) {
        const candidate = new Date(data.server_now).getTime() - Date.now();
        if (!state.serverSynced) {
          state.serverOffset = candidate;
          state.serverSynced = true;
        } else if (Math.abs(candidate - state.serverOffset) > 3000) {
          state.serverOffset = candidate;
        }
      }

      const round = data.round;
      if (!round) {
        schedulePoll(2000);
        return;
      }

      state.round = round;
      state.minBet = Number(data.min_bet || state.minBet || 10);
      state.maxBet = Number(data.max_bet || state.maxBet || 10000);

      // Do not replay the previous result on the first page load, but do show
      // the last result side on the coin (so refresh keeps the same face).
      if (state.lastResultShown === null && data.last_result) {
        state.lastResultShown = data.last_result.round_id;
        if (data.last_result.result && data.last_result.result.side) {
          state.coinSide = data.last_result.result.side === 'tails' ? 'tails' : 'heads';
          if (el.coin) el.coin.style.setProperty('--coin-rot', (state.coinSide === 'tails' ? 180 : 0) + 'deg');
        }
      }

      const lastResult = data.last_result;
      const isNewResult = !!(lastResult && lastResult.round_id !== state.lastResultShown);

      // Determine if the previous round's flip is still in progress (synced to
      // server time so all clients flip together).
      let flipInProgress = false;
      let flipStart = 0;
      let flipEnd = 0;
      if (lastResult && lastResult.ended_at_iso) {
        flipStart = new Date(lastResult.ended_at_iso).getTime();
        flipEnd = flipStart + 12000;
        const now = Date.now() + state.serverOffset;
        flipInProgress = (now < flipEnd);
      }

      if (isNewResult) {
        state.lastResultShown = lastResult.round_id;
        if (flipInProgress) {
          state.flipping = true;
          state.closed = false;
          state.closedRoundId = null;
        } else {
          // Flip already finished; land coin and show outcome badge immediately
          // without replaying the finished flip animation.
          state.flipResultId = lastResult.round_id;
          finalizeCoinResult(lastResult);
        }
      } else if (lastResult && flipInProgress && !state.flipping) {
        // Page loaded mid-flip: play the remaining animation.
        state.flipping = true;
        state.closed = false;
        state.closedRoundId = null;
      }

      renderRound(round, data.stats || {});
      updateStats(data.stats || {});
      if (data.live_bets) renderLiveBets(data.live_bets);

      if (state.flipping && lastResult && state.flipResultId !== lastResult.round_id) {
        state.flipResultId = lastResult.round_id;
        // Compute flip timing for sync (server-driven).
        const fs = lastResult.ended_at_iso ? new Date(lastResult.ended_at_iso).getTime() : (Date.now() + state.serverOffset);
        const fe = fs + 12000;
        showCoinResult(lastResult, fs, fe);
      }

      const delay = (round.status === 'betting' && !state.closed) ? 1500 : 700;
      schedulePoll(delay);
    } finally {
      state.polling = false;
      if (state.refreshAgain) {
        state.refreshAgain = false;
        setTimeout(fetchRound, 120);
      }
    }
  }

  function schedulePoll(delay) {
    clearTimeout(state.pollTimer);
    state.pollTimer = setTimeout(fetchRound, delay);
  }

  /* ---------------------------------------------------------- result feed */

  function finalizeCoinResult(last) {
    if (!last || !last.result) return;
    const side = last.result.side === 'tails' ? 'tails' : 'heads';
    const my = last.my_bets || {};
    const payout = Number(my.payout) || 0;
    const staked = Number(my.staked) || 0;

    clearInterval(state.spinSoundTimer);
    state.spinSoundTimer = null;
    clearTimeout(state.spinStopTimer);
    state.spinStopTimer = null;

    if (el.coin) {
      el.coin.classList.remove('flipping');
      el.coin.style.animationDelay = '';
      el.coin.style.setProperty('--coin-rot', (side === 'tails' ? 180 : 0) + 'deg');
    }
    state.coinSide = side;

    if (el.resultBadge) {
      el.resultBadge.hidden = false;
      el.resultBadge.className = 'coin-result-badge ' + side;
      el.resultBadge.textContent = sideLabel(side).toUpperCase();
    }

    if (payout > 0) {
      showToast(sideLabel(side) + ' won · You won ' + fmtInr(payout), 'success');
      tone(523, 0.18, 'sine');
      tone(659, 0.18, 'sine', 0.12);
      tone(784, 0.3, 'sine', 0.24);
    } else if (staked > 0) {
      showToast(sideLabel(side) + ' won · Better luck next round', 'info');
      tone(330, 0.22, 'sine');
    } else {
      showToast(sideLabel(side) + ' won', 'info');
      tone(660, 0.18, 'sine');
    }

    state.flipping = false;
    if (state.round && state.round.status === 'betting' && !state.full) {
      markOpen();
    }

    clearTimeout(state.badgeTimer);
    state.badgeTimer = setTimeout(function () {
      if (el.resultBadge) el.resultBadge.hidden = true;
    }, 5000);

    refreshBalance();
    loadHistory();
    loadLiveBets();
  }

  function showCoinResult(last, flipStart, flipEnd) {
    if (!last || !last.result) return;
    const side = last.result.side === 'tails' ? 'tails' : 'heads';

    const now = Date.now() + state.serverOffset;
    const fs = flipStart || now;
    const fe = flipEnd || (fs + 12000);
    const elapsed = Math.max(0, now - fs);
    const remaining = Math.max(0, fe - now);

    if (remaining <= 50) {
      finalizeCoinResult(last);
      return;
    }

    if (el.coin) {
      const startDeg = state.coinSide === 'tails' ? 180 : 0;
      const endDeg = side === 'heads' ? 7200 : 7380;
      el.coin.style.setProperty('--flip-start', startDeg + 'deg');
      el.coin.style.setProperty('--flip-end', endDeg + 'deg');
      // Negative delay syncs the animation to server time so all clients
      // see the same frame simultaneously.
      el.coin.style.animationDelay = '-' + (elapsed / 1000).toFixed(3) + 's';
      el.coin.classList.remove('flipping');
      void el.coin.offsetWidth;
      el.coin.classList.add('flipping');
    }

    // Keep the result badge hidden until the coin has finished spinning.
    if (el.resultBadge) el.resultBadge.hidden = true;
    setTimerNote('Flipping the coin…');

    // Spinning sound: only play if we joined near the start of the flip.
    clearInterval(state.spinSoundTimer);
    clearTimeout(state.spinStopTimer);
    if (elapsed < 500) {
      state.spinSoundTimer = setInterval(function () {
        if (!state.sound) return;
        tone(880, 0.1, 'sine');
      }, 220);
      state.spinStopTimer = setTimeout(function () {
        clearInterval(state.spinSoundTimer);
        state.spinSoundTimer = null;
      }, Math.max(0, 12000 - elapsed));
    }

    // Landing happens when the flip ends (synced to server time).
    clearTimeout(state.flipTimer);
    clearTimeout(state.badgeTimer);
    state.flipTimer = setTimeout(function () {
      finalizeCoinResult(last);
    }, remaining);
  }

  function renderLiveBets(bets) {
    if (!el.liveFeed) return;
    bets = bets || [];
    if (!bets.length) {
      el.liveFeed.innerHTML = '<div class="empty-state" style="padding:20px 10px;">'
        + '<div class="empty-title">No bets yet this round</div>'
        + '<div class="empty-text">Be the first to call Heads or Tails.</div></div>';
      return;
    }
    el.liveFeed.innerHTML = bets.map(function (bet) {
      const side = bet.side === 'tails' ? 'tails' : 'heads';
      return '<div class="feed-row">'
        + '<span class="avatar avatar-sm">' + esc(initials(bet.username)) + '</span>'
        + '<span class="feed-user">' + esc(bet.username) + '</span>'
        + '<span class="feed-sel coin-sel-' + side + '">' + esc(sideLabel(side)) + '</span>'
        + '<span class="feed-amt">' + fmtInr(bet.amount) + '</span>'
        + '</div>';
    }).join('');
  }

  async function loadLiveBets() {
    if (!state.round || state.pollingLive) return;
    state.pollingLive = true;
    try {
      const data = await request('/user/coinflip?action=live-bets&roundId=' + encodeURIComponent(state.round.id));
      if (data && data.success) renderLiveBets(data.bets || []);
    } finally {
      state.pollingLive = false;
    }
  }

  function renderHistory(history) {
    if (!el.history) return;
    if (!history || !history.length) {
      el.history.innerHTML = '<div class="history-empty">No completed rounds yet.</div>';
      return;
    }
    el.history.innerHTML = history.slice(0, 10).map(function (row) {
      const side = row.side === 'tails' ? 'tails' : 'heads';
      return '<div class="coin-history-row">'
        + '<span class="period-cell">#' + String(row.round_no || row.id || 0).padStart(6, '0') + '</span>'
        + '<span class="coin-side-chip ' + side + '">' + esc(sideLabel(side)) + '</span>'
        + '<span class="coin-history-time">' + esc(fmtTime(row.ended_at_iso)) + '</span>'
        + '</div>';
    }).join('');
  }

  async function loadHistory() {
    const data = await request('/user/coinflip?action=history');
    if (data && data.success) renderHistory(data.history || []);
  }

  /* ------------------------------------------------------------- betting */

  function updatePotential() {
    const amount = parseFloat(el.amount ? el.amount.value : 0) || 0;
    if (el.potential) el.potential.textContent = fmtInr(amount * 2);
  }

  function closeBetPanel() {
    if (el.panel) {
      el.panel.hidden = true;
      el.panel.classList.remove('open');
    }
    state.inlineOpen = false;
    state.side = null;
    document.querySelectorAll('[data-side]').forEach(function (btn) {
      btn.classList.remove('active');
    });
  }

  function openBetPanel(side) {
    if (!state.round || state.round.status !== 'betting' || state.closed) {
      showToast('Betting is closed. The result is being declared…', 'warning');
      return;
    }
    if (state.full || (state.stats && (state.stats.players >= state.stats.max_players
        || state.stats.bets >= state.stats.max_players))) {
      showToast('Betting is suspended. This round is full.', 'warning');
      return;
    }

    if (state.inlineOpen && state.side === side) {
      closeBetPanel();
      return;
    }

    state.side = side;
    state.inlineOpen = true;

    document.querySelectorAll('[data-side]').forEach(function (btn) {
      btn.classList.toggle('active', btn.getAttribute('data-side') === side);
    });

    if (el.betSide) el.betSide.textContent = sideLabel(side);
    if (el.betSub) el.betSub.textContent = '2x payout · Round ' + roundPeriod(state.round);
    if (el.panel) {
      el.panel.hidden = false;
      el.panel.classList.add('open');
    }
    updatePotential();
    if (el.balance) el.balance.textContent = fmtInr(state.balance);

    if (state.balance <= 0) {
      showToast('Your wallet has no balance. Add money to place this bet.', 'warning');
    }

    // No auto-focus: keyboard opens only when user taps the input.
    if (el.amount && !el.amount.value) el.amount.value = String(state.minBet || 10);
  }

  async function placeBet() {
    if (!state.side || !state.round) {
      showToast('Choose Heads or Tails first.', 'warning');
      return;
    }
    if (state.closed || state.full || state.round.status !== 'betting') {
      showToast('Betting is closed for this round.', 'warning');
      return;
    }

    const amount = parseFloat(el.amount ? el.amount.value : 0) || 0;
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

    setLoading(el.place, true);
    const data = await api('/user/coinflip', {
      action: 'bet',
      selection: state.side,
      amount: amount,
      roundId: state.round.id,
    });
    setLoading(el.place, false);

    if (data && data.success) {
      const side = state.side;
      showToast(sideLabel(side) + ' bet placed · ' + fmtInr(amount), 'success');
      tone(660, 0.12, 'triangle');
      closeBetPanel();
      if (data.balance !== undefined) {
        setBalance(data.balance);
      } else if (window.loadBalance) {
        window.loadBalance();
      }
      if (state.polling) {
        state.refreshAgain = true;
      } else {
        setTimeout(fetchRound, 120);
      }
      loadLiveBets();
    } else {
      const message = (data && data.message) || 'Bet could not be placed.';
      showToast(message, 'error');
      if (/suspended|closed|ended/i.test(message)) {
        if (state.polling) state.refreshAgain = true;
        else setTimeout(fetchRound, 150);
      }
    }
  }

  /* --------------------------------------------------------------- events */

  function bindEvents() {
    document.querySelectorAll('[data-side]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openBetPanel(btn.getAttribute('data-side'));
      });
    });

    document.querySelectorAll('[data-coin-amount]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        if (el.amount) el.amount.value = chip.getAttribute('data-coin-amount');
        document.querySelectorAll('[data-coin-amount]').forEach(function (c) {
          c.classList.remove('active');
        });
        chip.classList.add('active');
        updatePotential();
      });
    });

    if (el.amount) {
      el.amount.addEventListener('input', function () {
        document.querySelectorAll('[data-coin-amount]').forEach(function (c) {
          c.classList.remove('active');
        });
        updatePotential();
      });
      el.amount.addEventListener('focus', function () {
        try { this.select(); } catch (e) {}
      });
    }

    if (el.max) {
      el.max.addEventListener('click', async function () {
        const balance = await refreshBalance();
        if (balance === null) {
          showToast('Could not refresh wallet balance. Please try again.', 'error');
          return;
        }
        if (el.amount) el.amount.value = balance > 0 ? String(Math.min(balance, state.maxBet)) : '';
        document.querySelectorAll('[data-coin-amount]').forEach(function (c) {
          c.classList.remove('active');
        });
        updatePotential();
      });
    }

    if (el.place) el.place.addEventListener('click', placeBet);
    if (el.closePanel) el.closePanel.addEventListener('click', closeBetPanel);

    if (el.soundToggle) {
      el.soundToggle.addEventListener('click', function () {
        state.sound = !state.sound;
        localStorage.setItem('wx_sound', state.sound ? 'on' : 'off');
        updateSoundButton();
        if (state.sound) tone(660, 0.1, 'triangle');
      });
    }

    // Browsers keep audio suspended until a real gesture; unlock on first tap.
    ['pointerdown', 'touchstart', 'touchend', 'mousedown', 'click', 'keydown'].forEach(function (evt) {
      document.addEventListener(evt, unlockAudio, { passive: true });
    });
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) {
        ensureAudio();
        fetchRound();
        loadLiveBets();
      }
    });
  }

  async function init() {
    cache();
    updateSoundButton();
    bindEvents();
    setBalance(0);
    await fetchRound();
    await Promise.all([loadLiveBets(), loadHistory(), refreshBalance()]);
    startTimerLoop();

    setInterval(function () {
      if (state.round && state.round.status === 'betting' && !state.closed) {
        loadLiveBets();
      }
    }, 5000);

    setInterval(loadHistory, 20000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
