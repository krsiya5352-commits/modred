// Open and close comment boxes
function closeBoxes() {
  document.querySelectorAll('.linebox').forEach(function (b) {
    b.hidden = true;
    b.parentElement.classList.remove('open');
  });
  document.querySelectorAll('[data-toggle]').forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
}
// A box for selected words opens just under its line
function place(box, anchor) {
  var para = box.parentElement.getBoundingClientRect();
  var at = anchor.getBoundingClientRect();
  var width = Math.min(360, para.width);
  box.style.setProperty('width', width + 'px');
  box.style.setProperty('top', (at.bottom - para.top + 6) + 'px');
  box.style.setProperty('left', Math.max(0, Math.min(at.left - para.left - 20, para.width - width)) + 'px');
}
function openBox(box, anchor) {
  closeBoxes();
  box.hidden = false;
  box.parentElement.classList.add('open');
  document.querySelectorAll('[data-toggle="' + box.id + '"]').forEach(function (t) { t.setAttribute('aria-expanded', 'true'); });
  if (anchor && box.classList.contains('inline')) place(box, anchor);
}
document.addEventListener('click', function (e) {
  var toggle = e.target.closest('[data-toggle]');
  if (toggle) {
    var box = document.getElementById(toggle.dataset.toggle);
    if (box.hidden) openBox(box, toggle); else closeBoxes();
  } else if (!e.target.closest('.linebox, .selectbtn, .gap') && document.querySelector('.linebox.inline:not([hidden])') && String(window.getSelection()) === '') {
    closeBoxes();
  }
});
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeBoxes(); });
// Turning the phone moves the words, so close the boxes (a keyboard opening only changes the height)
var lastWidth = window.innerWidth;
window.addEventListener('resize', function () {
  if (window.innerWidth !== lastWidth && document.querySelector('.linebox.inline:not([hidden])')) closeBoxes();
  lastWidth = window.innerWidth;
});

// The words of a line with single spaces, and where each letter is
function flat(root) {
  var text = '', map = [], walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    var node = walker.currentNode;
    if (node.parentElement && node.parentElement.closest('.bubble, .mark')) continue;
    for (var i = 0; i < node.data.length; i++) {
      var ch = /\s/.test(node.data[i]) ? ' ' : node.data[i];
      if (ch === ' ' && (text === '' || text[text.length - 1] === ' ')) continue;
      text += ch;
      map.push([node, i]);
    }
  }
  return { text: text, map: map };
}

