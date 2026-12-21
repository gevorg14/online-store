<?php
use App\Http\Controllers\ShopController;
use App\Services\ProductPhotos;
use Illuminate\Support\Facades\Route;
Route::get('/',[ShopController::class,'index'])->name('home');
Route::get('/products/{product}',[ShopController::class,'product']);
Route::get('/media/{name}',fn(string $name,ProductPhotos $photos)=>$photos->response($name));
Route::get('/cart',[ShopController::class,'basket'])->block();
Route::post('/cart/add',[ShopController::class,'add'])->block();
Route::post('/cart/update',[ShopController::class,'update'])->block();
Route::post('/cart/remove',[ShopController::class,'remove'])->block();
