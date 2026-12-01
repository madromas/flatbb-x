/* Twitter theme: clicking anywhere on a feed row opens the topic, as on x.com.
   The row itself is not a link (it holds links and buttons), so one delegated listener decides:
   a plain left click with no modifier, landing on no interactive child, with no dragged-out
   text selection, navigates to the address in data-twitter-topic (set in views/topic_rows.php). */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return; // leave new-tab/middle gestures to the links
    var row = e.target.closest ? e.target.closest('article.twitter-post[data-twitter-topic]') : null;
    if (!row) return;
    if (e.target.closest('a,button,input,select,textarea,label,form,[data-twitter-no-nav]')) return; // interactive children win
    var sel = window.getSelection ? window.getSelection() : null;
    if (sel && String(sel).length > 0) return; // selecting the post text is not a click-to-open
    window.location.href = row.getAttribute('data-twitter-topic');
  });
})();

/* Twitter theme: the page's reply box (views/topic.php, .twitter-reply) starts as one line — avatar, placeholder, Reply
   pill — and opens on a click, exactly as x.com's composer does; a click anywhere else folds it back to that line, unless
   something was written in it. Its pill stays off until something is typed. The pill is the submit button at the end of
   the editor toolbar (plugin.php puts it there), so the selector is by its own class. The stylesheet only compacts a box
   carrying .is-compact, which this script adds, so a browser without JavaScript keeps the whole editor open and usable.
   Every way text arrives runs through the textarea's input event (typing, the toolbar, emoji, uploads, a restored draft, a
   quote), so one listener keeps the pill honest. */
(function () {
  'use strict';
  var box = document.querySelector('.twitter-reply');
  if (!box) return;
  var ta = box.querySelector('textarea'), btn = box.querySelector('.tb-reply-submit');
  if (!ta || !btn) return;
  var open = function () { box.classList.add('is-open'); };
  var sync = function () {
    var has = ta.value.trim() !== '';
    btn.disabled = !has;
    if (has) open(); // never hide text the member already wrote (a restored draft or a quoted post)
  };
  box.classList.add('is-compact');
  sync();
  ta.addEventListener('input', sync);
  // focus also re-checks: "quote" fills the box and focuses it without an input event, and a browser may bring its own
  // form state back on history navigation
  ta.addEventListener('focus', function () { open(); sync(); });
  window.addEventListener('pageshow', sync);
  box.addEventListener('click', function (e) {
    if (e.target.closest('button,a,input,select,label,textarea')) { open(); return; } // their own handlers take it from here
    open();
    ta.focus();
  });
  // A click anywhere else folds the box back to its one line, so the page under it is readable again without pressing
  // anything. Only an empty box folds: text already written — typed, quoted, restored from a draft, or an uploaded
  // picture the core writes into the box — always keeps the composer open, and so does a click inside it, and so does a
  // reply the core aimed at one post (the "replying to @name" line above the box, which would otherwise be left behind
  // over a folded row).
  var target = box.querySelector('[data-reply-target]');
  document.addEventListener('click', function (e) {
    if (box.contains(e.target) || ta.value.trim() !== '') return;
    if (target && !target.classList.contains('hidden')) return;
    box.classList.remove('is-open');
    if (document.activeElement === ta) ta.blur(); // no invisible focus left behind in the folded line
  });
})();

/* Twitter theme: the second composer — hidden until a post's Reply button opens it under that post, so a comment can be
   answered in place (views/post.php marks every Reply button data-twitter-reply, views/topic.php holds the box). A click
   moves the box under the row it answers, fills reply_to, writes the "Reply to @name" placeholder and focuses the text
   area; Cancel, Escape, or a second click on the same Reply button folds it away. One editor serves the whole page, so a
   topic with many comments still prints a single inline box, and its Reply pill stays off until something is typed.
   Quote is not handled here: the button carries data-quote-post, which the core fills into the page composer above — the
   same box a quote went to before this inline box existed.
   The Cancel button is printed after the editor and moved into its toolbar here: [emoji][image] … [Cancel][Reply]. */
