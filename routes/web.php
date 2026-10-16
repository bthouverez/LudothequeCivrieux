<?php

use App\Livewire\Labeling;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

# Auth::login(User::first());

Route::get('/', function () {
    return redirect('/admin');
});

// Public on purpose: used locally at the ludothèque to register barcode labels.
Route::livewire('/etiquetage', Labeling::class)->name('labeling');

Route::get('/test', function () {
    echo Loan::where('returned_at', null)->where('limit_at', '<', now())->get()->map->family->map->name;
});
