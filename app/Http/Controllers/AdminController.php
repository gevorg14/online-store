<?php
namespace App\Http\Controllers;

use App\Models\{Order, Product};
use App\Services\{OrderService, ProductPhotos};
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function products(Request $request)
    {
        $q=(string) $request->query('q',''); $archived=$request->boolean('archived');
        return view('admin.products',['products'=>Product::where('active',!$archived)->search($q)->latest('id')->paginate(20)->withQueryString(),'q'=>$q,'archived'=>$archived]);
    }
    public function create() { return view('admin.product',['product'=>new Product(['illustration'=>'mug','stock'=>0])]); }
    public function edit(Product $product) { return view('admin.product',compact('product')); }
    public function save(Request $request, ProductPhotos $photos, ?Product $product=null)
    {
        $request->merge(['sku'=>strtoupper(trim((string) $request->input('sku')))]);
        $data=$request->validate(['sku'=>['required','regex:/^[A-Z0-9._-]{1,40}$/',Rule::unique('products')->ignore($product?->id)],
            'name'=>'required|string|max:120','category'=>'required|string|max:60','description'=>'required|string|max:2000',
            'price'=>['required','regex:/^\d{1,6}(\.\d{1,2})?$/','numeric','min:0.01'],'stock'=>'required|integer|between:0,1000000',
            'illustration'=>['required',Rule::in(['mug','bag','lamp','audio','bottle','notebook'])],'featured'=>'sometimes|boolean',
            'photo'=>'nullable|image|mimes:jpg,jpeg,png|max:3072|dimensions:max_width=4000,max_height=4000']);
        unset($data['photo']); $data['price']=Money::cents((string) $data['price']); $data['featured']=$request->boolean('featured');
        $image=$photos->save($request->file('photo')); if ($image) $data['image']=$image;
        try { DB::transaction(function () use ($product,$data) {
            if ($product?->exists) Product::whereKey($product->id)->lockForUpdate()->firstOrFail()->update($data); else Product::create($data);
        },3); }
        catch (\Throwable $e) { $photos->discard($image); throw $e; }
        return redirect('/admin/products')->with('success','Product saved.');
    }
    public function active(Request $request, Product $product)
    {
        $request->validate(['active'=>'required|boolean']); $product->update(['active'=>$request->boolean('active')]);
        return redirect('/admin/products')->with('success','Product updated.');
    }
    public function orders(Request $request)
    {
        $data=$request->validate(['q'=>'nullable|string|max:160','status'=>['nullable',Rule::in(Order::STATUSES)]]);
        $q=$data['q'] ?? ''; $status=$data['status'] ?? ''; $number=preg_replace('/^CS-/i','',$q);
        $orders=Order::when($status,fn ($query)=>$query->where('status',$status))->when($q !== '',fn ($query)=>$query->where(function ($query) use ($q,$number) {
            $query->where('customer_name','like','%'.$q.'%')->orWhere('customer_email','like','%'.$q.'%');
            if (ctype_digit($number)) $query->orWhere('id',(int) $number);
        }))->latest('id')->paginate(20)->withQueryString();
        return view('admin.orders',compact('orders','q','status'));
    }
    public function order(Order $order) { return view('order',['order'=>$order->load('items'),'admin'=>true]); }
    public function status(Request $request, Order $order, OrderService $service)
    {
        $data=$request->validate(['status'=>['required',Rule::in(Order::STATUSES)]]);
        $service->changeStatus($order->id,$data['status'],$request->user()); return redirect('/admin/orders/'.$order->id)->with('success','Order updated.');
    }
}