// A small icon right after the words that have comments
(function () {
  var icon = document.getElementById('markicon');
  if (!icon) return;
  document.querySelectorAll('.para').forEach(function (para) {
    var line = para.querySelector('.line'), words = flat(line), marks = [];
    para.querySelectorAll('.linebox.inline[data-quote]').forEach(function (box) {
      var quote = box.dataset.quote, at = words.text.indexOf(quote);
      for (var n = +box.dataset.nth; n > 0 && at >= 0; n--) {
        var next = words.text.indexOf(quote, at + 1);
        if (next < 0) break;
        at = next;
      }
      if (at < 0) return;
      var end = at + quote.length - 1, letter = /[\p{L}\p{M}\p{N}'’]/u;
      // Never split a word: if the selection stopped inside one, go to its end
      while (letter.test(words.text[end]) && letter.test(words.text[end + 1] || '')) end++;
      marks.push({ box: box, end: end });
    });
    // From the end backwards, so earlier places do not move
    marks.sort(function (a, b) { return b.end - a.end; }).forEach(function (m) {
      var spot = words.map[m.end], mark = document.createElement('button'), count = document.createElement('span');
      mark.type = 'button';
      mark.className = 'mark';
      mark.dataset.toggle = m.box.id;
      mark.setAttribute('aria-expanded', String(!m.box.hidden));
      mark.setAttribute('aria-label', m.box.dataset.count + ' comments on: ' + m.box.dataset.quote);
      mark.appendChild(icon.content.cloneNode(true));
      count.textContent = m.box.dataset.count;
      mark.appendChild(count);
      var range = document.createRange();
      range.setStart(spot[0], spot[1] + 1);
      range.collapse(true);
      range.insertNode(mark);
      if (!m.box.hidden) place(m.box, mark);
    });
  });
})();

// After posting or replying, show that comment
(function () {
  var id = new URLSearchParams(location.search).get('show');
  var found = id && document.getElementById('m-' + id);
  if (found) found.scrollIntoView({ block: 'center' });
})();

// Part list on the reading page
document.querySelectorAll('[data-autosubmit]').forEach(function (select) {
  select.addEventListener('change', function () { select.form.submit(); });
});

// Share: phone share menu, or copy the link
var share = document.querySelector('[data-share]');
if (share) {
  share.addEventListener('click', function () {
    var label = share.querySelector('span');
    if (navigator.share) {
      navigator.share({ title: document.title, url: location.href }).catch(function () {});
    } else if (navigator.clipboard) {
      navigator.clipboard.writeText(location.href).then(function () { label.textContent = 'Link copied'; });
    } else {
      window.prompt('Copy this link', location.href);
    }
  });
}

// Write page: toolbar
var body = document.getElementById('b');
document.querySelectorAll('[data-format]').forEach(function (button) {
  button.addEventListener('click', function () {
    var type = button.dataset.format;
    var start = body.selectionStart, end = body.selectionEnd;
    if (type === 'bold' || type === 'italic') {
      var mark = type === 'bold' ? '**' : '*';
      var chosen = body.value.slice(start, end) || type + ' text';
      body.setRangeText(mark + chosen + mark, start, end, 'end');
    } else {
      var lineStart = body.value.lastIndexOf('\n', start - 1) + 1;
      body.setRangeText(type === 'heading' ? '# ' : '> ', lineStart, lineStart, 'end');
    }
    body.focus();
  });
});

// Write page: show novel fields only for a novel chapter
var type = document.getElementById('ty');
var novelOnly = document.querySelector('[data-novel-only]');
if (type && novelOnly) {
  var novel = document.getElementById('nv');
  var update = function () {
    novelOnly.hidden = type.value !== 'novel';
    document.getElementById('nt').parentElement.hidden = novel.value !== '0';
  };
  type.addEventListener('change', update);
  novel.addEventListener('change', update);
  update();
}

// Reading settings, remembered on this device
(function () {
  var controls = document.querySelectorAll('[data-setting]');
  if (!controls.length) return;
  var fonts = { fraunces: 'Fraunces,serif', lora: 'Lora,serif', merri: 'Merriweather,serif', georgia: 'Georgia,serif',
    inter: 'Inter,sans-serif', verdana: 'Verdana,sans-serif', mono: '"Courier New",monospace' };
  var defaults = { font: 'fraunces', size: '19', line: '1.7', width: '760px', theme: 'light', align: 'left' };
  var saved = {};
  try { saved = JSON.parse(localStorage.getItem('modred-reading')) || {}; } catch (e) {}
  var now = Object.assign({}, defaults, saved);
  function apply() {
    var s = document.body.style;
    s.setProperty('--rfont', fonts[now.font] || fonts.fraunces);
    s.setProperty('--rsize', (parseInt(now.size, 10) || 19) + 'px');
    s.setProperty('--rline', now.line);
    s.setProperty('--rwidth', now.width);
    s.setProperty('--ralign', now.align);
    document.body.classList.remove('theme-sepia', 'theme-dark');
    if (now.theme !== 'light') document.body.classList.add('theme-' + now.theme);
  }
  function fill() { controls.forEach(function (c) { c.value = now[c.dataset.setting]; }); }
  function save() { try { localStorage.setItem('modred-reading', JSON.stringify(now)); } catch (e) {} }
  controls.forEach(function (c) {
    c.addEventListener('input', function () { now[c.dataset.setting] = c.value; apply(); save(); });
  });
  document.querySelector('[data-reset]').addEventListener('click', function () {
    now = Object.assign({}, defaults); fill(); apply(); save();
  });
  fill(); apply();
})();

// Comment on any selected words
(function () {
  var button = document.querySelector('[data-select-comment]');
  if (!button) return;
  var picked = null;
  function lineOf(node) {
    var el = node.nodeType === 1 ? node : node.parentElement;
    return el && el.closest('.line');
  }
  document.addEventListener('selectionchange', function () {
    var sel = window.getSelection();
    picked = null;
    if (sel.rangeCount && !sel.isCollapsed) {
      var range = sel.getRangeAt(0);
      var line = lineOf(range.startContainer);
      if (line) {
        var part = range.cloneRange();
        // A selection that runs past this paragraph is cut at its end.
        if (lineOf(range.endContainer) !== line) part.setEnd(line, line.childNodes.length);
        var text = flat(part.cloneContents()).text.trim().slice(0, 300).trim();
        if (text) {
          // Which copy of these words is it, if they appear more than once?
          var before = document.createRange();
          before.selectNodeContents(line);
          before.setEnd(part.startContainer, part.startOffset);
          var start = flat(before.cloneContents()).text.length;
          var all = flat(line).text, nth = 0;
          for (var at = all.indexOf(text); at >= 0 && at < start; at = all.indexOf(text, at + 1)) nth++;
          var rects = part.getClientRects();
          picked = { para: line.parentElement, text: text, nth: nth, end: rects.length ? rects[rects.length - 1] : null };
        }
      }
    }
    button.hidden = !picked;
  });
  function fill(form, what) {
    form.elements.quote.value = what.text;
    form.elements.nth.value = what.nth;
    form.querySelector('.picked').hidden = false;
    form.querySelector('.picked em').textContent = what.text;
    window.getSelection().removeAllRanges();
    button.hidden = true;
    form.elements.text.focus({ preventScroll: true });
  }
  // Selected words can also be placed between two paragraphs
  document.querySelectorAll('.gapbtn').forEach(function (gapButton) {
    var gap = gapButton.parentElement, held = null;
    gapButton.addEventListener('pointerdown', function (e) { held = picked; if (picked) e.preventDefault(); });
    gapButton.addEventListener('click', function () {
      var form = gap.querySelector('form.newcomment'), what = held || picked;
      held = null;
      if (!form || !what || (what.para !== gap.previousElementSibling && what.para !== gap.nextElementSibling)) return;
      setTimeout(function () { fill(form, what); });
    });
  });
  // Keep the selection while the button is pressed
  button.addEventListener('pointerdown', function (e) { e.preventDefault(); });
  button.addEventListener('click', function () {
    if ('login' in button.dataset) { location.href = 'login.php'; return; }
    if (!picked) return;
    var what = picked, box = what.para.querySelector('.linebox[data-new]');
    openBox(box);
    if (what.end) place(box, { getBoundingClientRect: function () { return what.end; } });
    fill(box.querySelector('form'), what);
  });
  document.querySelectorAll('[data-unpick]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.closest('form').elements.quote.value = '';
      b.parentElement.hidden = true;
    });
  });
})();

