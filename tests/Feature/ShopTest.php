<?php
namespace Tests\Feature;

use App\Models\{Order, Product, User};
use App\Services\{Cart, OrderService};
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Hash, Storage};
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;
    private User $buyer;
    private Product $product;
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key'=>'base64:'.base64_encode(random_bytes(32))]);
        $this->buyer=User::factory()->create();
        $this->product=Product::create(['sku'=>'MUG','name'=>'Test mug','category'=>'Home','description'=>'A test product','price'=>1800,'stock'=>5,'illustration'=>'mug']);
    }
    private function basket(int $quantity=1): Cart
    {
        $cart=app(Cart::class); $cart->add($this->product->id,$quantity); $cart->quote($cart->summary()); return $cart;
    }
    private function form(Cart $cart): array
    {
        return ['name'=>'Amy','phone'=>'+371 20000000','delivery'=>'DELIVERY','address'=>'Test Street 1','city'=>'Riga','postal_code'=>'LV-1001','token'=>$cart->snapshot()['token']];
    }
    private function order(): Order
    {
        $cart=$this->basket(2); return app(OrderService::class)->place($this->buyer,$this->form($cart),$cart->snapshot());
    }
    public function test_order_uses_server_prices_and_updates_stock(): void
    {
        $order=$this->order(); $this->assertSame(4090,$order->total); $this->assertSame(3,$this->product->fresh()->stock);
        $this->assertSame('Test mug',$order->items->first()->product_name);
    }
    public function test_duplicate_checkout_creates_one_order(): void
    {
        $cart=$this->basket(2); $form=$this->form($cart); $service=app(OrderService::class);
        $first=$service->place($this->buyer,$form,$cart->snapshot()); $cart->complete($form['token']);
        $again=$service->place($this->buyer,$form,$cart->snapshot());
        $this->assertSame($first->id,$again->id); $this->assertDatabaseCount('orders',1); $this->assertSame(3,$this->product->fresh()->stock);
    }
    public function test_cancellation_restores_stock_only_once(): void
    {
        $order=$this->order(); $service=app(OrderService::class);
        $service->cancel($order->id,$this->buyer); $service->cancel($order->id,$this->buyer);
        $this->assertSame(5,$this->product->fresh()->stock); $this->assertSame('CANCELLED',$order->fresh()->status);
    }
    public function test_another_customer_cannot_view_or_cancel_an_order(): void
    {
        $order=$this->order(); $other=User::factory()->create();
        $this->actingAs($other)->get('/orders/'.$order->id)->assertNotFound();
        $this->post('/orders/'.$order->id.'/cancel')->assertNotFound(); $this->assertSame('NEW',$order->fresh()->status);
    }
    public function test_changed_price_requires_another_review(): void
    {
        $cart=$this->basket(); $this->product->update(['price'=>2000]);
        try { app(OrderService::class)->place($this->buyer,$this->form($cart),$cart->snapshot()); $this->fail('Order must be rejected'); }
        catch (ValidationException $e) { $this->assertStringContainsString('Prices changed',$e->getMessage()); }
        $this->assertDatabaseCount('orders',0); $this->assertSame(5,$this->product->fresh()->stock);
    }
    public function test_unavailable_second_item_rolls_back_first_item(): void
    {
        $second=Product::create(['sku'=>'SECOND','name'=>'Other mug','category'=>'Home','description'=>'Another product','price'=>1000,'stock'=>2]);
        $cart=$this->basket(); $cart->add($second->id,2); $cart->quote($cart->summary()); $second->update(['stock'=>1]);
        try { app(OrderService::class)->place($this->buyer,$this->form($cart),$cart->snapshot()); $this->fail('Order must be rejected'); }
        catch (ValidationException $e) { $this->assertStringContainsString('stock',$e->getMessage()); }
        $this->assertSame(5,$this->product->fresh()->stock); $this->assertDatabaseCount('orders',0);
    }
    public function test_last_item_cannot_be_sold_twice(): void
    {
        $this->product->update(['stock'=>1]); $cart=$this->basket(); $snapshot=$cart->snapshot(); $form=$this->form($cart);
        app(OrderService::class)->place($this->buyer,$form,$snapshot);
        $other=User::factory()->create(); $form['token']=(string) \Illuminate\Support\Str::uuid(); $snapshot['token']=$form['token'];
        try { app(OrderService::class)->place($other,$form,$snapshot); $this->fail('Order must be rejected'); } catch (ValidationException) {}
        $this->assertSame(0,$this->product->fresh()->stock); $this->assertDatabaseCount('orders',1);
    }
    public function test_changed_basket_invalidates_checkout_quote(): void
    {
        $cart=$this->basket(); $form=$this->form($cart); $cart->update($this->product->id,2);
        $this->expectException(ValidationException::class); app(OrderService::class)->place($this->buyer,$form,$cart->snapshot());
    }
    public function test_shipping_and_status_transitions(): void
    {
        $this->assertSame(0,OrderService::shipping(7500,'DELIVERY')); $this->assertSame(0,OrderService::shipping(1800,'PICKUP'));
        $order=$this->order(); $admin=User::factory()->create(['is_admin'=>true]); $service=app(OrderService::class);
        try { $service->changeStatus($order->id,'COMPLETED',$admin); $this->fail('Skip not allowed'); } catch (ValidationException) {}
        $service->changeStatus($order->id,'PROCESSING',$admin); $service->changeStatus($order->id,'SHIPPED',$admin); $service->changeStatus($order->id,'COMPLETED',$admin);
        $this->assertSame('COMPLETED',$order->fresh()->status);
    }
    public function test_register_requires_password_confirmation_and_cannot_create_admin(): void
    {
        $password=bin2hex(random_bytes(12));
        $data=['name'=>'New','email'=>'NEW@example.test','password'=>$password,'password_confirmation'=>'wrong-password','is_admin'=>true];
        $this->post('/register',$data)->assertSessionHasErrors('password');
        $data['password_confirmation']=$password; $this->post('/register',$data)->assertRedirect('/login');
        $user=User::where('email','new@example.test')->firstOrFail(); $this->assertFalse($user->is_admin); $this->assertTrue(Hash::check($password,$user->password));
        $this->post('/register',$data)->assertSessionHasErrors('email');
    }
    public function test_login_normalizes_email_and_logout_ends_session(): void
    {
        $password=bin2hex(random_bytes(12)); $this->buyer->update(['email'=>'amy@example.test','password'=>$password]);
        $this->post('/login',['email'=>'AMY@example.test','password'=>$password])->assertRedirect('/'); $this->assertAuthenticatedAs($this->buyer);
        $this->post('/logout')->assertRedirect('/'); $this->assertGuest();
    }
    public function test_admin_and_checkout_require_authorization(): void
    {
        $this->get('/checkout')->assertRedirect('/login'); $this->get('/admin/products')->assertRedirect('/login');
        $this->actingAs($this->buyer)->get('/admin/products')->assertForbidden(); $this->post('/admin/products/new',[])->assertForbidden();
    }
    public function test_all_pages_render(): void
    {
        foreach (['/','/?q=mug&sort=price-up','/products/'.$this->product->id,'/cart','/login','/register'] as $url) $this->get($url)->assertOk();
        $order=$this->order(); $this->actingAs($this->buyer);
        foreach (['/account','/orders','/orders/'.$order->id,'/checkout'] as $url) $this->get($url)->assertOk();
        $this->actingAs(User::factory()->create(['is_admin'=>true]));
        foreach (['/admin/products','/admin/products/new','/admin/products/'.$this->product->id.'/edit','/admin/orders','/admin/orders/'.$order->id] as $url) $this->get($url)->assertOk();
    }
    public function test_checkout_uses_pickup_total_and_clears_basket(): void
    {
        $cart=$this->basket(); $form=$this->form($cart); $form['delivery']='PICKUP'; $form['total']=1;
        $this->actingAs($this->buyer)->post('/checkout',$form)->assertRedirect('/orders/1');
        $this->assertSame(0,$cart->count()); $this->assertSame(1800,Order::firstOrFail()->total);
    }
    public function test_admin_product_image_is_validated_and_served_safely(): void
    {
        Storage::fake('local'); $this->actingAs(User::factory()->create(['is_admin'=>true]));
        $data=['sku'=>'NEW','name'=>'New mug','category'=>'Home','description'=>'New product','price'=>'19.99','stock'=>2,'illustration'=>'mug'];
        $this->post('/admin/products/new',$data+['photo'=>UploadedFile::fake()->create('bad.png',1,'text/plain')])->assertSessionHasErrors('photo');
        $this->post('/admin/products/new',$data+['photo'=>UploadedFile::fake()->image('photo.png')])->assertRedirect('/admin/products');
        $p=Product::where('sku','NEW')->firstOrFail(); $this->assertSame(1999,$p->price);
        $this->get('/media/'.$p->image)->assertOk()->assertHeader('Content-Type','image/jpeg')->assertHeader('X-Content-Type-Options','nosniff');
        $this->post('/admin/products/'.$p->id.'/active',['active'=>0])->assertRedirect('/admin/products'); $this->get('/products/'.$p->id)->assertNotFound();
    }
    public function test_forms_require_csrf_outside_test_mode(): void
    {
        $this->app['env']='local';
        $this->post('/cart/add',['id'=>$this->product->id,'quantity'=>1])->assertStatus(419);
    }
    public function test_cart_limits_and_money_use_whole_cents(): void
    {
        $this->product->update(['stock'=>30]);
        $cart=$this->basket(20);
        try { $cart->add($this->product->id,1); $this->fail('Limit expected'); } catch (ValidationException) {}
        $cart->update($this->product->id,0); $this->assertSame(0,$cart->count());
        $this->assertSame(1999,Money::cents('19.99')); $this->assertSame('€19.99',Money::format(1999));
    }
}
