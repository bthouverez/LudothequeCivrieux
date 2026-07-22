<?php

use App\Models\Loan;
use Illuminate\Support\Facades\Route;

\Illuminate\Support\Facades\Auth::login(\App\Models\User::first());

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/test', function () {
    echo Loan::where('returned_at', null)->where('limit_at', '<', now())->get()->map->family->map->name;
});