// Stop a double click from sending the same form twice
document.addEventListener('submit', function (e) {
  var form = e.target;
  if (form.dataset.sent) { e.preventDefault(); return; }
  form.dataset.sent = '1';
});
window.addEventListener('pageshow', function () {
  document.querySelectorAll('form[data-sent]').forEach(function (f) { delete f.dataset.sent; });
});

// Write page: word count, and a warning before unsaved writing is lost
(function () {
  var text = document.getElementById('b');
  if (!text) return;
  var form = text.closest('form');
  var out = document.querySelector('[data-wordcount]');
  var dirty = !!document.querySelector('.error');
  function count() {
    var n = text.value.split(/\s+/).filter(function (w) { return /[^#>*]/.test(w); }).length;
    out.textContent = n + (n === 1 ? ' word' : ' words');
  }
  text.addEventListener('input', count);
  document.querySelectorAll('[data-format]').forEach(function (b) {
    b.addEventListener('click', function () { dirty = true; count(); });
  });
  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ''; }
  });
  count();
})();

// Make large covers and photos smaller before they are uploaded
document.querySelectorAll('input[type=file][name=cover], input[type=file][name=photo]').forEach(function (input) {
  input.addEventListener('change', function () {
    var file = input.files[0];
    if (!file || !/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap) {
      if (file && 'sendOnPick' in input.dataset) input.form.requestSubmit(); // the server explains what is wrong
      return;
    }
    var max = input.name === 'cover' ? 900 : 500;
    var submit = input.form.querySelectorAll('button:not([type=button])');
    function ready(on) {
      submit.forEach(function (b) { b.disabled = !on; });
      if (on && 'sendOnPick' in input.dataset) input.form.requestSubmit();
    }
    ready(false);
    createImageBitmap(file).then(function (image) {
      var scale = Math.min(1, max / Math.max(image.width, image.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(image.width * scale);
      canvas.height = Math.round(image.height * scale);
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
      canvas.toBlob(function (blob) {
        if (blob) {
          var list = new DataTransfer();
          list.items.add(new File([blob], 'image.jpg', { type: 'image/jpeg' }));
          input.files = list.files;
        }
        ready(true);
      }, 'image/jpeg', 0.85);
    }).catch(function () { ready(true); });
  });
});
