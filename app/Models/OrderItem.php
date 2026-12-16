<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['product_id','product_name','sku','price','quantity'];
    protected function casts(): array { return ['price'=>'integer','quantity'=>'integer']; }
    public function total(): int { return $this->price * $this->quantity; }
}