(function () {
  'use strict';
  var box = document.querySelector('[data-twitter-inline-reply]');
  if (!box) return;
  var form = box.querySelector('form');
  var input = box.querySelector('[data-reply-to]');
  var label = box.getAttribute('data-twitter-reply-label') || 'Reply to @%s';
  var toolbar = box.querySelector('.editor-toolbar');
  var cancel = box.querySelector('[data-twitter-inline-cancel]');
  var textarea = form && form.querySelector('textarea');
  var pill = box.querySelector('.tb-reply-submit');
  var placeholder = textarea ? textarea.placeholder : '';
  if (toolbar && cancel) toolbar.appendChild(cancel); // the toolbar closes on Cancel then Reply; assets/theme.css orders them
  var current = null;

  function sync() { if (pill && textarea) pill.disabled = textarea.value.trim() === ''; } // pale until something is written
  function close() {
    if (box.hidden) return;
    box.hidden = true;
    if (current) current.classList.remove('is-answering');
    current = null;
    if (input) input.value = '';
  }

  /* the one way the box appears: under the .tw-row of the article it answers (before that article's own .tw-replies) */
  function open(article, replyTo, username) {
    var row = article.querySelector('.tw-row');
    if (row) row.insertAdjacentElement('afterend', box);
    else article.appendChild(box);
    if (current) current.classList.remove('is-answering');
    current = article;
    article.classList.add('is-answering');
    box.hidden = false;
    if (input) input.value = replyTo || '';
    if (textarea) {
      textarea.placeholder = username ? label.replace('%s', username) : placeholder; // "Reply to @name", over the empty box
      textarea.focus();
    }
    sync();
  }

  /* Quote is the core's job: the button carries data-quote-post and the core fills the page composer with the quotation */
  document.addEventListener('click', function (e) {
    if (!e.target.closest) return;
    if (e.target.closest('[data-twitter-inline-cancel]')) { e.preventDefault(); close(); return; }
    var btn = e.target.closest('[data-twitter-reply]');
    if (btn) {
      var article = btn.closest('article[data-post-id]');
      if (!article) return;
      e.preventDefault();
      if (!box.hidden && current === article) { close(); return; } // the same reply again: fold it away
      open(article, btn.getAttribute('data-twitter-reply'), btn.getAttribute('data-username'));
      return;
    }
    // a link to #reply needs no handler: the page's own reply box carries that id (views/topic.php)
  });

  if (textarea) textarea.addEventListener('input', sync);
  window.addEventListener('pageshow', sync); // a browser may bring its own form state back on history navigation
  sync();

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape' || box.hidden) return;
    close();
  });
})();

/* Twitter theme: the opening post's stamp (plugin.php, twitter_stamp) in the visitor's own zone and language — the server
   printed the site zone, this turns it into "下午7:38 · 2026年11月18日" or "7:38 PM · Nov 18, 2026", as the core's own
   time[data-fmt] localiser does for every other time on the page. No data-fmt on purpose: the core would rewrite the whole
   text with one format, while this line carries a clock and a day. */
