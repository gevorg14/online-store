<?php
namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Cart;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function index(Request $request)
    {
        $filters=$request->validate(['q'=>'nullable|string|max:120','category'=>'nullable|string|max:60','sort'=>'nullable|in:new,price-up,price-down']);
        $q=$filters['q'] ?? ''; $category=$filters['category'] ?? ''; $sort=$filters['sort'] ?? 'new';
        $products=Product::where('active',true)->search($q)->when($category !== '',fn ($query)=>$query->where('category',$category));
        if ($sort === 'new') $products->orderByDesc('id'); else $products->orderBy('price',$sort==='price-up'?'asc':'desc')->orderBy('id');
        return view('catalog',['products'=>$products->paginate(12)->withQueryString(),'q'=>$q,'category'=>$category,'sort'=>$sort]);
    }
    public function product(Product $product)
    {
        abort_unless($product->active,404); return view('product',compact('product'));
    }
    public function basket(Cart $cart) { return view('cart',['basket'=>$cart->summary()]); }
    public function add(Request $request, Cart $cart)
    {
        $data=$request->validate(['id'=>'required|integer|min:1','quantity'=>'required|integer|between:1,20']);
        $cart->add($data['id'],$data['quantity']); return redirect('/cart')->with('success','Added to your basket.');
    }
    public function update(Request $request, Cart $cart)
    {
        $data=$request->validate(['id'=>'required|integer|min:1','quantity'=>'required|integer|between:0,20']);
        $cart->update($data['id'],$data['quantity']); return redirect('/cart');
    }
    public function remove(Request $request, Cart $cart)
    {
        $data=$request->validate(['id'=>'required|integer|min:1']); $cart->update($data['id'],0); return redirect('/cart');
    }
}
