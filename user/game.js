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
    selection: null,
    multiplier: 0,
    lastResultShown: null,
    sound: localStorage.getItem('wx_sound') === 'on',
    closed: false,
    polling: false,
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
    el.betSlip = document.getElementById('bet-slip');
    el.betSlipIcon = document.getElementById('bet-slip-icon');
    el.betSlipTitle = document.getElementById('bet-slip-title');
    el.betSlipSub = document.getElementById('bet-slip-sub');
    el.betAmount = document.getElementById('bet-amount');
    el.betPotential = document.getElementById('bet-potential');
    el.betBalance = document.getElementById('bet-balance');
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
  }

  function ensureAudio() {
    if (!audioCtx) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return null;
      audioCtx = new Ctx();
    }
    if (audioCtx.state === 'suspended') audioCtx.resume();
    return audioCtx;
  }

  function tone(freq, duration, type, delay) {
    if (!state.sound) return;
    const ctx = ensureAudio();
    if (!ctx) return;
    const start = ctx.currentTime + (delay || 0);
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type || 'sine';
    osc.frequency.setValueAtTime(freq, start);
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(0.12, start + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(start);
    osc.stop(start + duration + 0.02);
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
    const remaining = Math.max(0, Math.floor((state.endsAt - now) / 1000));
    if (el.timerDigits) el.timerDigits.textContent = formatClock(remaining);

    if (el.timerProgress) {
      const circumference = 2 * Math.PI * 52;
      const fraction = state.duration > 0 ? Math.min(1, remaining / state.duration) : 0;
      el.timerProgress.style.strokeDasharray = String(circumference);
      el.timerProgress.style.strokeDashoffset = String(circumference * (1 - fraction));
      el.timerProgress.classList.toggle('danger', remaining <= 10);
    }

    if (remaining <= 0 && !state.closed) {
      markClosed();
    }
  }

  function markClosed() {
    state.closed = true;
    if (el.roundStatus) {
      el.roundStatus.classList.add('closed');
      if (el.roundStatusText) el.roundStatusText.textContent = 'Awaiting result';
    }
    if (el.roundNote) el.roundNote.textContent = 'Betting closed · revealing result';
    setBettingEnabled(false);
  }

  function markOpen() {
    state.closed = false;
    if (el.roundStatus) {
      el.roundStatus.classList.remove('closed');
      if (el.roundStatusText) el.roundStatusText.textContent = 'Betting open';
    }
    if (el.roundNote) el.roundNote.textContent = 'Betting closes when the timer hits 00:00';
    setBettingEnabled(true);
  }

  function setBettingEnabled(enabled) {
    document.querySelectorAll('[data-bet]').forEach(function (btn) {
      btn.disabled = !enabled;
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
    state.endsAt = round.betting_ends_at_iso ? new Date(round.betting_ends_at_iso).getTime() : Date.now();
    state.startedAt = round.started_at_iso ? new Date(round.started_at_iso).getTime() : state.endsAt - (round.duration || 60) * 1000;
    state.duration = Math.max(1, Math.round((state.endsAt - state.startedAt) / 1000));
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
        state.serverOffset = new Date(data.server_now).getTime() - Date.now();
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

      if (round.status === 'betting' && !state.closed) {
        markOpen();
      } else {
        markClosed();
      }

      // Show result if available and not yet shown
      if (data.last_result && data.last_result.round_id && state.lastResultShown !== data.last_result.round_id) {
        state.lastResultShown = data.last_result.round_id;
        showResult(data.last_result);
        loadBalance();
        loadMyBets();
        loadLiveBets();
        loadHistory();
      }

      if (data.last_result && data.last_result.my_bets && data.last_result.my_bets.payout > 0
        && state.lastResultShown === data.last_result.round_id) {
        // already shown above
      }

      schedulePoll(round.status === 'betting' ? 3000 : 1200);
    } finally {
      state.polling = false;
    }
  }

  function schedulePoll(delay) {
    setTimeout(fetchRound, delay);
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

  function openBetSlip(selection) {
    if (state.closed || !state.round || state.round.status !== 'betting') {
      showToast('Betting is closed for this round', 'warning');
      return;
    }
    state.selection = selection;
    state.multiplier = Number(document.querySelector('[data-bet="' + selection + '"]')?.getAttribute('data-mult') || 0);

    if (el.betSlipIcon) {
      el.betSlipIcon.textContent = selection.length === 1 ? selection : selectionLabel(selection).slice(0, 1);
      el.betSlipIcon.className = 'bet-slip-icon ' + selectionTone(selection);
    }
    if (el.betSlipTitle) el.betSlipTitle.textContent = selectionLabel(selection);
    if (el.betSlipSub) el.betSlipSub.textContent = state.multiplier + 'x payout · Round ' + roundPeriod(state.round);
    if (el.betAmount) el.betAmount.value = el.betAmount.value || '100';
    updatePotential();
    openSheet('bet-slip');
    setTimeout(function () { if (el.betAmount) el.betAmount.focus(); }, 350);
  }

  function updatePotential() {
    const amount = parseFloat(el.betAmount ? el.betAmount.value : 0) || 0;
    const potential = amount * state.multiplier;
    if (el.betPotential) el.betPotential.textContent = fmtInr(potential);
  }

  async function placeBet() {
    if (!state.selection || !state.round) return;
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
    const data = await api('/user/game', {
      action: 'bet',
      selection: state.selection,
      amount: amount,
      roundId: state.round.id,
    });
    setLoading(el.betSubmit, false);

    if (data && data.success) {
      showToast(selectionLabel(state.selection) + ' bet placed · ' + fmtInr(amount), 'success');
      closeSheet('bet-slip');
      tone(660, 0.12, 'triangle');
      loadBalance();
      loadMyBets();
      loadLiveBets();
      if (data.balance !== undefined) {
        if (el.betBalance) el.betBalance.textContent = fmtInr(data.balance);
        if (el.gameBalance) el.gameBalance.textContent = fmtInr(data.balance);
      }
    } else {
      showToast((data && data.message) || 'Bet could not be placed', 'error');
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
    document.querySelectorAll('[data-bet]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openBetSlip(btn.getAttribute('data-bet'));
      });
    });

    document.querySelectorAll('[data-amount]').forEach(function (chip) {
      chip.addEventListener('click', function () {
        if (el.betAmount) el.betAmount.value = chip.getAttribute('data-amount');
        document.querySelectorAll('[data-amount]').forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        updatePotential();
      });
    });

    if (el.betAmount) {
      el.betAmount.addEventListener('input', function () {
        document.querySelectorAll('[data-amount]').forEach(function (c) { c.classList.remove('active'); });
        updatePotential();
      });
    }

    if (el.betSubmit) el.betSubmit.addEventListener('click', placeBet);

    const closeResultBtn = document.getElementById('result-close');
    if (closeResultBtn) closeResultBtn.addEventListener('click', closeResult);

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
  }

  async function init() {
    cache();
    updateSoundButton();
    bindEvents();
    setBettingEnabled(false);
    await fetchRound();
    await Promise.all([loadMyBets(), loadLiveBets(), loadHistory(), loadBalance()]);
    setInterval(updateTimerUI, 250);
    setInterval(function () {
      if (state.round && state.round.status === 'betting' && !state.closed) {
        loadLiveBets();
      }
    }, 12000);
  }

  document.addEventListener('DOMContentLoaded', init);
})();