(function () {
  'use strict';
  var stamps = document.querySelectorAll('time[data-twitter-stamp]');
  if (!stamps.length || !window.Intl || !Intl.DateTimeFormat) return;
  var loc = (document.documentElement.getAttribute('lang') || 'en') + '-u-ca-gregory';
  var fmt = function (d, o) { try { return new Intl.DateTimeFormat(loc, o).format(d); } catch (e) { return ''; } };
  Array.prototype.forEach.call(stamps, function (el) {
    var d = new Date(el.getAttribute('datetime'));
    if (isNaN(d.getTime())) return;
    var clock = fmt(d, { hour: 'numeric', minute: '2-digit', hour12: true });
    var day = fmt(d, { year: 'numeric', month: 'long', day: 'numeric' });
    if (clock && day) el.textContent = clock + ' · ' + day;
    var full = fmt(d, { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
    if (full) el.title = full;
  });
})();

/* Twitter theme: the phone avatar opens the one account dropdown already rendered in the left rail. The rail itself stays
   hidden, so app.js's normal dropdown handler lifts the menu into document.body to escape that scrolling drawer. This capture
   listener forwards the click to the rail's own toggle, then aligns the floating menu with the visible avatar. No menu markup,
   regions or forms are duplicated, and the desktop account chip keeps its normal behaviour. */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    if (e.button !== 0) return;
    var trigger = e.target.closest ? e.target.closest('[data-twitter-account-toggle]') : null;
    if (!trigger) return;
    var account = document.querySelector('.col-left .twitter-account[data-dropdown]');
    var toggle = account && account.querySelector('.twitter-account-toggle');
    if (!toggle) return;
    e.preventDefault();
    e.stopImmediatePropagation(); // keep the original click from reaching app.js and immediately closing the forwarded one
    toggle.click();
    if (!account.classList.contains('open')) return;
    var menu = account.__fbMenu || account.querySelector('.dropdown-menu');
    if (!menu) return;
    var rect = trigger.getBoundingClientRect();
    var pad = 12, width = menu.offsetWidth;
    var rtl = document.documentElement.getAttribute('dir') === 'rtl';
    var left = rtl ? rect.right - width : rect.left;
    left = Math.max(pad, Math.min(left, window.innerWidth - width - pad));
    menu.style.left = Math.round(left + window.scrollX) + 'px';
    menu.style.top = Math.round(rect.bottom + 6 + window.scrollY) + 'px';
  }, true);
})();

/* Twitter theme: the back chevron at the top of a topic page (views/topic.php, views/post.php) and the one that takes the
   breadcrumb line's place on a category feed (plugin.php, twitter_category_back) return where the member came from, as it does on x.com,
   instead of always opening the address in the link. The browser's history takes it back when there is a page behind this
   one; when the page is the first — a fresh tab, a bookmark, a shared link, no referrer to come from — the address in the
   link is the answer (home, or the category on a later page), so the click falls through to the plain link. Without
   JavaScript that link is all there is. */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return; // new-tab and middle clicks keep the link
    var back = e.target.closest ? e.target.closest('[data-twitter-back]') : null;
    if (!back) return;
    if (document.referrer === '' || window.history.length <= 1) return; // nothing behind this page: the href is the right target
    e.preventDefault();
    window.history.back();
  });
})();

/* Twitter theme: the compose dialog (plugin.php, twitter_compose_modal). Every link to /new-topic — the rail's Post button,
   the phone FAB, the header's plus, a card's "New Topic" — opens the sheet x.com shows instead of loading its page. The
   listener sits on the document and matches the address, so no link needs its own hook and a plugin's own "new topic" link
   opens the same dialog; a middle click, a modified click or "open in a new tab" keeps the plain link, and so does a browser
   without JavaScript (the sheet stays hidden until this script opens it).
   The form inside is the core's own data-ajax form, so app.js posts it, shows a failure as a toast with the sheet still open,
   and follows the redirect to the new topic. The Post pill stays off until the title and the body both have text; every way
   text arrives in the body (typing, the toolbar, emoji, an upload, a restored draft — FB.editor's api.value dispatches input)
   runs through the same event. Closing never throws work away: the editor's draft, the fields and the category stay as they
   were, and a category picked from the address (?category=<id>) fills the select on the way in. */
