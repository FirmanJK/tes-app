<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use App\Models\SparePart;
use Illuminate\Http\Request;

/**
 * SparePartController
 * 
 * Controller untuk mengelola API endpoint spare parts
 */
class SparePartController extends Controller
{
    /**
     * List spare parts dengan filter
     * 
     * GET /api/spare-parts/list
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function list(Request $request)
    {
        $query = SparePart::query();

        // Filter by search (part_code atau part_name)
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('part_code', 'LIKE', "%{$search}%")
                  ->orWhere('part_name', 'LIKE', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->has('category') && $request->category != '') {
            $query->byCategory($request->category);
        }

        // Filter by status
        if ($request->has('status') && $request->status != '') {
            if ($request->status === 'critical') {
                $query->critical();
            } elseif ($request->status === 'safe') {
                $query->whereRaw('current_stock > minimum_stock');
            }
        }

        // Order by
        $query->orderBy('part_code', 'asc');

        // Get results
        $spareParts = $query->get();

        // Transform data dengan attributes
        $data = $spareParts->map(function($part) {
            return [
                'id' => $part->id,
                'part_code' => $part->part_code,
                'part_name' => $part->part_name,
                'category' => $part->category,
                'current_stock' => $part->current_stock,
                'minimum_stock' => $part->minimum_stock,
                'price' => $part->price,
                'status' => $part->stock_status,
                'is_critical' => $part->is_critical,
                'stock_deficit' => $part->stock_deficit,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data
        ], 200);
    }

    /**
     * List machines
     * 
     * GET /api/spare-parts/machines
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function machines()
    {
        $machines = Machine::orderBy('machine_code', 'asc')->get();

        return response()->json([
            'success' => true,
            'data' => $machines
        ], 200);
    }
}
