<?php

namespace App\Http\Controllers;

use App\Models\SupermarketSale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SupermarketSaleController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi supermarket berhasil diambil',
            'data' => SupermarketSale::orderBy('id')->simplePaginate(15),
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
            ->orderBy('id')
            ->simplePaginate(15);

        return response()->json([
            'status' => 'success',
            'message' => 'Data hasil pencarian payload berhasil dimuat',
            'data' => $sales,
        ], 200);
    }

    public function statistics(Request $request)
    {
        $country = $request->input('country');
        $cacheKey = 'sales_stats_' . md5((string) $country);

        $stats = Cache::remember($cacheKey, 30, function () use ($country) {
            $row = SupermarketSale::query()
                ->when($country, fn ($q) => $q->where('country', $country))
                ->selectRaw('COUNT(*) as total_transactions, COALESCE(AVG(price), 0) as average_price, COALESCE(SUM(quantity), 0) as total_quantity_sold')
                ->first();

            return [
                'total_transactions' => (int) ($row->total_transactions ?? 0),
                'average_price' => round((float) ($row->average_price ?? 0), 2),
                'total_quantity_sold' => (int) ($row->total_quantity_sold ?? 0),
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Statistik data supermarket',
            'filter_country' => $country ?? 'Semua Negara',
            'statistics' => $stats,
        ], 200);
    }

    public function store(Request $request)
    {
        $sale = SupermarketSale::create($request->validate(SupermarketSale::validationRules()));
        $this->forgetStatisticsCache($sale->country);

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

        $oldCountry = $sale->country;
        $sale->update($request->validate(SupermarketSale::validationRules(true)));
        $this->forgetStatisticsCache($oldCountry);
        $this->forgetStatisticsCache($sale->country);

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

        $country = $sale->country;
        $sale->delete();
        $this->forgetStatisticsCache($country);

        return response()->json([
            'status' => 'success',
            'message' => 'Data transaksi berhasil dihapus',
        ], 200);
    }

    private function forgetStatisticsCache(?string $country): void
    {
        Cache::forget('sales_stats_' . md5(''));
        if ($country) {
            Cache::forget('sales_stats_' . md5($country));
        }
    }
}
