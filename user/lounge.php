<?php
// user/lounge.php — Live community chat
// (URL path avoids the word "chat": free hosts like InfinityFree block it)
$pageTitle = 'Chat';
$activeNav = 'chat';
require_once __DIR__ . '/includes/head.php';
?>
<div class="chat-page anim-up">
  <div class="chat-head">
    <span class="chat-head-icon"><?= icon('chat', 'icon', 19) ?></span>
    <div class="chat-head-info">
      <div class="chat-head-title">Royale Lounge</div>
      <div class="chat-head-sub"><span class="live-dot"></span> <span id="chat-online">Players online</span></div>
    </div>
    <span class="badge badge-success">Live</span>
  </div>

  <div class="chat-messages" id="chat-messages">
    <div class="empty-state" style="margin:auto;">
      <div class="empty-icon"><?= icon('chat', 'icon icon-lg') ?></div>
      <div class="empty-title">Say hello</div>
      <div class="empty-text">Be the first to start the conversation.</div>
    </div>
  </div>

  <div class="chat-emoji-row" id="chat-emojis">
    <button class="chat-emoji" type="button" data-emoji="🔥">🔥</button>
    <button class="chat-emoji" type="button" data-emoji="🍀">🍀</button>
    <button class="chat-emoji" type="button" data-emoji="💜">💜</button>
    <button class="chat-emoji" type="button" data-emoji="🎯">🎯</button>
    <button class="chat-emoji" type="button" data-emoji="💰">💰</button>
    <button class="chat-emoji" type="button" data-emoji="😎">😎</button>
    <button class="chat-emoji" type="button" data-emoji="👑">👑</button>
  </div>

  <div class="chat-inputbar">
    <input class="chat-input" id="chat-input" type="text" maxlength="300" placeholder="Message the room…" autocomplete="off" aria-label="Message">
    <button class="chat-send" id="chat-send" type="button" aria-label="Send message"><?= icon('send', 'icon', 18) ?></button>
  </div>
</div>

<script>
(function () {
  'use strict';

  const ME = <?= json_encode((string)$username, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const list = document.getElementById('chat-messages');
  const input = document.getElementById('chat-input');
  const sendBtn = document.getElementById('chat-send');
  let lastId = 0;
  let loading = false;
  let initialised = false;

  function messageHtml(msg) {
    const own = String(msg.username) === ME;
    return '<div class="msg ' + (own ? 'msg-own' : '') + '" data-msg-id="' + msg.id + '">'
      + '<span class="avatar msg-avatar">' + esc((msg.username || '?').slice(0, 1).toUpperCase()) + '</span>'
      + '<div class="msg-body">'
      + '<div class="msg-author">' + (own ? 'You' : esc(msg.username)) + '</div>'
      + '<div class="msg-bubble">' + esc(msg.message) + '</div>'
      + '<div class="msg-time">' + fmtTime(msg.created_at) + '</div>'
      + '</div></div>';
  }

  function scrollToBottom(force) {
    if (force || list.scrollHeight - list.scrollTop - list.clientHeight < 160) {
      list.scrollTop = list.scrollHeight;
    }
  }

  function append(messages, force) {
    if (!messages || !messages.length) return;
    if (!initialised) {
      list.innerHTML = '';
      initialised = true;
    }
    messages.forEach(function (msg) {
      if (document.querySelector('[data-msg-id="' + msg.id + '"]')) return;
      list.insertAdjacentHTML('beforeend', messageHtml(msg));
      lastId = Math.max(lastId, Number(msg.id));
    });
    scrollToBottom(force);
  }

  async function loadMessages() {
    if (loading) return false;
    loading = true;
    const data = await request('/user/lounge?action=messages&after=' + encodeURIComponent(lastId));
    loading = false;
    if (!data || !data.success) return false;
    if (typeof data.online !== 'undefined') {
      document.getElementById('chat-online').textContent = data.online + ' online now';
    }
    if (!data.messages.length) {
      if (!initialised) {
        list.innerHTML = '<div class="empty-state" style="margin:auto;">'
          + '<div class="empty-icon"><svg class="icon icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg></div>'
          + '<div class="empty-title">Say hello</div>'
          + '<div class="empty-text">Be the first to start the conversation.</div></div>';
      }
      return true;
    }
    append(data.messages, lastId === 0);
    return true;
  }

  // Polling tuned for free hosting (e.g. InfinityFree), whose security
  // challenge and hit limits punish rapid requests: poll slowly, pause while
  // the tab is hidden, and back off when requests fail instead of hammering.
  const POLL_MIN = 5000;
  const POLL_MAX = 30000;
  let pollDelay = POLL_MIN;
  let pollTimer = null;
  let pollFailures = 0;

  function schedulePoll(delay) {
    clearTimeout(pollTimer);
    pollTimer = setTimeout(poll, typeof delay === 'number' ? delay : pollDelay);
  }

  async function poll() {
    if (document.visibilityState !== 'hidden') {
      const ok = await loadMessages();
      if (ok) {
        pollFailures = 0;
        pollDelay = POLL_MIN;
      } else {
        pollFailures += 1;
        pollDelay = Math.min(POLL_MAX, pollDelay * 2);
        if (pollFailures >= 2) {
          document.getElementById('chat-online').textContent = 'Reconnecting…';
        }
      }
    }
    pollTimer = setTimeout(poll, pollDelay);
  }

  async function sendMessage() {
    const text = input.value.trim();
    if (!text) return;
    if (text.length > 300) {
      showToast('Message is too long', 'warning');
      return;
    }
    setLoading(sendBtn, true);
    const data = await api('/user/lounge', { action: 'send', message: text });
    setLoading(sendBtn, false);
    if (data && data.success) {
      input.value = '';
      input.focus();
      if (data.message) {
        append([data.message], true);
      } else {
        loadMessages();
      }
    } else {
      showToast((data && data.message) || 'Message not sent', 'error');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof loadBalance === 'function') loadBalance();
    poll();
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') {
        pollDelay = POLL_MIN;
        schedulePoll(0);
      }
    });

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
      }
    });

    document.querySelectorAll('[data-emoji]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        input.value += btn.getAttribute('data-emoji');
        input.focus();
      });
    });
  });
})();
</script>
<?php require_once __DIR__ . '/includes/foot.php'; ?>
