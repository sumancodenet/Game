/* ==========================================================================
   LuckyX game.js — live color prediction client
   ========================================================================== */
(function () {
  'use strict';

  const state = {
    round: null,
    previousRoundId: null,
    endsAt: 0,
    startedAt: 0,
    duration: 60,
    serverOffset: 0,
    serverSynced: false,
    timerRoundId: null,
    rafId: null,
    selection: null,
    multiplier: 0,
    balance: null,
    lastResultShown: null,
    sound: localStorage.getItem('wx_sound') !== 'off',
    closed: false,
    polling: false,
    pollTimer: null,
    inlineOpen: false,
    tenSecAlerted: false,
    lastTickSecond: null,
    audioHintShown: false,
    closedRoundId: null,
    lastDashOffset: null,
    lastDanger: null,
  };

  const el = {};
  let audioCtx = null;
  let resultHideTimer = null;

  function cache() {
    el.timerDigits = document.getElementById('timer-digits');
    el.timerProgress = document.getElementById('timer-progress');
    el.roundPeriod = document.getElementById('round-period');
    el.roundStatus = document.getElementById('round-status');
    el.roundStatusText = document.getElementById('round-status-text');
    el.recentResults = document.getElementById('recent-results');
    el.myBets = document.getElementById('my-bets');
    el.liveFeed = document.getElementById('live-feed');
    el.history = document.getElementById('game-history');
    el.betSlip = document.getElementById('bet-inline-panel');
    el.betInlinePanel = document.getElementById('bet-inline-panel');
    el.betSlipIcon = document.getElementById('bet-slip-icon');
    el.betSlipTitle = document.getElementById('bet-slip-title');
    el.betSlipSub = document.getElementById('bet-slip-sub');
    el.betAmount = document.getElementById('bet-amount');
    el.betPotential = document.getElementById('bet-potential');
    el.betBalance = document.getElementById('bet-balance');
    el.betBalanceMessage = document.getElementById('bet-balance-message');
    el.betAddMoney = document.getElementById('bet-add-money');
    el.betSubmit = document.getElementById('bet-submit');
    el.resultOverlay = document.getElementById('result-overlay');
    el.resultBall = document.getElementById('result-ball');
    el.resultTitle = document.getElementById('result-title');
    el.resultColor = document.getElementById('result-color');
    el.resultSize = document.getElementById('result-size');
    el.resultPayout = document.getElementById('result-payout');
    el.resultPayoutLabel = document.getElementById('result-payout-label');
    el.resultPayoutValue = document.getElementById('result-payout-value');
    el.confetti = document.getElementById('confetti');
    el.soundToggle = document.getElementById('sound-toggle');
    el.soundOn = document.querySelector('.sound-on-icon');
    el.soundOff = document.querySelector('.sound-off-icon');
    el.roundNote = document.getElementById('round-note');
    el.gameBalance = document.getElementById('game-balance');
    el.betBoard = document.querySelector('.bet-board');
    el.betSuspend = document.getElementById('bet-suspend');
    if (el.timerProgress) {
      el.timerProgress.style.strokeDasharray = String(2 * Math.PI * 52);
    }
  }

  function mountOverlays() {
    // The app content scrolls inside .app-main. Mount overlays at <body> so
    // that its overflow cannot clip the bet sheet, rules modal, or result.
    ['rules-modal', 'result-overlay'].forEach(function (id) {
      const overlay = document.getElementById(id);
      if (overlay && overlay.parentElement !== document.body) {
        document.body.appendChild(overlay);
      }
    });
  }

  function setBalance(balance) {
    const value = Math.max(0, Number(balance) || 0);
    state.balance = value;
    const formatted = fmtInr(value);

    if (el.betBalance) el.betBalance.textContent = formatted;
    if (el.gameBalance) el.gameBalance.textContent = formatted;
    document.querySelectorAll('.balance-val').forEach(function (item) {
      item.textContent = formatted.replace('₹', '');
    });

    if (el.betBalanceMessage) {
      el.betBalanceMessage.textContent = value > 0
        ? 'Choose an amount and place your bet.'
        : 'Your wallet has no balance. Add money to place a bet.';
      el.betBalanceMessage.classList.toggle('is-warning', value <= 0);
    }
    if (el.betAddMoney) el.betAddMoney.hidden = value > 0;
  }

  async function refreshBalance() {
    const data = await request('/user/wallet?action=balance');
    if (data && data.success) {
      setBalance(data.balance);
      return state.balance;
    }
    return null;
  }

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

  // Browsers keep the AudioContext suspended until the page receives a real
  // user gesture. Unlock it on the first tap/click/key so countdown ticks can
  // actually be heard later (they fire from requestAnimationFrame, not a click).
  function unlockAudio() {
    const ctx = ensureAudio();
    if (!ctx) return;
    // Already running — nothing left to unlock.
    if (ctx.state === 'running') return;
    try {
      if (ctx.state === 'suspended') ctx.resume();
      // Silent blip — required to fully unlock audio on some mobile browsers.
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
        gain.gain.exponentialRampToValueAtTime(0.2, start + 0.02);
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

  function pad(n) {
    return String(n).padStart(2, '0');
  }

  function formatClock(seconds) {
    const m = Math.floor(seconds / 60);
    const s = seconds % 60;
    return pad(m) + ':' + pad(s);
  }

  function roundPeriod(round) {
    if (!round) return '------';
    const no = round.round_no || round.id || 0;
    return '#' + String(no).padStart(6, '0');
  }

  function updateTimerUI() {
    if (!state.round) return;
    const now = Date.now() + state.serverOffset;
    const remainingMs = Math.max(0, state.endsAt - now);
    // Ceil keeps each second fully visible (e.g. shows 01:00 until the last
    // second has actually elapsed) and avoids a jump on the first frame.
    const remaining = Math.ceil(remainingMs / 1000);

    if (el.timerDigits) {
      const text = formatClock(remaining);
      if (el.timerDigits.textContent !== text) el.timerDigits.textContent = text;
    }

    // Tick sound for every second from 10 down to 0.
    if (remaining > 10) {
      state.lastTickSecond = null;
    } else if (state.round && state.round.status === 'betting' && !state.closed
             && remaining >= 0 && remaining !== state.lastTickSecond) {
      state.lastTickSecond = remaining;
      // If audio is still locked by the browser, nudge the player to tap once.
      if (remaining === 10 && state.sound && !state.audioHintShown
          && (!audioCtx || audioCtx.state !== 'running') && typeof showToast === 'function') {
        state.audioHintShown = true;
        showToast('Tap anywhere once to enable countdown sound', 'info');
      }
      tone(remaining === 0 ? 500 : 900, 0.16, 'square');
      // Small visual pulse so the tick is noticeable even if audio is muted.
      if (el.timerDigits) {
        el.timerDigits.classList.remove('tick');
        void el.timerDigits.offsetWidth;
        el.timerDigits.classList.add('tick');
      }
    }

    if (el.timerProgress) {
      const circumference = 2 * Math.PI * 52;
      const durationMs = Math.max(1, state.duration) * 1000;
      const fraction = Math.min(1, remainingMs / durationMs);
      const offset = circumference * (1 - fraction);
      if (state.lastDashOffset === null || Math.abs(offset - state.lastDashOffset) > 0.05) {
        state.lastDashOffset = offset;
        el.timerProgress.style.strokeDashoffset = offset.toFixed(2);
      }
      const isDanger = remaining <= 10;
      if (isDanger !== state.lastDanger) {
        state.lastDanger = isDanger;
        el.timerProgress.classList.toggle('danger', isDanger);
      }
    }

    if (remainingMs <= 0 && !state.closed) {
      markClosed();
    }
  }

  function startTimerLoop() {
    if (state.rafId !== null) cancelAnimationFrame(state.rafId);
    const loop = function () {
      try {
        updateTimerUI();
      } catch (e) {
        // Keep the loop alive even if a sound/UI call fails.
        if (window.console && console.error) console.error(e);
      }
      state.rafId = requestAnimationFrame(loop);
    };
    state.rafId = requestAnimationFrame(loop);
  }

  function setBoardSuspended(suspended) {
    if (el.betBoard) el.betBoard.classList.toggle('suspended', suspended);
    // Loader overlay is intentionally not shown; only blur + block clicks.
    if (el.betSuspend) el.betSuspend.hidden = true;
    if (suspended) {
      closeInlineBet();
    }
  }

  function markClosed() {
    state.closed = true;
    state.closedRoundId = state.round ? state.round.id : null;
    if (el.roundStatus) {
      el.roundStatus.classList.add('closed');
      if (el.roundStatusText) el.roundStatusText.textContent = 'Awaiting result';
    }
    if (el.roundNote) el.roundNote.textContent = 'Betting closed · revealing result';
    setBettingEnabled(false);
    // Settlement can take a moment when there are many bets, so blur the
    // board and block every button until the result is declared.
    setBoardSuspended(true);
    // Kick off the settlement request right away instead of waiting for the
    // next scheduled poll.
    if (!state.polling) schedulePoll(400);
  }

  function markOpen() {
    state.closed = false;
    state.closedRoundId = null;
    if (el.roundStatus) {
      el.roundStatus.classList.remove('closed');
      if (el.roundStatusText) el.roundStatusText.textContent = 'Betting open';
    }
    if (el.roundNote) el.roundNote.textContent = 'Betting closes when the timer hits 00:00';
    setBettingEnabled(true);
    setBoardSuspended(false);
  }

  function setBettingEnabled(enabled) {
    document.querySelectorAll('[data-bet]').forEach(function (btn) {
      // A disabled button cannot explain why a bet cannot be placed. Keep
      // choices tappable and show that status inside the bet sheet instead.
      btn.disabled = false;
      btn.classList.toggle('betting-unavailable', !enabled);
    });
    if (el.betSubmit) el.betSubmit.disabled = !enabled;
  }

  function renderRecent(results) {
    if (!el.recentResults) return;
    if (!results || !results.length) {
      el.recentResults.innerHTML = '<span class="fs-11 text-muted">No rounds yet</span>';
      return;
    }
    el.recentResults.innerHTML = results.slice(0, 6).map(function (item) {
      const res = item.result || {};
      return '<span class="ball ' + ballClass(res.color) + '" title="Round ' + esc(item.round_no) + '">'
        + esc(res.number) + '</span>';
    }).join('');
  }

  function renderRound(round) {
    if (!round) return;
    if (el.roundPeriod) el.roundPeriod.textContent = roundPeriod(round);

    // Only (re)initialise the countdown when the round actually changes.
    // Re-syncing the same round on every poll causes small time jumps.
    if (state.timerRoundId !== round.id) {
      const endsAt = round.betting_ends_at_iso ? new Date(round.betting_ends_at_iso).getTime() : Date.now();
      const startedAt = round.started_at_iso
        ? new Date(round.started_at_iso).getTime()
        : endsAt - (round.duration || 60) * 1000;
      state.endsAt = endsAt;
      state.startedAt = startedAt;
      state.duration = Math.max(1, Math.round((endsAt - startedAt) / 1000));
      state.timerRoundId = round.id;
      state.lastTickSecond = null;
    }
    updateTimerUI();
  }

  async function fetchRound() {
    if (state.polling) return;
    state.polling = true;
    try {
      const data = await request('/user/game?action=round');
      if (!data || !data.success) {
        schedulePoll(2500);
        return;
      }

      if (data.server_now) {
        // The server timestamp has second precision, so recomputing the offset
        // on every poll makes the countdown jitter. Sync once and keep it
        // stable unless the clock really drifted.
        const candidate = new Date(data.server_now).getTime() - Date.now();
        if (!state.serverSynced) {
          state.serverOffset = candidate;
          state.serverSynced = true;
        } else if (Math.abs(candidate - state.serverOffset) > 3000) {
          // Only hard-resync if the clock really drifted; otherwise keep the
          // stable offset so the countdown never jumps between polls.
          state.serverOffset = candidate;
        }
      }

      const round = data.round;
      if (!round) {
        schedulePoll(2000);
        return;
      }

      const newRoundId = round.id;
      const switched = state.previousRoundId !== null && state.previousRoundId !== newRoundId;
      const previousId = state.previousRoundId;

      state.round = round;
      state.previousRoundId = newRoundId;

      if (state.lastResultShown === null && data.last_result) {
        state.lastResultShown = data.last_result.round_id;
      }

      renderRound(round);
      renderRecent(data.recent_results || []);

      // A new betting round must always reset the closed flag left by the
      // previous round. Otherwise its controls remain disabled forever.
      // While the same round is still settling, keep the board suspended even
      // if the server briefly still reports it as "betting".
      if (round.status === 'betting' && state.closedRoundId === round.id) {
        // Same round we already closed locally — stay suspended.
      } else if (round.status === 'betting') {
        markOpen();
      } else {
        markClosed();
      }

      if (switched && data.last_result && data.last_result.round_id >= previousId
        && state.lastResultShown !== data.last_result.round_id) {
        state.lastResultShown = data.last_result.round_id;
        showResult(data.last_result);
        loadBalance();
        loadMyBets();
        loadLiveBets();
        loadHistory();
      }

      schedulePoll(round.status === 'betting' ? 3000 : 1200);
    } finally {
      state.polling = false;
    }
  }

  function schedulePoll(delay) {
    clearTimeout(state.pollTimer);
    state.pollTimer = setTimeout(fetchRound, delay);
  }

  function renderMyBets(data) {
    if (!el.myBets) return;
    const bets = (data && data.bets) || [];
    if (!bets.length) {
      el.myBets.innerHTML = '<div class="empty-state" style="padding:22px 12px;">'
        + '<div class="empty-title">No bets yet</div>'
        + '<div class="empty-text">Pick a color, number or size to join this round.</div></div>';
      return;
    }
    el.myBets.innerHTML = bets.map(function (bet) {
      const tone = selectionTone(bet.selection);
      const status = bet.status || 'pending';
      const statusColor = status === 'won' ? 'text-green' : (status === 'lost' ? 'text-red' : 'text-gold');
      return '<div class="my-bet-row">'
        + '<span class="my-bet-sel ' + tone + '">' + esc(selectionLabel(bet.selection)) + '</span>'
        + '<div class="my-bet-info"><strong>' + (bet.round_no ? 'Round #' + esc(bet.round_no) : 'This round') + '</strong>'
        + '<span>' + esc(bet.created_at ? fmtTime(bet.created_at) : 'Just now') + '</span></div>'
        + '<div style="text-align:right;"><div class="my-bet-amt">' + fmtInr(bet.amount) + '</div>'
        + '<div class="my-bet-status ' + statusColor + '">' + esc(status) + '</div></div>'
        + '</div>';
    }).join('');
  }

  async function loadMyBets() {
    if (!state.round) return;
    const data = await request('/user/game?action=my-bets&roundId=' + encodeURIComponent(state.round.id));
    if (data && data.success) {
      renderMyBets(data);
      if (data.stats) {
        const total = document.getElementById('my-bet-total');
        if (total) total.textContent = fmtInr(data.stats.staked || 0);
      }
    }
  }

  async function loadLiveBets() {
    if (!el.liveFeed) return;
    const data = await request('/user/game?action=live-bets');
    if (!data || !data.success) return;
    const bets = data.bets || [];
    if (!bets.length) {
      el.liveFeed.innerHTML = '<div class="empty-state" style="padding:20px 10px;"><div class="empty-title">The board is quiet</div><div class="empty-text">Be the first to place a bet this round.</div></div>';
      return;
    }
    el.liveFeed.innerHTML = bets.map(function (bet) {
      return '<div class="feed-row">'
        + '<span class="avatar avatar-sm">' + esc(initials(bet.username)) + '</span>'
        + '<span class="feed-user">' + esc(bet.username) + '</span>'
        + '<span class="feed-sel ' + selectionTone(bet.selection) + '">' + esc(selectionLabel(bet.selection)) + '</span>'
        + '<span class="feed-amt">' + fmtInr(bet.amount) + '</span>'
        + '</div>';
    }).join('');
  }

  function renderHistory(history) {
    if (!el.history) return;
    if (!history || !history.length) {
      el.history.innerHTML = '<div class="history-empty">No completed rounds yet.</div>';
      return;
    }
    el.history.innerHTML = history.slice(0, 10).map(function (row) {
      const res = row.result || {};
      return '<div class="history-row">'
        + '<span class="period-cell">#' + String(row.round_no || row.id || 0).padStart(6, '0') + '</span>'
        + '<span class="num-cell"><span class="ball ball-sm ' + ballClass(res.color) + '">' + esc(res.number) + '</span>' + esc(res.number) + '</span>'
        + '<span class="size-cell">' + esc(res.size || '—') + '</span>'
        + '<span class="color-cell" style="color:' + colorHex(res.color) + '">' + esc(res.color || '—') + '</span>'
        + '</div>';
    }).join('');
  }

  async function loadHistory() {
    const data = await request('/user/game?action=history');
    if (data && data.success) renderHistory(data.history || []);
  }

  function closeInlineBet() {
    if (el.betInlinePanel) {
      el.betInlinePanel.classList.remove('open');
      el.betInlinePanel.classList.add('hidden');
      el.betInlinePanel.hidden = true;
    }
    state.inlineOpen = false;
    state.selection = null;
  }

  function inlineAnchorFor(selection) {
    if (selection === 'green' || selection === 'violet' || selection === 'red') {
      return document.querySelector('.bet-color-row');
    }
    if (selection === 'big' || selection === 'small') {
      return document.querySelector('.size-row');
    }
    const n = parseInt(selection, 10);
    if (!isNaN(n)) {
      const grids = document.querySelectorAll('.number-grid');
      if (n <= 4) return grids[0] || document.querySelector('[data-bet="0"]');
      return grids[1] || document.querySelector('[data-bet="5"]');
    }
    return document.querySelector('.bet-board');
  }

  function openBetSlip(selection) {
    // Block the whole board while a round is settling.
    if (state.closed || !state.round || state.round.status !== 'betting') {
      showToast('Betting is closed. Result is being declared…', 'warning');
      return;
    }

    // Toggle: clicking the same selection again closes the inline panel.
    if (state.inlineOpen && state.selection === selection) {
      closeInlineBet();
      return;
    }

    state.selection = selection;
    // Extract numeric multiplier from data-mult attribute (e.g., "20x" -> 20)
    const multAttr = document.querySelector('[data-bet="' + selection + '"]')?.getAttribute('data-mult') || '0';
    state.multiplier = multAttr ? Number(multAttr.toString().replace('x', '')) : 0;

    if (el.betSlipIcon) {
      el.betSlipIcon.textContent = selection.length === 1 ? selection : selectionLabel(selection).slice(0, 1);
      el.betSlipIcon.className = 'bet-slip-icon ' + selectionTone(selection);
    }
    if (el.betSlipTitle) el.betSlipTitle.textContent = selectionLabel(selection);
    if (el.betSlipSub) el.betSlipSub.textContent = state.multiplier + 'x payout · Round ' + roundPeriod(state.round);
    if (el.betAmount) el.betAmount.value = el.betAmount.value || '10';
    updatePotential();

    const anchor = inlineAnchorFor(selection);
    const panel = el.betInlinePanel;
    if (panel && anchor) {
      // Move the panel right below the relevant bet group (no separate modal).
      if (anchor.parentNode) {
        anchor.parentNode.insertBefore(panel, anchor.nextSibling);
      }
      panel.hidden = false;
      panel.classList.remove('hidden');
      panel.classList.add('open');
    }
    state.inlineOpen = true;

    const bettingOpen = Boolean(state.round && state.round.status === 'betting' && !state.closed);
    if (el.betSubmit) el.betSubmit.disabled = !bettingOpen;
    if (!bettingOpen) {
      if (el.betBalanceMessage) {
        el.betBalanceMessage.textContent = 'Betting is currently closed. Please wait for the next round.';
        el.betBalanceMessage.classList.add('is-warning');
      }
      showToast('Betting is closed. The next round will open shortly.', 'warning');
      return;
    }

    // No auto-focus: keyboard opens only when user taps the input.
  }

  function updatePotential() {
    const amount = parseFloat(el.betAmount ? el.betAmount.value : 0) || 0;
    // Extract numeric value from multiplier (e.g., "20x" -> 20, "9x" -> 9)
    const multiplierNum = state.multiplier ? Number(state.multiplier.toString().replace('x', '')) : 0;
    const potential = amount * multiplierNum;
    if (el.betPotential) el.betPotential.textContent = fmtInr(potential);
  }

  async function placeBet() {
    if (!state.selection || !state.round) {
      showToast('Round is loading. Please try again in a moment.', 'warning');
      return;
    }
    const amount = parseFloat(el.betAmount ? el.betAmount.value : 0) || 0;
    if (!amount || amount <= 0) {
      showToast('Enter a valid amount', 'error');
      return;
    }
    if (state.closed) {
      showToast('Betting is closed', 'warning');
      return;
    }

    setLoading(el.betSubmit, true);
    const balance = await refreshBalance();
    if (balance !== null && amount > balance) {
      const shortfall = amount - balance;
      const message = 'Insufficient balance. Add ' + fmtInr(shortfall) + ' to place this bet.';
      if (el.betBalanceMessage) {
        el.betBalanceMessage.textContent = message;
        el.betBalanceMessage.classList.add('is-warning');
      }
      setLoading(el.betSubmit, false);
      showToast(message, 'error');
      return;
    }

    const data = await api('/user/game', {
      action: 'bet',
      selection: state.selection,
      amount: amount,
      roundId: state.round.id,
    });
    setLoading(el.betSubmit, false);

    if (data && data.success) {
      showToast(selectionLabel(state.selection) + ' bet placed · ' + fmtInr(amount), 'success');
      closeInlineBet();
      tone(660, 0.12, 'triangle');
      if (data.balance !== undefined) {
        setBalance(data.balance);
      } else {
        loadBalance();
      }
      loadMyBets();
      loadLiveBets();
    } else {
      const message = (data && data.message) || 'Bet could not be placed';
      if (el.betBalanceMessage && /insufficient balance/i.test(message)) {
        el.betBalanceMessage.textContent = 'Insufficient balance. Add money to place this bet.';
        el.betBalanceMessage.classList.add('is-warning');
      }
      showToast(message, 'error');
    }
  }

  function confetti() {
    if (!el.confetti) return;
    el.confetti.innerHTML = '';
    const colors = ['#8b5cf6', '#22d3ee', '#22e58c', '#ffd166', '#ff4d6d', '#b44cff'];
    for (let i = 0; i < 34; i++) {
      const piece = document.createElement('span');
      piece.className = 'confetti-piece';
      const angle = (Math.PI * 2 * i) / 34 + Math.random() * 0.4;
      const distance = 90 + Math.random() * 130;
      piece.style.setProperty('--dx', Math.cos(angle) * distance + 'px');
      piece.style.setProperty('--dy', Math.sin(angle) * distance + 40 + 'px');
      piece.style.setProperty('--rot', Math.round(Math.random() * 720 - 360) + 'deg');
      piece.style.background = colors[i % colors.length];
      piece.style.animationDelay = (Math.random() * 0.12) + 's';
      el.confetti.appendChild(piece);
    }
  }

  function showResult(last) {
    if (!last || !last.result) return;
    const res = last.result;
    const my = last.my_bets || {};
    const payout = Number(my.payout || 0);
    const won = payout > 0;

    if (el.resultBall) {
      el.resultBall.className = 'ball ball-xl ' + ballClass(res.color);
      el.resultBall.textContent = res.number;
    }
    if (el.resultColor) {
      el.resultColor.textContent = String(res.color || '').toUpperCase();
      el.resultColor.className = 'badge ' + (res.color === 'green' ? 'badge-success' : res.color === 'red' ? 'badge-danger' : 'badge-brand');
    }
    if (el.resultSize) {
      el.resultSize.textContent = String(res.size || '').toUpperCase();
      el.resultSize.className = 'badge ' + (res.size === 'big' ? 'badge-gold' : 'badge-info');
    }
    if (el.resultTitle) el.resultTitle.textContent = won ? 'You won this round!' : 'Round result';
    if (el.resultPayout) {
      el.resultPayout.classList.toggle('loss', !won);
      if (el.resultPayoutLabel) el.resultPayoutLabel.textContent = won ? 'Total payout' : 'Better luck next round';
      if (el.resultPayoutValue) el.resultPayoutValue.textContent = won ? fmtInr(payout) : 'No win';
    }
    if (el.resultOverlay) {
      el.resultOverlay.classList.add('open');
      document.body.classList.add('no-scroll');
    }
    if (won) {
      confetti();
      tone(523, 0.12, 'triangle');
      tone(659, 0.12, 'triangle', 0.1);
      tone(784, 0.22, 'triangle', 0.2);
    }
    clearTimeout(resultHideTimer);
    resultHideTimer = setTimeout(closeResult, 7000);
  }

  function closeResult() {
    if (el.resultOverlay) el.resultOverlay.classList.remove('open');
    document.body.classList.remove('no-scroll');
  }

  function bindEvents() {
    // Delegation keeps colour, number, and size selections working even if
    // this board is updated after the initial script bind.
    document.addEventListener('click', function (event) {
      const btn = event.target.closest('[data-bet]');
      if (!btn) return;
      event.preventDefault();
      openBetSlip(btn.getAttribute('data-bet'));
    });

    document.querySelectorAll('[data-amount]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        if (el.betAmount) el.betAmount.value = chip.getAttribute('data-amount');
        document.querySelectorAll('[data-amount]').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        updatePotential();
      });
    });

    const maxButton = document.querySelector('[data-set-max]');
    if (maxButton) maxButton.addEventListener('click', async function () {
      const balance = await refreshBalance();
      if (balance === null) {
        showToast('Could not refresh wallet balance. Please try again.', 'error');
        return;
      }
      if (el.betAmount) el.betAmount.value = balance > 0 ? String(balance) : '';
      document.querySelectorAll('[data-amount]').forEach(function (chip) { chip.classList.remove('active'); });
      updatePotential();
    });

    if (el.betAmount) {
      el.betAmount.addEventListener('input', function () {
        document.querySelectorAll('[data-amount]').forEach(function (c) { c.classList.remove('active'); });
        updatePotential();
      });
      el.betAmount.addEventListener('focus', function () {
        try { this.select(); } catch (e) {}
      });
    }

    if (el.betSubmit) el.betSubmit.addEventListener('click', placeBet);

    const closeResultBtn = document.getElementById('result-close');
    if (closeResultBtn) closeResultBtn.addEventListener('click', closeResult);

    document.querySelectorAll('[data-inline-close]').forEach(function (btn) {
      btn.addEventListener('click', function () { closeInlineBet(); });
    });

    if (el.soundToggle) {
      el.soundToggle.addEventListener('click', function () {
        state.sound = !state.sound;
        localStorage.setItem('wx_sound', state.sound ? 'on' : 'off');
        updateSoundButton();
        if (state.sound) tone(660, 0.1, 'triangle');
      });
    }

    const rulesBtn = document.getElementById('rules-trigger');
    if (rulesBtn) rulesBtn.addEventListener('click', function () { openModal('rules-modal'); });

    document.querySelectorAll('[data-open-slip]').forEach(function (btn) {
      btn.addEventListener('click', function () { openBetSlip(btn.getAttribute('data-open-slip')); });
    });

    // Unlock audio on the first interaction so the 10→0 countdown ticks are
    // allowed to play by the browser's autoplay policy.
    ['pointerdown', 'touchstart', 'touchend', 'mousedown', 'click', 'keydown'].forEach(function (evt) {
      document.addEventListener(evt, unlockAudio, { passive: true });
    });
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) ensureAudio();
    });
  }

  async function init() {
    cache();
    mountOverlays();
    updateSoundButton();
    bindEvents();
    setBettingEnabled(false);
    await fetchRound();
    await Promise.all([loadMyBets(), loadLiveBets(), loadHistory(), refreshBalance()]);
    startTimerLoop();
    setInterval(function () {
      if (state.round && state.round.status === 'betting' && !state.closed) {
        loadLiveBets();
      }
    }, 12000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})();
