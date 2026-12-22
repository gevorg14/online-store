<?php
use App\Http\Controllers\{AdminController, AuthController, OrderController, ShopController};
use App\Services\ProductPhotos;
use Illuminate\Support\Facades\Route;

Route::get('/',[ShopController::class,'index'])->name('home');
Route::get('/products/{product}',[ShopController::class,'product']);
Route::get('/media/{name}',fn (string $name, ProductPhotos $photos)=>$photos->response($name));
Route::get('/cart',[ShopController::class,'basket'])->block();
Route::post('/cart/add',[ShopController::class,'add'])->block();
Route::post('/cart/update',[ShopController::class,'update'])->block();
Route::post('/cart/remove',[ShopController::class,'remove'])->block();
Route::middleware('guest')->group(function () {
    Route::get('/login',[AuthController::class,'login'])->name('login');
    Route::post('/login',[AuthController::class,'signIn'])->middleware('throttle:20,1')->block();
    Route::get('/register',[AuthController::class,'register']);
    Route::post('/register',[AuthController::class,'create'])->middleware('throttle:10,1')->block();
});
Route::middleware('auth')->group(function () {
    Route::view('/account','account');
    Route::post('/logout',[AuthController::class,'logout'])->block();
    Route::get('/checkout',[OrderController::class,'checkout'])->block();
    Route::post('/checkout',[OrderController::class,'place'])->middleware('throttle:20,1')->block();
    Route::get('/orders',[OrderController::class,'index']);
    Route::get('/orders/{order}',[OrderController::class,'show']);
    Route::post('/orders/{order}/cancel',[OrderController::class,'cancel'])->block();
});
Route::prefix('admin')->middleware(['auth','admin'])->group(function () {
    Route::redirect('/','/admin/products');
    Route::get('/products',[AdminController::class,'products']);
    Route::get('/products/new',[AdminController::class,'create']);
    Route::post('/products/new',[AdminController::class,'save']);
    Route::get('/products/{product}/edit',[AdminController::class,'edit']);
    Route::post('/products/{product}/edit',[AdminController::class,'save']);
    Route::post('/products/{product}/active',[AdminController::class,'active']);
    Route::get('/orders',[AdminController::class,'orders']);
    Route::get('/orders/{order}',[AdminController::class,'order']);
    Route::post('/orders/{order}/status',[AdminController::class,'status']);
});
