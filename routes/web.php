<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\WorkController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('work', [WorkController::class, 'index'])->name('work.index');
Route::get('work/{work}', [WorkController::class, 'show'])->name('work.show');
Route::get('blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('blog/{post}', [BlogController::class, 'show'])->name('blog.show');
Route::view('about', 'about')->name('about');
Route::view('web-designer-in-awka', 'web-designer-awka')->name('awka');
Route::view('book-a-call', 'book-a-call')->name('consultation');
Route::view('privacy', 'privacy')->name('privacy');
Route::get('newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('ads.txt', [SitemapController::class, 'ads'])->name('ads');
Route::post('visit', VisitController::class)->middleware('throttle:60,1')->name('visit');

require __DIR__.'/admin.php';
require __DIR__.'/portal.php';
require __DIR__.'/settings.php';
