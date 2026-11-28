<?php

use App\Http\Controllers\Enterprise;
use Illuminate\Support\Facades\Route;

Route::get('/erp/{module}/{id}',[Enterprise::class,'card'])->whereIn('module',['projects','customers','suppliers'])->whereNumber('id');
Route::post('/erp/claims/{id}',[Enterprise::class,'claim'])->whereNumber('id');
Route::get('/claim-proof/{id}',[Enterprise::class,'proof'])->whereNumber('id');
Route::get('/erp',fn()=>redirect('/erp/erp-overview'));
Route::get('/erp/{module}',[Enterprise::class,'erp'])->where('module','[a-z][a-z-]*');

