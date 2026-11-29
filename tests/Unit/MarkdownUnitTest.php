<?php

use App\Models\Blog;

it('strips raw HTML from Markdown', function () {
    expect(Blog::renderMarkdown("Text\n\n<script>alert(1)</script>\n\n<img src=x onerror=alert(2)>"))
        ->not->toContain('<script>')
        ->not->toContain('onerror');
});

it('drops javascript links from Markdown', function () {
    expect(Blog::renderMarkdown('[click](javascript:alert(1))'))
        ->not->toContain('javascript:');
});

it('keeps normal Markdown formatting', function () {
    expect(Blog::renderMarkdown('**bold** and `code`'))
        ->toBe("<p><strong>bold</strong> and <code>code</code></p>\n");
});
