<?php

require base_path('erp/routes.php');
use App\Http\Controllers\People;
use App\Http\Controllers\Workspace;
use Illuminate\Support\Facades\Route;

Route::redirect('/','/hr');
Route::get('/profile',[Workspace::class,'account']);
Route::post('/profile',[Workspace::class,'updateAccount']);
Route::get('/information',[Workspace::class,'information']);
Route::get('/hr',[Workspace::class,'dashboard']);
Route::view('/login','login')->name('login');
Route::post('/login',[Workspace::class,'login']);
Route::post('/logout',[Workspace::class,'logout']);
Route::get('/photo/{id}',[Workspace::class,'photo'])->whereNumber('id');
Route::get('/hr/reimbursements',[People::class,'reimbursements']);
Route::get('/hr/reimbursement-payments',fn(\Illuminate\Http\Request $r)=>app(People::class)->reimbursements($r,'reimbursement-payments'));
Route::get('/hr/reimbursements/{id}',[People::class,'reimbursement'])->whereNumber('id');
Route::post('/hr/reimbursements/{id}/decision',[People::class,'decide'])->whereNumber('id');
Route::post('/hr/reimbursements/{id}/payment/{action}',[People::class,'payment'])->whereNumber('id')->whereIn('action',['start','complete']);
Route::get('/reimbursement-file/{id}/{attachment}',[People::class,'file'])->whereNumber(['id','attachment']);
Route::get('/reimbursement-proof/{id}',[People::class,'proof'])->whereNumber('id');
Route::get('/hr/organization',[People::class,'organization']);
Route::get('/org/{part}/{id?}',[People::class,'chart'])->whereIn('part',['tree','search','node'])->whereNumber('id');
Route::post('/hr/organization/{id}',[People::class,'place'])->whereNumber('id');
Route::get('/notifications',[People::class,'notifications']);
Route::post('/notifications/read/{id?}',[People::class,'read'])->whereNumber('id');
Route::get('/hr/{module}',[Workspace::class,'index'])->whereIn('module',array_keys(config('workspace.modules')));
Route::post('/hr/{module}/{id?}',[Workspace::class,'save'])->whereIn('module',array_keys(config('workspace.modules')))->whereNumber('id');
Route::pattern('module','[a-z][a-z-]*');
Route::get('/hr/{module}/output/{action}',[App\Http\Controllers\Enterprise::class,'output'])->whereIn('action',['export','print']);
Route::post('/hr/{module}/{id}/delete',[App\Http\Controllers\Enterprise::class,'remove'])->whereNumber('id');
Route::get('/hr/{section}',[App\Http\Controllers\Enterprise::class,'page'])->where('section','(?!(?:employees|attendance|leave|shifts|payroll|recruitment|performance)$)[a-z][a-z-]*');
Route::post('/manage/{module}/{id?}',[App\Http\Controllers\Enterprise::class,'write'])->whereNumber('id');
