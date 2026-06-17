<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * SparePart Model
 * 
 * Representasi dari spare parts yang tersedia di inventory
 */
class SparePart extends Model
{
    use HasFactory;

    protected $table = 'spare_parts';

    protected $fillable = [
        'part_code',
        'part_name',
        'category',
        'current_stock',
        'minimum_stock',
        'price',
    ];

    protected $casts = [
        'current_stock' => 'integer',
        'minimum_stock' => 'integer',
        'price' => 'decimal:2',
        'last_updated' => 'datetime',
    ];

    /**
     * Relasi: SparePart memiliki banyak SparePartUsage (One-to-Many)
     * 
     * Penjelasan:
     * Satu spare part bisa digunakan berkali-kali dalam berbagai transaksi.
     * Relasi ini untuk tracking history penggunaan spare part.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function sparePartUsages()
    {
        return $this->hasMany(SparePartUsage::class, 'spare_part_id');
    }

    /**
     * Relasi: SparePart memiliki banyak StockHistory (One-to-Many)
     * 
     * Penjelasan:
     * Setiap perubahan stock spare part dicatat dalam stock_history.
     * Relasi ini untuk audit trail dan tracking perubahan stock.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function stockHistories()
    {
        return $this->hasMany(StockHistory::class, 'spare_part_id');
    }

    /**
     * Relasi: SparePart dapat digunakan oleh banyak Machines melalui SparePartUsage (Many-to-Many)
     * 
     * Penjelasan:
     * Relasi many-to-many dengan data pivot yang kaya informasi.
     * Memudahkan query untuk mendapatkan mesin mana saja yang menggunakan spare part ini.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function machines()
    {
        return $this->belongsToMany(
            Machine::class,
            'spare_part_usage',
            'spare_part_id',
            'machine_id'
        )
        ->withPivot(['quantity_used', 'usage_date', 'notes', 'recorded_by'])
        ->withTimestamps();
    }

    /**
     * Attribute: Check apakah stock critical
     * 
     * @return bool
     */
    public function getIsCriticalAttribute()
    {
        return $this->current_stock <= $this->minimum_stock;
    }

    /**
     * Attribute: Status stock
     * 
     * @return string
     */
    public function getStockStatusAttribute()
    {
        if ($this->current_stock <= $this->minimum_stock) {
            return 'critical';
        }
        
        return 'safe';
    }

    /**
     * Attribute: Stock deficit
     * 
     * @return int
     */
    public function getStockDeficitAttribute()
    {
        $deficit = $this->minimum_stock - $this->current_stock;
        return max(0, $deficit);
    }

    /**
     * Scope: Filter spare parts yang critical
     */
    public function scopeCritical($query)
    {
        return $query->whereRaw('current_stock <= minimum_stock');
    }

    /**
     * Scope: Filter by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Method: Update stock dan catat history
     * 
     * @param int $quantity
     * @param string $reason
     * @param string $changedBy
     * @return bool
     */
    public function updateStock($quantity, $reason, $changedBy)
    {
        $oldStock = $this->current_stock;
        $newStock = $oldStock + $quantity;

        // Update stock
        $this->current_stock = $newStock;
        $this->save();

        // Catat history
        $this->stockHistories()->create([
            'old_stock' => $oldStock,
            'new_stock' => $newStock,
            'reason' => $reason,
            'quantity_changed' => $quantity,
            'changed_by' => $changedBy,
        ]);

        return true;
    }
}
