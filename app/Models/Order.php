<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['NEW','PROCESSING','SHIPPED','COMPLETED','CANCELLED'];
    protected $fillable = ['user_id','checkout_token','customer_name','customer_email','phone','address','city','postal_code','delivery','status','subtotal','shipping','total'];
    protected function casts(): array { return ['user_id'=>'integer','subtotal'=>'integer','shipping'=>'integer','total'=>'integer']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function number(): string { return 'CS-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT); }
    public function statusLabel(): string { return ucfirst(strtolower($this->status)); }
}
