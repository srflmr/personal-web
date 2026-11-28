// Colours code blocks in articles with highlight.js. highlight.js reads the text of each
// block (not HTML) and adds hljs-* classes; the colours are in style.css.
(function () {
    if (!window.hljs) {
        return;
    }

    // Blocks marked "text" are plain text.
    hljs.registerAliases(['text'], { languageName: 'plaintext' });

    // Also used by the article editor to colour its preview.
    window.highlightCode = function (root) {
        root.querySelectorAll('pre code:not(.hljs)').forEach(function (block) {
            hljs.highlightElement(block);
        });
    };

    window.highlightCode(document);
})();
