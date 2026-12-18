<?php
namespace App\Services;

use App\Models\{Order, Product, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\{Rule, ValidationException};

class OrderService
{
    public static function shipping(int $subtotal, string $delivery): int { return $delivery === 'PICKUP' || $subtotal >= 7500 ? 0 : 490; }
    public static function rules(): array
    {
        return ['name'=>'required|string|max:100','phone'=>['required','string','regex:/^[+0-9 ()-]{6,40}$/'],
            'delivery'=>['required',Rule::in(['DELIVERY','PICKUP'])],'address'=>'required_if:delivery,DELIVERY|nullable|string|max:240',
            'city'=>'required_if:delivery,DELIVERY|nullable|string|max:100','postal_code'=>'required_if:delivery,DELIVERY|nullable|string|max:20','token'=>'required|uuid'];
    }
    public function place(User $user, array $data, array $cart): Order
    {
        $data=Validator::make($data,self::rules())->validate();
        return DB::transaction(function () use ($user,$data,$cart) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $existing=Order::where('checkout_token',$data['token'])->first();
            if ($existing) { abort_unless($existing->user_id === $user->id,404); return $existing; }
            if ($data['token'] !== $cart['token']) $this->fail('Your basket changed. Review it before ordering.');
            if (!$cart['items'] || count($cart['items']) > 20 || count($cart['prices']) !== count($cart['items'])) $this->fail('Review your basket before placing an order.');
            $items=[]; $subtotal=0; ksort($cart['items']);
            foreach ($cart['items'] as $id=>$quantity) {
                $p=Product::whereKey($id)->lockForUpdate()->first();
                if (!$p || !$p->active || $quantity < 1 || $quantity > 20 || $p->stock < $quantity) $this->fail('A product does not have enough stock. Review your basket.');
                if ($p->price !== ($cart['prices'][$id] ?? null)) $this->fail('Prices changed. Review your order before continuing.');
                $updated=Product::whereKey($id)->where('active',true)->where('price',$p->price)->where('stock','>=',$quantity)->decrement('stock',$quantity);
                if ($updated !== 1) $this->fail('A product is no longer available. Review your basket.');
                $items[]=['product_id'=>$id,'product_name'=>$p->name,'sku'=>$p->sku,'price'=>$p->price,'quantity'=>$quantity];
                $subtotal+=$p->price*$quantity;
            }
            $shipping=self::shipping($subtotal,$data['delivery']);
            $order=Order::create(['user_id'=>$user->id,'checkout_token'=>$data['token'],'customer_name'=>$data['name'],
                'customer_email'=>$user->email,'phone'=>$data['phone'],'delivery'=>$data['delivery'],
                'address'=>$data['delivery']==='PICKUP'?'':$data['address'],'city'=>$data['delivery']==='PICKUP'?'':$data['city'],
                'postal_code'=>$data['delivery']==='PICKUP'?'':$data['postal_code'],'subtotal'=>$subtotal,'shipping'=>$shipping,'total'=>$subtotal+$shipping]);
            $order->items()->createMany($items); return $order;
        },3);
    }
    public function cancel(int $id, User $user, bool $admin=false): void
    {
        DB::transaction(function () use ($id,$user,$admin) {
            $order=Order::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(($admin && $user->is_admin) || $order->user_id === $user->id,404);
            if ($order->status === 'CANCELLED') return;
            if ($order->status !== 'NEW' && !($admin && $user->is_admin && $order->status === 'PROCESSING')) $this->fail('This order can no longer be cancelled.');
            foreach ($order->items()->orderBy('product_id')->get() as $item) Product::whereKey($item->product_id)->increment('stock',$item->quantity);
            $order->update(['status'=>'CANCELLED']);
        },3);
    }
    public function changeStatus(int $id, string $next, User $user): void
    {
        abort_unless($user->is_admin,403);
        if ($next === 'CANCELLED') { $this->cancel($id,$user,true); return; }
        DB::transaction(function () use ($id,$next) {
            $order=Order::whereKey($id)->lockForUpdate()->firstOrFail();
            $allowed=match ($order->status) { 'NEW'=>['PROCESSING'],'PROCESSING'=>$order->delivery==='PICKUP'?['COMPLETED']:['SHIPPED'],'SHIPPED'=>['COMPLETED'],default=>[] };
            if (!in_array($next,$allowed,true)) $this->fail('Choose the next available order status.');
            $order->update(['status'=>$next]);
        },3);
    }
    private function fail(string $message): never { throw ValidationException::withMessages(['order'=>$message]); }
}
