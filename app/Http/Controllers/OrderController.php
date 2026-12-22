<?php
namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\{Cart, OrderService};
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function checkout(Request $request, Cart $cart)
    {
        $basket=$cart->summary();
        if ($basket['quantity'] === 0 || $basket['unavailable']) return redirect('/cart')->withErrors(['basket'=>'Review your basket and available quantities.']);
        $cart->quote($basket); return view('checkout',['basket'=>$basket,'token'=>$cart->snapshot()['token']]);
    }
    public function place(Request $request, Cart $cart, OrderService $orders)
    {
        $data=$request->validate(OrderService::rules());
        $order=$orders->place($request->user(),$data,$cart->snapshot());
        $cart->complete($data['token']); return redirect('/orders/'.$order->id)->with('success','Thank you! Your order has been placed.');
    }
    public function index(Request $request)
    {
        return view('orders',['orders'=>Order::where('user_id',$request->user()->id)->latest('id')->paginate(12)]);
    }
    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id,404);
        return view('order',['order'=>$order->load('items'),'admin'=>false]);
    }
    public function cancel(Request $request, Order $order, OrderService $service)
    {
        $service->cancel($order->id,$request->user()); return redirect('/orders/'.$order->id)->with('success','Order cancelled.');
    }
}
