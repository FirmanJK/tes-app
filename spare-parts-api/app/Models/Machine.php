<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Machine Model
 * 
 * Representasi dari mesin-mesin di pabrik yang menggunakan spare parts
 */
class Machine extends Model
{
    use HasFactory;

    protected $table = 'machines';

    protected $fillable = [
        'machine_code',
        'machine_name',
        'location',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /**
     * Relasi: Machine memiliki banyak SparePartUsage (One-to-Many)
     * 
     * Penjelasan:
     * Satu mesin dapat menggunakan banyak spare parts dalam berbagai waktu.
     * Relasi ini penting untuk tracking penggunaan spare part per mesin.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function sparePartUsages()
    {
        return $this->hasMany(SparePartUsage::class, 'machine_id');
    }

    /**
     * Relasi: Machine dapat menggunakan banyak SpareParts melalui SparePartUsage (Many-to-Many)
     * 
     * Penjelasan:
     * Ini adalah relasi many-to-many karena:
     * - Satu mesin bisa menggunakan banyak spare parts
     * - Satu spare part bisa digunakan oleh banyak mesin
     * - Tabel pivot: spare_part_usage (dengan data tambahan seperti quantity, date, notes)
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function spareParts()
    {
        return $this->belongsToMany(
            SparePart::class,
            'spare_part_usage',
            'machine_id',
            'spare_part_id'
        )
        ->withPivot(['quantity_used', 'usage_date', 'notes', 'recorded_by'])
        ->withTimestamps();
    }

    /**
     * Scope: Filter mesin yang aktif
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
