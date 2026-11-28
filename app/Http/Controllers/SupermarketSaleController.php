<?php

namespace App\Http\Controllers;

use App\Models\SupermarketSale;
use Illuminate\Http\Request;

class SupermarketSaleController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi supermarket berhasil diambil',
            'data' => SupermarketSale::paginate(15),
        ], 200);
    }

    public function show(int $id)
    {
        $sale = SupermarketSale::find($id);
        if (!$sale) {
            return response()->json(['status' => 'error', 'message' => 'Data transaksi tidak ditemukan'], 404);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Detail transaksi berhasil diambil',
            'data' => $sale,
        ], 200);
    }

    public function search(Request $request)
    {
        $sales = SupermarketSale::filter($request->only(['description', 'country', 'min_price', 'max_price']))
            ->paginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Data hasil pencarian payload berhasil dimuat',
            'data' => $sales,
        ], 200);
    }

    public function statistics(Request $request)
    {
        $country = $request->input('country');
        $query = SupermarketSale::query()->when($country, fn ($q) => $q->where('country', $country));

        return response()->json([
            'status' => 'success',
            'message' => 'Statistik data supermarket',
            'filter_country' => $country ?? 'Semua Negara',
            'statistics' => [
                'total_transactions' => $query->count(),
                'average_price' => round((float) ($query->avg('price') ?? 0), 2),
                'total_quantity_sold' => (int) ($query->sum('quantity') ?? 0),
            ],
        ], 200);
    }

    public function store(Request $request)
    {
        $sale = SupermarketSale::create($request->validate(SupermarketSale::validationRules()));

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
            return response()->json(['status' => 'error', 'message' => 'Data transaksi tidak ditemukan'], 404);
        }

        $sale->update($request->validate(SupermarketSale::validationRules(true)));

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
            return response()->json(['status' => 'error', 'message' => 'Data transaksi tidak ditemukan'], 404);
        }

        $sale->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi berhasil dihapus',
        ], 200);
    }
}