(function () {
  'use strict';
  var modal = document.querySelector('[data-twitter-post-modal]');
  if (!modal) return;
  var dialog = modal.querySelector('.twitter-post-modal-dialog');
  var form = modal.querySelector('form');
  var name = modal.querySelector('input[name="title"]');
  var body = modal.querySelector('textarea[name="body"]');
  var cat = modal.querySelector('select[name="category_id"]');
  var pill = modal.querySelector('.twitter-post-modal-submit');
  if (!dialog || !form || !name || !body || !pill) return;
  var action;
  try { action = new URL(modal.getAttribute('data-twitter-post-url'), location.href); } catch (x) { return; }
  var trigger = null;

  function sync() {
    pill.disabled = !(name.value.trim() !== '' && body.value.trim() !== '');
  }
  /* the elements a Tab walks through, in document order (hidden ones and disabled buttons left out) */
  function stops() {
    var list = dialog.querySelectorAll('a[href],button:not([disabled]),input:not([type="hidden"]),select,textarea,[tabindex]:not([tabindex="-1"])');
    return Array.prototype.filter.call(list, function (el) { return !el.hidden && el.offsetWidth + el.offsetHeight > 0; });
  }
  function open(from, search) {
    trigger = from || null;
    var picked = /[?&]category=(\d+)/.exec(search || '');
    if (picked && cat) {
      for (var i = 0; i < cat.options.length; i++) if (cat.options[i].value === picked[1]) { cat.selectedIndex = i; break; }
    }
    sync();
    modal.hidden = false;
    document.body.classList.add('twitter-post-open');
    name.focus(); // straight into the first line, as x.com does
  }
  function close() {
    if (modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('twitter-post-open');
    if (trigger && trigger.focus) trigger.focus(); // back to the button that opened it
  }

  /* the address a link points at, compared as a route: with rewrite on it is the path, with rewrite off both are
     index.php?r=<path>, so the same key works on either setup (and a link's ?category= never changes it) */
  function route(u) { var r = u.searchParams.get('r'); return (r || u.pathname).replace(/\/+$/, '') || '/'; }
  document.addEventListener('click', function (e) {
    if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return; // new-tab and middle clicks keep the page
    if (!modal.hidden) return; // already open: "More options" inside it is a plain link to the page
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
    var to;
    try { to = new URL(a.getAttribute('href'), location.href); } catch (x) { return; }
    if (to.origin !== action.origin || route(to) !== route(action)) return;
    e.preventDefault();
    open(a, to.search);
  });
  modal.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('[data-twitter-post-close]')) close(); // the cross and the backdrop
  });
  document.addEventListener('keydown', function (e) {
    if (modal.hidden) return;
    if (e.key === 'Escape') { e.preventDefault(); close(); return; }
    if (e.key !== 'Tab') return;
    var list = stops();
    if (!list.length) return;
    var first = list[0], last = list[list.length - 1], now = document.activeElement;
    if (e.shiftKey && (now === first || !dialog.contains(now))) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && now === last) { e.preventDefault(); first.focus(); }
  });
  name.addEventListener('input', sync);
  body.addEventListener('input', sync);
  form.addEventListener('reset', sync);
  window.addEventListener('pageshow', sync);
  sync();
})();

/* Twitter theme: the reply-thread colour on Settings → Preferences (plugin.php, twitter_settings_field). The field itself is a
   plain <input type="color">, which posts on its own and opens the browser's picker, so the page is complete without this: the
   script only reveals the row of preset swatches (printed hidden, beside the input) and keeps the two in step. A colour that
   is no preset leaves the wheel marked instead, and the wheel opens that same picker, so any colour stays one click away.
   The palette is not repeated here: each swatch carries its own hex in data-twitter-lane, written by the same list of the
   markup (twitter_lane_presets). */
