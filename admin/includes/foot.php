    </main>
  </div>
</div>

<div id="toast-root"></div>
<!-- Custom prompt modal -->
<div class="modal" id="prompt-modal">
  <div class="modal-card" role="dialog" aria-modal="true" style="max-width:380px;">
    <div class="modal-head">
      <div><h2 class="modal-title" id="prompt-title">Input</h2></div>
    </div>
    <p id="prompt-message" style="margin:8px 0 12px;color:var(--text);"></p>
    <input class="input" id="prompt-input" type="text" style="width:100%;">
    <div class="bet-slip-actions" style="margin-top:16px;">
      <button class="btn btn-ghost" type="button" id="prompt-cancel">Cancel</button>
      <button class="btn btn-primary" type="button" id="prompt-ok">OK</button>
    </div>
  </div>
</div>
<!-- Custom confirm modal -->
<div class="modal" id="confirm-modal">
  <div class="modal-card" role="dialog" aria-modal="true" style="max-width:380px;">
    <div class="modal-head">
      <div>
        <h2 class="modal-title" id="confirm-title">Confirm</h2>
      </div>
    </div>
    <p id="confirm-message" style="margin:8px 0 16px;color:var(--text);"></p>
    <div class="bet-slip-actions">
      <button class="btn btn-ghost" type="button" id="confirm-no">Cancel</button>
      <button class="btn btn-primary" type="button" id="confirm-yes">Confirm</button>
    </div>
  </div>
</div>
<script>
(function(){
  let resolver = null;
  window.confirmDialog = function(message){
    return new Promise(function(resolve){
      resolver = resolve;
      var m = document.getElementById('confirm-message');
      if (m) m.textContent = message || 'Are you sure?';
      openModal('confirm-modal');
      var yes = document.getElementById('confirm-yes');
      var no = document.getElementById('confirm-no');
      function cleanup(){ if(yes) yes.onclick=null; if(no) no.onclick=null; }
      if (yes) yes.onclick = function(){ cleanup(); closeModal('confirm-modal'); if(resolver) resolver(true); resolver=null; };
      if (no) no.onclick = function(){ cleanup(); closeModal('confirm-modal'); if(resolver) resolver(false); resolver=null; };
    });
  };
  // prompt dialog
  window.promptDialog = function(message){
    return new Promise(function(resolve){
      var modal = 'prompt-modal';
      var msg = document.getElementById('prompt-message');
      if (msg) msg.textContent = message || '';
      var input = document.getElementById('prompt-input');
      if (input) input.value = '';
      openModal(modal);
      var ok = document.getElementById('prompt-ok');
      var cancel = document.getElementById('prompt-cancel');
      function cleanup(){ if(ok) ok.onclick=null; if(cancel) cancel.onclick=null; }
      if (ok) ok.onclick = function(){ var val = input ? input.value : ''; cleanup(); closeModal(modal); resolve(val); };
      if (cancel) cancel.onclick = function(){ cleanup(); closeModal(modal); resolve(null); };
      if (input) setTimeout(function(){ input.focus(); }, 50);
    });
  };
})();
</script>
<?php
if (!empty($pageScript)) {
    foreach ((array)$pageScript as $script) {
        echo '<script src="' . e($script) . '"></script>' . "\n";
    }
}
?>
</body>
</html>
