// Open and close the comments of a line
document.querySelectorAll('[data-toggle]').forEach(function (button) {
  button.addEventListener('click', function () {
    var box = document.getElementById(button.dataset.toggle);
    var open = box.hidden;
    document.querySelectorAll('.linebox').forEach(function (b) {
      b.hidden = true;
      b.parentElement.classList.remove('open');
      b.parentElement.querySelector('[data-toggle]').setAttribute('aria-expanded', 'false');
    });
    box.hidden = !open;
    box.parentElement.classList.toggle('open', open);
    button.setAttribute('aria-expanded', String(open));
  });
});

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
        var copy = part.cloneContents();
        copy.querySelectorAll('.bubble').forEach(function (b) { b.remove(); });
        var text = copy.textContent.replace(/\s+/g, ' ').trim().slice(0, 300);
        if (text) picked = { para: line.parentElement, text: text };
      }
    }
    button.hidden = !picked;
  });
  // Selected words can also be placed between two paragraphs
  document.querySelectorAll('.gapbtn').forEach(function (gapButton) {
    var gap = gapButton.parentElement;
    gapButton.addEventListener('pointerdown', function (e) { if (picked) e.preventDefault(); });
    gapButton.addEventListener('click', function () {
      var form = gap.querySelector('form');
      if (!form || !picked || (picked.para !== gap.previousElementSibling && picked.para !== gap.nextElementSibling)) return;
      form.quote.value = picked.text;
      form.querySelector('.picked').hidden = false;
      form.querySelector('.picked em').textContent = picked.text;
      window.getSelection().removeAllRanges();
      button.hidden = true;
      form.text.focus();
    });
  });
  // Keep the selection while the button is pressed
  button.addEventListener('pointerdown', function (e) { e.preventDefault(); });
  button.addEventListener('click', function () {
    if ('login' in button.dataset) { location.href = 'login.php'; return; }
    if (!picked) return;
    var para = picked.para, text = picked.text;
    var bubble = para.querySelector('.bubble');
    if (bubble.getAttribute('aria-expanded') !== 'true') bubble.click();
    var form = para.querySelector('form');
    form.quote.value = text;
    form.querySelector('.picked').hidden = false;
    form.querySelector('.picked em').textContent = text;
    window.getSelection().removeAllRanges();
    button.hidden = true;
    form.text.focus();
  });
  document.querySelectorAll('[data-unpick]').forEach(function (b) {
    b.addEventListener('click', function () {
      b.closest('form').quote.value = '';
      b.parentElement.hidden = true;
    });
  });
})();

// Mark the words that have comments
(function () {
  if (!window.CSS || !CSS.highlights) return;
  var ranges = [];
  document.querySelectorAll('.para').forEach(function (para) {
    var line = para.querySelector('.line'), nodes = [], full = '';
    var walker = document.createTreeWalker(line, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) {
      var node = walker.currentNode;
      if (node.parentElement.closest('.bubble')) continue;
      nodes.push({ node: node, start: full.length });
      full += node.data.replace(/\s/g, ' ');
    }
    function point(at) {
      for (var i = nodes.length - 1; i >= 0; i--) if (nodes[i].start <= at) return [nodes[i].node, at - nodes[i].start];
    }
    var quotes = Array.from(para.querySelectorAll('.linebox > div > .quoted'));
    [para.previousElementSibling, para.nextElementSibling].forEach(function (near) {
      if (near && near.classList.contains('gap')) quotes = quotes.concat(Array.from(near.querySelectorAll('.linebox > div > .quoted')));
    });
    quotes.forEach(function (q) {
      var at = full.indexOf(q.textContent);
      if (at < 0) return;
      var r = new Range();
      r.setStart.apply(r, point(at));
      r.setEnd.apply(r, point(at + q.textContent.length));
      ranges.push(r);
    });
  });
  CSS.highlights.set('commented', new Highlight(...ranges));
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
      if (scale === 1 && file.size < 500000) { ready(true); return; }
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(image.width * scale);
      canvas.height = Math.round(image.height * scale);
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#fff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
      canvas.toBlob(function (blob) {
        if (blob && blob.size < file.size) {
          var list = new DataTransfer();
          list.items.add(new File([blob], 'image.jpg', { type: 'image/jpeg' }));
          input.files = list.files;
        }
        ready(true);
      }, 'image/jpeg', 0.85);
    }).catch(function () { ready(true); });
  });
});