(function () {
  'use strict';
  var row = document.querySelector('[data-twitter-lane-picker]');
  if (!row) return;
  var form = row.closest('form');
  var input = form && form.querySelector('input[type="color"][name="twitter_lane"]');
  if (!input) return; // the swatches and their input travel together; without both there is nothing to wire up
  var swatches = row.querySelectorAll('[data-twitter-lane]');
  var wheel = row.querySelector('[data-twitter-lane-open]');

  function sync() {
    var value = String(input.value || '').toLowerCase(), matched = false;
    Array.prototype.forEach.call(swatches, function (b) {
      var on = b.getAttribute('data-twitter-lane').toLowerCase() === value;
      if (on) matched = true;
      b.classList.toggle('is-on', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
    if (!wheel) return;
    wheel.classList.toggle('is-on', !matched); // a colour of their own: the wheel is the one in use
    wheel.setAttribute('aria-pressed', matched ? 'false' : 'true');
    wheel.style.setProperty('--lane', input.value); // the wheel shows the colour in hand
  }

  Array.prototype.forEach.call(swatches, function (b) {
    b.addEventListener('click', function () {
      input.value = b.getAttribute('data-twitter-lane').toLowerCase(); // an <input type=color> takes #rrggbb only
      input.dispatchEvent(new Event('input', { bubbles: true }));
      sync();
    });
  });
  if (wheel) {
    wheel.addEventListener('click', function () {
      // the click is a user gesture, so the browser opens its own colour dialog for the input beside the swatches
      try { input.click(); } catch (e) { /* no dialog: the input is still there to be used */ }
    });
  }
  input.addEventListener('input', sync);
  input.addEventListener('change', sync);
  row.hidden = false; // wired up: the swatches can be shown
  sync();
})();

/* Twitter theme: a feed row's "Show more" swaps the first lines of the opening post for its full text, in place —
   just the text, not the title, author, action row or replies (plugin.php's twitter_excerpt_api). A second click
   folds it back to the excerpt.
   The full text already carries the pictures the post holds (they are its own markdown), and the row's grid above is
   only the excerpt's copy of them (twitter_topic_list_rows keeps just the pictures the body still mentions), so the
   grid steps aside while a row is open — .is-excerpt-open in assets/theme.css — and comes back on the fold, before
   the excerpt is restored, so the row never shows the same picture twice. */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-read-more]') : null;
    if (!b || b.disabled) return;
    var text = b.closest('.row-excerpt').querySelector('.row-excerpt-text');
    if (!text) return;
    var row = b.closest('article.twitter-post');
    if (b.getAttribute('aria-expanded') === 'true') { // already open: fold it back to the excerpt
      text.innerHTML = b.getAttribute('data-collapsed') || '';
      b.textContent = b.getAttribute('data-more');
      b.setAttribute('aria-expanded', 'false');
      if (row) row.classList.remove('is-excerpt-open');
      return;
    }
    b.disabled = true;
    b.setAttribute('data-collapsed', text.innerHTML);
    b.textContent = b.getAttribute('data-loading');
    FB.request(b.getAttribute('data-read-more')).then(function (r) {
      b.disabled = false;
      if (!r.ok) { b.textContent = b.getAttribute('data-more'); FB.toast(r.error || FB.i18n.failed, 'error'); return; }
      text.innerHTML = r.html;
      b.textContent = b.getAttribute('data-less');
      b.setAttribute('aria-expanded', 'true');
      if (row) row.classList.add('is-excerpt-open');
      document.dispatchEvent(new CustomEvent('fb:content', { detail: { container: text } }));
    });
  });
})();

/* Twitter theme: the composer grows with what is written in it, as x.com's does, so a long post or reply is written in a box
   that is as tall as its text instead of scrolling inside a short one. The height is measured into the custom property that
   assets/theme.css reads (--twitter-editor-h on .editor-body > .editor-input), never into an inline height, so a rule that
   pins a height of its own keeps it: the compact reply line (40px), the inline reply pane (flex: 1) and the fullscreen
   editor (100%) are untouched, and the stylesheet's 70vh cap is where a very long text starts to scroll.
   The box is measured at 0px first: what comes back is the text or the box's own min-height, whichever is taller — a reply
   starts at its 84px, a new topic's composer at its 200px, the compose dialog at its 120px, and no box inherits the taller
   height the rows attribute asks for. Every way text arrives runs through the textarea's input event — typing, the toolbar,
   emoji, an upload, a restored draft (FB.editor's api.value dispatches input on the element) — and a box filled while it was
   hidden (the compose dialog, the inline reply card) is measured when it opens, on focus, or when its editor changes class
   (fullscreen, the preview tab). */
