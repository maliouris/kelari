<?php

use App\Livewire\Pages\Calendar\Index as CalendarIndex;
use App\Livewire\Pages\Home\Index as Home;
use App\Livewire\Pages\Product\Create as ProductCreate;
use App\Livewire\Pages\Product\Edit as ProductEdit;
use App\Livewire\Pages\Product\Index as ProductIndex;
use App\Livewire\Pages\Reminder\Index as ReminderIndex;
use App\Livewire\Pages\Storage\Index as StorageIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', Home::class)->name('home');

Route::get('/products', ProductIndex::class)->name('products.index');
Route::get('/products/add', ProductCreate::class)->name('products.create');
Route::get('/products/{product}/edit', ProductEdit::class)->name('products.edit');

Route::get('/calendar', CalendarIndex::class)->name('calendar');
Route::get('/reminders', ReminderIndex::class)->name('reminders');
Route::get('/storage', StorageIndex::class)->name('storage');
