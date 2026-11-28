<?php

namespace App\Http\Controllers;

use App\Models\SupermarketSale;
use Illuminate\Http\Request;

class SupermarketSaleController extends Controller
{
    public function index()
    {
        $sales = SupermarketSale::paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi supermarket berhasil diambil',
            'data' => $sales,
        ], 200);
    }

    public function show(int $id)
    {
        $sale = SupermarketSale::find($id);

        if (!$sale) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data transaksi tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail transaksi berhasil diambil',
            'data' => $sale,
        ], 200);
    }

    public function search(Request $request)
    {
        $query = SupermarketSale::query();

        if ($request->filled('description')) {
            $query->where('description', 'like', '%' . $request->input('description') . '%');
        }

        if ($request->filled('country')) {
            $query->where('country', 'like', '%' . $request->input('country') . '%');
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', $request->input('max_price'));
        }

        $sales = $query->paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Data hasil pencarian payload berhasil dimuat',
            'data' => $sales,
        ], 200);
    }

    public function statistics(Request $request)
    {
        $country = $request->input('country');

        $query = SupermarketSale::query();
        if ($country) {
            $query->where('country', $country);
        }

        $totalTransactions = $query->count();
        $averagePrice = $query->avg('price') ?? 0;
        $totalQuantity = $query->sum('quantity') ?? 0;

        return response()->json([
            'status' => 'success',
            'message' => 'Statistik data supermarket',
            'filter_country' => $country ?? 'Semua Negara',
            'statistics' => [
                'total_transactions' => $totalTransactions,
                'average_price' => round((float) $averagePrice, 2),
                'total_quantity_sold' => (int) $totalQuantity,
            ],
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'invoice' => 'required|string',
            'stock_code' => 'required|string',
            'description' => 'nullable|string',
            'quantity' => 'required|integer',
            'invoice_date' => 'required|date',
            'price' => 'required|numeric',
            'customer_id' => 'nullable|string',
            'country' => 'required|string',
        ]);

        $sale = SupermarketSale::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi baru berhasil ditambahkan',
            'data' => $sale,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $sale = SupermarketSale::find($id);

        if (!$sale) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data transaksi tidak ditemukan',
            ], 404);
        }

        $validated = $request->validate([
            'invoice' => 'sometimes|required|string',
            'stock_code' => 'sometimes|required|string',
            'description' => 'sometimes|nullable|string',
            'quantity' => 'sometimes|required|integer',
            'invoice_date' => 'sometimes|required|date',
            'price' => 'sometimes|required|numeric',
            'customer_id' => 'sometimes|nullable|string',
            'country' => 'sometimes|required|string',
        ]);

        $sale->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi berhasil diperbarui',
            'data' => $sale->fresh(),
        ], 200);
    }

    public function destroy(int $id)
    {
        $sale = SupermarketSale::find($id);

        if (!$sale) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data transaksi tidak ditemukan',
            ], 404);
        }

        $sale->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi berhasil dihapus',
        ], 200);
    }
}