(function () {
  'use strict';
  var boxes = document.querySelectorAll('.editor-body > .editor-input');
  if (!boxes.length) return;
  var pending = [], frame = 0;

  function fit(ta) {
    if (!ta.getClientRects().length) return; // hidden (the compose dialog is closed, the preview tab is on): measure when it shows
    if (ta.style.height !== '') ta.style.height = ''; // a dragged resize handle leaves an inline height that would outrank the measured one
    ta.style.setProperty('--twitter-editor-h', '0px'); // the text's own height, or the box's min-height when the text is shorter
    var h = ta.scrollHeight;
    ta.style.setProperty('--twitter-editor-h', h > 0 ? h + 'px' : 'auto');
  }
  function flush() {
    frame = 0;
    var list = pending;
    pending = [];
    for (var i = 0; i < list.length; i++) fit(list[i]);
  }
  function soon(ta) {
    if (pending.indexOf(ta) > -1) return; // one measurement per frame, however many events arrive
    pending.push(ta);
    if (!frame) frame = requestAnimationFrame(flush);
  }

  Array.prototype.forEach.call(boxes, function (ta) {
    ta.addEventListener('input', function () { soon(ta); });
    ta.addEventListener('focus', function () { soon(ta); }); // a box that was hidden while it was filled arrives here first
    ta.addEventListener('change', function () { soon(ta); });
    fit(ta);
  });

  window.addEventListener('resize', function () { // the same text wraps into more or fewer lines at another width
    Array.prototype.forEach.call(boxes, soon);
  });
  window.addEventListener('pageshow', function () { // a browser may bring its own form state back on history navigation
    Array.prototype.forEach.call(boxes, soon);
  });

  /* the editor's own states — fullscreen on and off, the preview tab, a plugin mode — and the two boxes that open from hidden */
  if (!window.MutationObserver) return;
  var watcher = new MutationObserver(function (list) {
    for (var i = 0; i < list.length; i++) {
      var el = list[i].target;
      var ta = el.classList && el.classList.contains('editor') ? el.querySelector('.editor-body > .editor-input')
        : (el.querySelector ? el.querySelector('.editor-body > .editor-input') : null);
      if (ta) soon(ta);
    }
  });
  Array.prototype.forEach.call(document.querySelectorAll('.editor'), function (ed) {
    watcher.observe(ed, { attributes: true, attributeFilter: ['class'] });
  });
  Array.prototype.forEach.call(document.querySelectorAll('[data-twitter-post-modal], [data-twitter-inline-reply]'), function (el) {
    watcher.observe(el, { attributes: true, attributeFilter: ['hidden'] });
  });
})();

/* Twitter theme: the "Move to…" select in a topic's Manage menu sends its form the moment a section is picked.
   The core template does that with an inline onchange="this.form.submit()", which the site's nonce CSP blocks
   (script-src has no unsafe-inline), so views/topic.php prints data-twitter-move instead and this listener submits
   the form the select belongs to — the same POST the core handles, CSRF field included. */
(function () {
  'use strict';
  document.addEventListener('change', function (e) {
    var sel = e.target.closest ? e.target.closest('select[data-twitter-move]') : null;
    if (sel && sel.value && sel.form) sel.form.submit();
  });
})();

/* Twitter theme: a comment with many answers shows the first three and keeps the rest behind "Show N more replies"
   (plugin.php, twitter_replies_html). The answers are already in the page — the server marks the capped tail with
   data-twitter-fold and prints the button hidden — so this hides that tail and shows the button; a browser without
   JavaScript keeps every answer and no control, which is why the hiding happens here and not in the markup. */
(function () {
  'use strict';
  var buttons = document.querySelectorAll('[data-twitter-more-replies]');
  Array.prototype.forEach.call(buttons, function (btn) {
    var group = btn.parentNode;
    if (!group) return;
    var folded = [];
    for (var i = 0; i < group.children.length; i++) {
      if (group.children[i].hasAttribute && group.children[i].hasAttribute('data-twitter-fold')) folded.push(group.children[i]);
    }
    if (!folded.length) return;
    folded.forEach(function (el) { el.hidden = true; });
    btn.hidden = false;
    btn.addEventListener('click', function () {
      folded.forEach(function (el) { el.hidden = false; });
      if (btn.parentNode) btn.parentNode.removeChild(btn);
    });
  });
})();
