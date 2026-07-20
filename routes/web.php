<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/test', function () {
   $f = \App\Models\Family::find(3);
//   dd($f, $f->loans);

   $l = \App\Models\Loan::first();
   dd($l, $l->family);
});
