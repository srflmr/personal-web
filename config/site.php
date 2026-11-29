<?php

return [

    'name' => 'Isrofil Amar',

    'role' => 'Cyber Threat Detection Engineer',

    'company' => 'PT Korelasi Persada Indonesia',

    'tagline' => "Every log tells a story. I read between the lines. Detection engineering isn't just my job; it's how I protect what matters.",

    'email' => 'isrofil.amar@gmail.com',

    // 'route' holds a route name, resolved with route() in the views.
    'navigation' => [
        ['label' => 'Home', 'route' => 'home'],
        ['label' => 'About', 'route' => 'about'],
        ['label' => 'Portfolio', 'route' => 'portfolio.index'],
        ['label' => 'Blog', 'route' => 'blog.index'],
        ['label' => 'Contact', 'route' => 'contact'],
    ],

    // Admin sidebar, grouped by section. 'active' lists the route names that highlight the item.
    // Each admin page adds its item here when it is added.
    'admin_navigation' => [
        'Portfolio' => [
            ['label' => 'Projects', 'icon' => 'grid-1x2', 'route' => 'manage.portfolios.index', 'active' => ['manage.portfolios.index', 'manage.portfolios.edit']],
            ['label' => 'New project', 'icon' => 'plus-square', 'route' => 'manage.portfolios.create', 'active' => ['manage.portfolios.create']],
            ['label' => 'Technologies', 'icon' => 'cpu', 'route' => 'manage.technologies.index', 'active' => ['manage.technologies.index']],
        ],
        'Blog' => [
            ['label' => 'Articles', 'icon' => 'journal-text', 'route' => 'manage.blogs.index', 'active' => ['manage.blogs.index', 'manage.blogs.edit']],
            ['label' => 'Write article', 'icon' => 'pencil-square', 'route' => 'manage.blogs.create', 'active' => ['manage.blogs.create']],
            ['label' => 'Categories', 'icon' => 'tags', 'route' => 'manage.categories.index', 'active' => ['manage.categories.index']],
            // 'count' names a number the sidebar shows next to the item (see AppServiceProvider).
            ['label' => 'Comments', 'icon' => 'chat-left-text', 'route' => 'manage.comments.index', 'active' => ['manage.comments.index'], 'count' => 'pending_comments'],
        ],
    ],

    // 'icon' is a Bootstrap Icons name without the "bi-" prefix.
    'social' => [
        [
            'label' => 'LinkedIn',
            'url' => 'https://linkedin.com/in/isrofilamar',
            'icon' => 'linkedin',
            'handle' => 'linkedin.com/in/isrofilamar',
        ],
        [
            'label' => 'GitHub',
            'url' => 'https://github.com/srflmr',
            'icon' => 'github',
            'handle' => 'github.com/srflmr',
        ],
        [
            'label' => 'Credly',
            'url' => 'https://credly.com/users/isrofilamar',
            'icon' => 'patch-check',
            'handle' => 'credly.com/users/isrofilamar',
        ],
    ],

];
