<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * SparePartUsage Model
 * 
 * Representasi dari transaksi penggunaan spare part pada mesin tertentu
 * Ini adalah tabel pivot yang diperkaya (enriched pivot table) dengan informasi tambahan
 */
class SparePartUsage extends Model
{
    use HasFactory;

    protected $table = 'spare_part_usage';

    protected $fillable = [
        'machine_id',
        'spare_part_id',
        'quantity_used',
        'usage_date',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'quantity_used' => 'integer',
        'usage_date' => 'datetime',
        'created_at' => 'datetime',
    ];

    /**
     * Relasi: SparePartUsage belongs to Machine (Many-to-One)
     * 
     * Penjelasan:
     * Setiap record usage terkait dengan satu mesin tertentu.
     * Relasi ini untuk mendapatkan informasi mesin yang menggunakan spare part.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function machine()
    {
        return $this->belongsTo(Machine::class, 'machine_id');
    }

    /**
     * Relasi: SparePartUsage belongs to SparePart (Many-to-One)
     * 
     * Penjelasan:
     * Setiap record usage terkait dengan satu spare part tertentu.
     * Relasi ini untuk mendapatkan detail spare part yang digunakan.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function sparePart()
    {
        return $this->belongsTo(SparePart::class, 'spare_part_id');
    }

    /**
     * Scope: Filter by date range
     */
    public function scopeDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('usage_date', [$startDate, $endDate]);
    }

    /**
     * Scope: Filter recent usage (30 days)
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('usage_date', '>=', now()->subDays($days));
    }

    /**
     * Scope: Filter by machine
     */
    public function scopeByMachine($query, $machineId)
    {
        return $query->where('machine_id', $machineId);
    }

    /**
     * Scope: Filter by spare part
     */
    public function scopeBySparePart($query, $sparePartId)
    {
        return $query->where('spare_part_id', $sparePartId);
    }
}
