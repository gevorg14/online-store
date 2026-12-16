<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Product extends Model
{
    protected $fillable = ['sku','name','category','description','price','stock','illustration','image','featured','active'];
    protected function casts(): array
    {
        return ['price'=>'integer','stock'=>'integer','featured'=>'boolean','active'=>'boolean'];
    }
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->where('name', 'like', '%'.$search.'%')->orWhere('sku', 'like', '%'.$search.'%')));
    }
}
