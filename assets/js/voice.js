/* CinemaBook Voice Features — vanilla JS, Web Speech API
 * - Voice search: click mic next to search input or press Alt+M
 * - Voice commands: say "search <query>", "go home", "my bookings",
 *   "theatres", "login", "logout", "tamil movies", "action movies",
 *   "read description" (on movie page), "stop reading"
 */
(function () {
  var SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  var synth = window.speechSynthesis;
  var BASE = (document.querySelector('meta[name="base-url"]') || {}).content || '/';
  if (BASE && BASE.slice(-1) !== '/') BASE += '/';

  function toast(msg) {
    var t = document.getElementById('voice-toast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'voice-toast';
      t.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#1f2937;color:#fff;padding:10px 18px;border-radius:8px;z-index:9999;font:14px system-ui;box-shadow:0 6px 24px rgba(0,0,0,.4);transition:opacity .3s;';
      document.body.appendChild(t);
    }
    t.textContent = msg;
    t.style.opacity = '1';
    clearTimeout(t._h);
    t._h = setTimeout(function(){ t.style.opacity='0'; }, 2600);
  }

  function go(path) { window.location.href = BASE + path.replace(/^\//, ''); }

  function handleCommand(text) {
    text = text.toLowerCase().trim();
    toast('Heard: "' + text + '"');

    if (/^(go )?home|^movies$|main page/.test(text)) return go('index.php');
    if (/my bookings|my tickets/.test(text))         return go('user/my_bookings.php');
    if (/theatres|theaters|cinemas/.test(text))      return go('user/theatres.php');
    if (/^login|sign in/.test(text))                 return go('login.php');
    if (/^register|sign up/.test(text))              return go('register.php');
    if (/^logout|sign out/.test(text))               return go('logout.php');
    if (/admin/.test(text))                           return go('admin/index.php');

    if (/stop reading|stop speaking|silence/.test(text)) {
      if (synth) synth.cancel();
      return;
    }
    if (/read description|read it|read movie/.test(text)) {
      var d = document.querySelector('[data-voice-description]');
      if (d) speak(d.textContent);
      else toast('No description on this page');
      return;
    }

    // Genre / language quick filters
    var genres = ['action','romance','comedy','thriller','historical','drama','horror'];
    for (var i=0;i<genres.length;i++) {
      if (text.indexOf(genres[i]) !== -1 && /movie|film/.test(text)) {
        return go('index.php?genre=' + encodeURIComponent(genres[i].charAt(0).toUpperCase()+genres[i].slice(1)));
      }
    }
    var langs = ['tamil','english','hindi','telugu','malayalam','kannada'];
    for (var j=0;j<langs.length;j++) {
      if (text.indexOf(langs[j]) !== -1) {
        return go('index.php?language=' + encodeURIComponent(langs[j].charAt(0).toUpperCase()+langs[j].slice(1)));
      }
    }

    // "search X" or fallback: treat as search query
    var m = text.match(/^(?:search|find|show me|look for)\s+(.+)$/);
    var q = m ? m[1] : text;
    go('index.php?q=' + encodeURIComponent(q));
  }

  function listen(targetInput) {
    if (!SR) { toast('Voice not supported in this browser. Use Chrome/Edge.'); return; }
    var rec = new SR();
    rec.lang = 'en-IN';
    rec.interimResults = false;
    rec.maxAlternatives = 1;
    toast('🎤 Listening…');
    rec.onresult = function (ev) {
      var text = ev.results[0][0].transcript;
      if (targetInput) {
        targetInput.value = text;
        toast('Searching: ' + text);
        var form = targetInput.closest('form');
        if (form) form.submit();
      } else {
        handleCommand(text);
      }
    };
    rec.onerror = function (e) { toast('Voice error: ' + e.error); };
    try { rec.start(); } catch (e) { toast('Mic busy'); }
  }

  function speak(text) {
    if (!synth) { toast('Speech not supported'); return; }
    synth.cancel();
    var u = new SpeechSynthesisUtterance(text);
    u.lang = 'en-IN';
    u.rate = 1; u.pitch = 1;
    synth.speak(u);
  }

  // Inject mic button into the first search input
  function injectMic() {
    var input = document.querySelector('input[name="q"]');
    if (input && !input.dataset.voiceWired) {
      input.dataset.voiceWired = '1';
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.title = 'Voice search';
      btn.setAttribute('aria-label', 'Voice search');
      btn.textContent = '🎤';
      btn.style.cssText = 'margin-left:6px;padding:8px 12px;border-radius:8px;border:1px solid #374151;background:#111827;color:#fff;cursor:pointer;font-size:16px;';
      btn.onclick = function () { listen(input); };
      input.insertAdjacentElement('afterend', btn);
    }

    // Floating voice-command button (always present)
    if (!document.getElementById('voice-fab')) {
      var fab = document.createElement('button');
      fab.id = 'voice-fab';
      fab.type = 'button';
      fab.title = 'Voice commands (Alt+M)';
      fab.innerHTML = '🎙️';
      fab.style.cssText = 'position:fixed;bottom:24px;right:24px;width:56px;height:56px;border-radius:50%;border:none;background:linear-gradient(135deg,#ef4444,#b91c1c);color:#fff;font-size:24px;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,.4);z-index:9998;';
      fab.onclick = function () { listen(null); };
      document.body.appendChild(fab);
    }

    // "Read description" button on movie pages
    var desc = document.querySelector('[data-voice-description]');
    if (desc && !desc.dataset.voiceWired) {
      desc.dataset.voiceWired = '1';
      var rb = document.createElement('button');
      rb.type = 'button';
      rb.textContent = '🔊 Listen';
      rb.style.cssText = 'margin-top:8px;padding:8px 14px;border-radius:8px;border:1px solid #374151;background:#111827;color:#fff;cursor:pointer;';
      rb.onclick = function () { speak(desc.textContent); };
      desc.insertAdjacentElement('afterend', rb);
    }
  }

  document.addEventListener('keydown', function (e) {
    if (e.altKey && (e.key === 'm' || e.key === 'M')) { e.preventDefault(); listen(null); }
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', injectMic);
  } else {
    injectMic();
  }
})();
