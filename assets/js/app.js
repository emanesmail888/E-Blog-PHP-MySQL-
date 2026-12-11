/* E-Blog — small progressive enhancements. The site works without JavaScript. */
(function () {
    'use strict';

    var root = document.documentElement;

    // ---- Light / dark theme ------------------------------------------------
    document.querySelectorAll('.theme-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            var next = root.dataset.theme === 'dark' ? 'light' : 'dark';
            root.dataset.theme = next;
            try { localStorage.setItem('theme', next); } catch (e) { /* private mode */ }
        });
    });

    // ---- Mobile menus ------------------------------------------------------
    function wireToggle(buttonSelector) {
        var button = document.querySelector(buttonSelector);
        if (!button) { return; }
        var target = document.getElementById(button.getAttribute('aria-controls'));
        if (!target) { return; }
        button.addEventListener('click', function (event) {
            event.stopPropagation();
            var open = target.classList.toggle('is-open');
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function (event) {
            if (!target.contains(event.target)) {
                target.classList.remove('is-open');
                button.setAttribute('aria-expanded', 'false');
            }
        });
    }
    wireToggle('.nav-toggle');
    wireToggle('.admin-toggle');

    // Close the account dropdown when clicking elsewhere or pressing Escape.
    var userMenu = document.querySelector('.user-menu');
    if (userMenu) {
        document.addEventListener('click', function (event) {
            if (!userMenu.contains(event.target)) { userMenu.removeAttribute('open'); }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') { userMenu.removeAttribute('open'); }
        });
    }

    // ---- Ask before destructive actions -----------------------------------
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) { event.preventDefault(); }
        });
    });

    // ---- Copy link ---------------------------------------------------------
    document.querySelectorAll('[data-copy]').forEach(function (button) {
        button.addEventListener('click', function () {
            var label = button.querySelector('span');
            var original = label.textContent;
            var done = function () {
                label.textContent = button.dataset.copied;
                setTimeout(function () { label.textContent = original; }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(button.dataset.copy).then(done, function () {});
            } else {
                var field = document.createElement('input');
                field.value = button.dataset.copy;
                document.body.appendChild(field);
                field.select();
                try { document.execCommand('copy'); done(); } catch (e) { /* ignore */ }
                field.remove();
            }
        });
    });

    // ---- Star rating: light up the stars under the pointer ----------------
    document.querySelectorAll('.rate-stars').forEach(function (group) {
        var buttons = Array.prototype.slice.call(group.querySelectorAll('button'));
        var paint = function (upTo) {
            buttons.forEach(function (b, i) { b.classList.toggle('is-hover', i < upTo); });
        };
        buttons.forEach(function (button, index) {
            button.addEventListener('mouseenter', function () { paint(index + 1); });
            button.addEventListener('focus', function () { paint(index + 1); });
        });
        group.addEventListener('mouseleave', function () { paint(0); });
    });

    // ---- Preview the chosen cover image -----------------------------------
    document.querySelectorAll('img[data-preview-for]').forEach(function (preview) {
        var input = document.getElementById(preview.dataset.previewFor);
        if (!input) { return; }
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (file && file.type.indexOf('image/') === 0) {
                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
            }
        });
    });

    // ---- Lightweight rich-text editor --------------------------------------
    // Enhances <textarea data-editor>. The server cleans the HTML again
    // (clean_html in app/security.php), so this is only a convenience.
    document.querySelectorAll('textarea[data-editor]').forEach(function (textarea) {
        var labels = {};
        try { labels = JSON.parse(textarea.dataset.labels || '{}'); } catch (e) { /* defaults */ }

        var wrap = document.createElement('div');
        var bar = document.createElement('div');
        var area = document.createElement('div');
        wrap.className = 'rte';
        bar.className = 'rte-bar';
        area.className = 'rte-area';
        area.contentEditable = 'true';
        area.setAttribute('role', 'textbox');
        area.setAttribute('aria-multiline', 'true');
        var fieldLabel = document.querySelector('label[for="' + textarea.id + '"]');
        if (fieldLabel) { area.setAttribute('aria-label', fieldLabel.textContent.trim()); }
        area.innerHTML = textarea.value;

        var currentBlock = function () {
            var node = window.getSelection().anchorNode;
            while (node && node !== area) {
                if (node.nodeType === 1 && /^(P|H2|H3|BLOCKQUOTE|LI|DIV)$/.test(node.tagName)) { return node.tagName; }
                node = node.parentNode;
            }
            return '';
        };
        var block = function (tag) {
            // Clicking the same block type twice turns it back into a paragraph.
            document.execCommand('formatBlock', false, currentBlock() === tag.toUpperCase() ? 'p' : tag);
        };

        var tools = [
            ['bold', 'B', function () { document.execCommand('bold'); }],
            ['italic', 'I', function () { document.execCommand('italic'); }],
            ['h2', 'H2', function () { block('h2'); }],
            ['h3', 'H3', function () { block('h3'); }],
            ['ul', '•', function () { document.execCommand('insertUnorderedList'); }],
            ['ol', '1.', function () { document.execCommand('insertOrderedList'); }],
            ['quote', '❝', function () { block('blockquote'); }],
            ['link', '🔗', function () {
                var href = window.prompt(labels.linkPrompt || 'URL', 'https://');
                if (href && /^(https?:\/\/|mailto:)/i.test(href)) { document.execCommand('createLink', false, href); }
            }],
            ['clear', '⌫', function () { document.execCommand('removeFormat'); document.execCommand('formatBlock', false, 'p'); }]
        ];
        tools.forEach(function (tool) {
            var button = document.createElement('button');
            button.type = 'button';
            button.textContent = tool[1];
            button.title = labels[tool[0]] || tool[0];
            button.setAttribute('aria-label', button.title);
            if (tool[0] === 'italic') { button.style.fontStyle = 'italic'; }
            // mousedown keeps the text selection; click runs the command.
            button.addEventListener('mousedown', function (event) { event.preventDefault(); });
            button.addEventListener('click', function () { area.focus(); tool[2](); sync(); });
            bar.appendChild(button);
        });

        function sync() { textarea.value = area.innerHTML; }

        area.addEventListener('input', sync);
        area.addEventListener('focus', function () {
            try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) { /* older browsers */ }
        });
        // Paste as plain text so formatting from Word or other sites is not carried over.
        area.addEventListener('paste', function (event) {
            event.preventDefault();
            var text = (event.clipboardData || window.clipboardData).getData('text/plain');
            document.execCommand('insertText', false, text);
        });

        wrap.appendChild(bar);
        wrap.appendChild(area);
        textarea.parentNode.insertBefore(wrap, textarea);
        textarea.hidden = true;
        if (textarea.form) { textarea.form.addEventListener('submit', sync); }
    });
})();
