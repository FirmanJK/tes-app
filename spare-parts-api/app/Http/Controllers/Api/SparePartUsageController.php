<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\SparePart;
use App\Models\SparePartUsage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * SparePartUsageController
 * 
 * Controller untuk mengelola API endpoint spare part usage
 */
class SparePartUsageController extends Controller
{
    /**
     * Record penggunaan spare part
     * 
     * POST /api/spare-parts/usage/record
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function record(Request $request)
    {
        // Validasi input
        $validator = Validator::make($request->all(), [
            'machine_id' => 'required|integer|exists:machines,id',
            'spare_part_id' => 'required|integer|exists:spare_parts,id',
            'quantity_used' => 'required|numeric|gt:0',
            'notes' => 'required|string|max:1000',
            'recorded_by' => 'required|string|max:100',
        ], [
            // Custom error messages dalam Bahasa Indonesia
            'machine_id.required' => 'Machine harus dipilih',
            'machine_id.exists' => 'Machine tidak ditemukan di database',
            'spare_part_id.required' => 'Spare part harus dipilih',
            'spare_part_id.exists' => 'Spare part tidak ditemukan di database',
            'quantity_used.required' => 'Quantity harus diisi',
            'quantity_used.numeric' => 'Quantity harus berupa angka',
            'quantity_used.gt' => 'Quantity harus lebih dari 0',
            'notes.required' => 'Notes harus diisi',
            'notes.max' => 'Notes maksimal 1000 karakter',
            'recorded_by.required' => 'Recorded by harus diisi',
            'recorded_by.max' => 'Recorded by maksimal 100 karakter',
        ]);

        // Jika validasi gagal
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get validated data
        $validated = $validator->validated();

        // Cek apakah spare part memiliki stock yang cukup
        $sparePart = SparePart::find($validated['spare_part_id']);
        
        if ($sparePart->current_stock < $validated['quantity_used']) {
            return response()->json([
                'success' => false,
                'message' => 'Stock tidak mencukupi',
                'errors' => [
                    'quantity_used' => "Stock tersedia hanya {$sparePart->current_stock} unit"
                ]
            ], 400);
        }

        // Gunakan database transaction untuk memastikan data consistency
        DB::beginTransaction();

        try {
            // 1. Catat penggunaan di table spare_part_usage
            $usage = SparePartUsage::create([
                'machine_id' => $validated['machine_id'],
                'spare_part_id' => $validated['spare_part_id'],
                'quantity_used' => $validated['quantity_used'],
                'usage_date' => now(),
                'notes' => $validated['notes'],
                'recorded_by' => $validated['recorded_by'],
            ]);

            // 2. Update stock di table spare_parts
            $oldStock = $sparePart->current_stock;
            $newStock = $oldStock - $validated['quantity_used'];
            
            $sparePart->current_stock = $newStock;
            $sparePart->save();

            // 3. Catat history di table stock_history (dengan reason: 'usage')
            $sparePart->stockHistories()->create([
                'old_stock' => $oldStock,
                'new_stock' => $newStock,
                'reason' => 'usage',
                'quantity_changed' => -$validated['quantity_used'],
                'changed_by' => $validated['recorded_by'],
            ]);

            // Commit transaction
            DB::commit();

            // Load relationships untuk response
            $usage->load(['machine', 'sparePart']);

            // Return success response dengan status 201
            return response()->json([
                'success' => true,
                'message' => 'Data penggunaan spare part berhasil dicatat',
                'data' => [
                    'id' => $usage->id,
                    'machine' => [
                        'id' => $usage->machine->id,
                        'code' => $usage->machine->machine_code,
                        'name' => $usage->machine->machine_name,
                    ],
                    'spare_part' => [
                        'id' => $usage->sparePart->id,
                        'code' => $usage->sparePart->part_code,
                        'name' => $usage->sparePart->part_name,
                        'current_stock' => $usage->sparePart->current_stock,
                        'minimum_stock' => $usage->sparePart->minimum_stock,
                        'status' => $usage->sparePart->stock_status,
                    ],
                    'quantity_used' => $usage->quantity_used,
                    'usage_date' => $usage->usage_date->format('Y-m-d H:i:s'),
                    'notes' => $usage->notes,
                    'recorded_by' => $usage->recorded_by,
                    'created_at' => $usage->created_at->format('Y-m-d H:i:s'),
                ]
            ], 201);

        } catch (\Exception $e) {
            // Rollback transaction jika terjadi error
            DB::rollBack();

            // Return error response dengan status 500
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data',
                'errors' => [
                    'system' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Get list spare part usages dengan filter
     * 
     * GET /api/spare-parts/usage
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $query = SparePartUsage::with(['machine', 'sparePart']);

        // Filter by machine_id
        if ($request->has('machine_id')) {
            $query->byMachine($request->machine_id);
        }

        // Filter by spare_part_id
        if ($request->has('spare_part_id')) {
            $query->bySparePart($request->spare_part_id);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        // Filter recent (30 days by default)
        if ($request->has('recent')) {
            $days = $request->input('recent', 30);
            $query->recent($days);
        }

        // Order by
        $query->orderBy('usage_date', 'desc');

        // Pagination
        $perPage = $request->input('per_page', 15);
        $usages = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $usages->items(),
            'pagination' => [
                'current_page' => $usages->currentPage(),
                'last_page' => $usages->lastPage(),
                'per_page' => $usages->perPage(),
                'total' => $usages->total(),
            ]
        ], 200);
    }
}
