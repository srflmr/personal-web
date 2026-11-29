// Markdown editor for the article form: EasyMDE with Bootstrap Icons and a character counter.
// The preview is made by the server (POST /manage/blogs/preview) with the same function as the
// public article page, so it shows exactly what visitors will see. Without this script, the
// plain textarea still works.
(function () {
    var textarea = document.getElementById('content');

    if (!textarea || !window.EasyMDE) {
        return;
    }

    var limit = Number(textarea.getAttribute('maxlength')) || 50000;
    var previewUrl = textarea.getAttribute('data-preview-url');
    var token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    var unavailable = 'The preview is not available right now. Your text is not affected.';
    var messages = {
        401: 'You are signed out. Copy your text, then reload the page and sign in again.',
        419: 'Your session has expired. Copy your text, then reload the page and sign in again.',
        422: 'The text is too long to preview (more than 50,000 characters).',
        429: 'Too many previews in one minute. The preview updates again shortly.',
    };
    var editor;
    var timer = null;
    var latest = 0;

    // Characters as the server counts them (an emoji is one character, not two).
    function countCharacters() {
        return Array.from(editor ? editor.value() : textarea.value).length;
    }

    function showCount(element) {
        var count = countCharacters();
        element.textContent = count.toLocaleString('en-US') + ' / ' + limit.toLocaleString('en-US') + ' characters';
        element.classList.toggle('text-danger', count > limit);
    }

    // Messages are added as text, never as HTML.
    function showMessage(preview, text) {
        var paragraph = document.createElement('p');
        paragraph.className = 'text-body-secondary';
        paragraph.textContent = text;
        preview.replaceChildren(paragraph);
    }

    function requestPreview(text, preview) {
        var number = ++latest;

        fetch(previewUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({ content: text }),
        }).then(function (response) {
            if (!response.ok) {
                throw response.status;
            }

            return response.json();
        }).then(function (data) {
            // A newer request has been sent; its answer will replace this one.
            if (number !== latest) {
                return;
            }

            // HTML from the server, where raw HTML and unsafe links are already removed. It goes into
            // an .article-body element, so it has the same width and styles as the public article,
            // while the preview box itself fills the editor area.
            var article = document.createElement('div');
            article.className = 'article-body';
            article.innerHTML = data.html;
            preview.replaceChildren(article);
            preview.renderedText = text;

            if (window.highlightCode) {
                window.highlightCode(preview);
            }
        }).catch(function (status) {
            if (number === latest) {
                showMessage(preview, messages[status] || unavailable);
            }
        });
    }

    editor = new EasyMDE({
        element: textarea,
        autoDownloadFontAwesome: false,
        spellChecker: false,
        forceSync: true,
        minHeight: '18rem',
        status: ['lines', 'words', {
            className: 'chars',
            defaultValue: showCount,
            onUpdate: showCount,
        }],
        toolbar: [
            { name: 'heading-2', action: EasyMDE.toggleHeading2, className: 'bi bi-type-h2', title: 'Heading' },
            { name: 'bold', action: EasyMDE.toggleBold, className: 'bi bi-type-bold', title: 'Bold' },
            { name: 'italic', action: EasyMDE.toggleItalic, className: 'bi bi-type-italic', title: 'Italic' },
            '|',
            { name: 'unordered-list', action: EasyMDE.toggleUnorderedList, className: 'bi bi-list-ul', title: 'Bulleted list' },
            { name: 'ordered-list', action: EasyMDE.toggleOrderedList, className: 'bi bi-list-ol', title: 'Numbered list' },
            { name: 'quote', action: EasyMDE.toggleBlockquote, className: 'bi bi-quote', title: 'Quote' },
            { name: 'code', action: EasyMDE.toggleCodeBlock, className: 'bi bi-code-slash', title: 'Code block' },
            { name: 'link', action: EasyMDE.drawLink, className: 'bi bi-link-45deg', title: 'Link' },
            '|',
            { name: 'preview', action: EasyMDE.togglePreview, className: 'bi bi-eye', title: 'Preview', noDisable: true },
            { name: 'side-by-side', action: EasyMDE.toggleSideBySide, className: 'bi bi-layout-split', title: 'Side by side', noDisable: true },
            { name: 'fullscreen', action: EasyMDE.toggleFullScreen, className: 'bi bi-arrows-fullscreen', title: 'Full screen', noDisable: true },
        ],
        previewClass: ['editor-preview'],
        // EasyMDE calls this on every change while a preview is open. The last preview stays
        // visible until the server answers; side by side waits until typing has stopped for 1 second.
        previewRender: function (text, preview) {
            if (preview.renderedText !== text) {
                clearTimeout(timer);
                timer = setTimeout(function () {
                    requestPreview(text, preview);
                }, editor && editor.isSideBySideActive() ? 1000 : 0);
            }

            return preview.innerHTML || '<p class="text-body-secondary">Loading preview…</p>';
        },
    });

    // The error summary links to #content, but the textarea is hidden by the editor: focus the editor instead.
    document.querySelectorAll('a[href="#content"]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            editor.codemirror.getWrapperElement().scrollIntoView({ block: 'center' });
            editor.codemirror.focus();
        });
    });
})();
