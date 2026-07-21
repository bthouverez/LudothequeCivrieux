<?php

use Illuminate\Support\Facades\Route;

\Illuminate\Support\Facades\Auth::login(\App\Models\User::first());

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/test', function () {
   $f = \App\Models\Family::find(3);
//   dd($f, $f->loans);

   $l = \App\Models\Loan::first();
   dd($l, $l->family);
});
