<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    protected $fillable = [
        'sub_category_id',
        'url',
        'name',
        'description',
        'delivery',
        'breadcrumb',
        'raw_html',
    ];

    protected $casts = [
        'breadcrumb' => 'array',
    ];

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(SubCategory::class);
    }
}
