<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * StockHistory Model
 * 
 * Representasi dari history perubahan stock spare part
 * Digunakan untuk audit trail dan tracking
 */
class StockHistory extends Model
{
    use HasFactory;

    protected $table = 'stock_history';

    protected $fillable = [
        'spare_part_id',
        'old_stock',
        'new_stock',
        'reason',
        'quantity_changed',
        'changed_by',
    ];

    protected $casts = [
        'old_stock' => 'integer',
        'new_stock' => 'integer',
        'quantity_changed' => 'integer',
        'changed_date' => 'datetime',
    ];

    /**
     * Relasi: StockHistory belongs to SparePart (Many-to-One)
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function sparePart()
    {
        return $this->belongsTo(SparePart::class, 'spare_part_id');
    }

    /**
     * Scope: Filter by reason
     */
    public function scopeByReason($query, $reason)
    {
        return $query->where('reason', $reason);
    }
}
