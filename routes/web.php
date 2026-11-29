<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogCommentController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Manage;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [HomeController::class, 'about'])->name('about');
Route::get('/contact', [HomeController::class, 'contact'])->name('contact');

Route::group(['prefix' => 'portfolio', 'controller' => PortfolioController::class], function () {
    Route::get('/', 'index')->name('portfolio.index');
    Route::get('/{slug}', 'show')->where('slug', '[a-z0-9-]{1,170}')->name('portfolio.show');
});

Route::group(['prefix' => 'blog', 'controller' => BlogController::class], function () {
    Route::get('/', 'index')->name('blog.index');
    Route::get('/{slug}', 'show')->where('slug', '[a-z0-9-]{1,170}')->name('blog.show');
});

// Public comment form; comments wait for approval before they are shown.
Route::post('/blog/{slug}/comments', [BlogCommentController::class, 'store'])
    ->where('slug', '[a-z0-9-]{1,170}')
    ->middleware('throttle:comments')
    ->name('blog.comments.store');

// Sign-in pages are never stored by the browser or shared caches.
Route::middleware(['guest', 'cache.headers:no_store;private'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Content management: signed in (auth), signed out everywhere after a password change
// (auth.session), and allowed to manage content (can:manage-content, admins only).
Route::group([
    'prefix' => 'manage',
    'as' => 'manage.',
    'middleware' => ['auth', 'auth.session', 'can:manage-content', 'cache.headers:no_store;private'],
], function () {
    Route::redirect('/', '/manage/portfolios')->name('index');

    // {id} only accepts digits, so other values never reach the database query.
    Route::group(['prefix' => 'portfolios', 'as' => 'portfolios.', 'controller' => Manage\PortfolioController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::patch('/{id}/restore', 'restore')->whereNumber('id')->name('restore');
        Route::delete('/{id}/force', 'forceDestroy')->whereNumber('id')->name('force-destroy');
    });

    Route::group(['prefix' => 'blogs', 'as' => 'blogs.', 'controller' => Manage\BlogController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        // Editor preview: called while typing, so it has its own limit of 60 requests per minute.
        Route::post('/preview', 'preview')->middleware('throttle:60,1')->name('preview');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::patch('/{id}/restore', 'restore')->whereNumber('id')->name('restore');
        Route::delete('/{id}/force', 'forceDestroy')->whereNumber('id')->name('force-destroy');
    });

    // Technologies and categories: one list page each, with add, rename, and delete.
    Route::group(['prefix' => 'technologies', 'as' => 'technologies.', 'controller' => Manage\TechnologyController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });

    Route::group(['prefix' => 'categories', 'as' => 'categories.', 'controller' => Manage\CategoryController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });

    Route::group(['prefix' => 'comments', 'as' => 'comments.', 'controller' => Manage\CommentController::class], function () {
        Route::get('/', 'index')->name('index');
        Route::patch('/{id}/approve', 'approve')->whereNumber('id')->name('approve');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::patch('/{id}/restore', 'restore')->whereNumber('id')->name('restore');
        Route::delete('/{id}/force', 'forceDestroy')->whereNumber('id')->name('force-destroy');
    });
});
