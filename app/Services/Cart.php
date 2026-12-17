<?php
namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Cart
{
    public function __construct(private Session $session) {}
    public function snapshot(): array
    {
        if (!$this->session->has('basket')) $this->session->put('basket', ['items'=>[], 'prices'=>[], 'token'=>(string) Str::uuid()]);
        return $this->session->get('basket');
    }
    public function count(): int { return array_sum($this->snapshot()['items']); }
    public function add(int $id, int $quantity): void
    {
        $cart=$this->snapshot();
        if ($quantity < 1 || $quantity > 20 || ($cart['items'][$id] ?? 0) + $quantity > 20) $this->fail('Choose 1–20 units of each product.');
        if (!isset($cart['items'][$id]) && count($cart['items']) >= 20) $this->fail('Add up to 20 different products.');
        $product=Product::where('active',true)->findOrFail($id);
        $total=($cart['items'][$id] ?? 0)+$quantity;
        if ($product->stock < $total) $this->fail('There are not enough items in stock.');
        $cart['items'][$id]=$total; $this->changed($cart);
    }
    public function update(int $id, int $quantity): void
    {
        if ($quantity < 0 || $quantity > 20) $this->fail('Choose 0–20 units.');
        $cart=$this->snapshot();
        if (!isset($cart['items'][$id])) return;
        if ($quantity === 0) unset($cart['items'][$id]); else $cart['items'][$id]=$quantity;
        $this->changed($cart);
    }
    public function summary(): array
    {
        $cart=$this->snapshot(); $products=Product::whereIn('id',array_keys($cart['items']))->get()->keyBy('id');
        $lines=[]; $subtotal=0; $unavailable=false;
        foreach ($cart['items'] as $id=>$quantity) {
            $p=$products->get($id);
            if (!$p) { $unavailable=true; continue; }
            $available=$p->active && $p->stock >= $quantity;
            $lines[]=['product'=>$p,'quantity'=>$quantity,'total'=>$p->price*$quantity,'available'=>$available];
            $subtotal+=$p->price*$quantity; $unavailable=$unavailable || !$available;
        }
        return ['lines'=>$lines,'subtotal'=>$subtotal,'quantity'=>array_sum($cart['items']),'unavailable'=>$unavailable];
    }
    public function quote(array $summary): void
    {
        $cart=$this->snapshot(); $cart['prices']=[];
        foreach ($summary['lines'] as $line) $cart['prices'][$line['product']->id]=$line['product']->price;
        $this->session->put('basket',$cart);
    }
    public function complete(string $token): void
    {
        $cart=$this->snapshot(); if ($cart['token'] === $token) $this->changed(['items'=>[]]);
    }
    private function changed(array $cart): void
    {
        $cart['token']=(string) Str::uuid(); $cart['prices']=[]; $this->session->put('basket',$cart);
    }
    private function fail(string $message): never { throw ValidationException::withMessages(['basket'=>$message]); }
}
