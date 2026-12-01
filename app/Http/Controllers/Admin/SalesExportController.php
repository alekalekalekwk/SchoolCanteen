<?php

namespace App\Http\Controllers\Admin;

use App\Exports\SalesExport;
use App\Http\Controllers\Controller;
use App\Models\Booth;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SalesExportController extends Controller
{
    public function pdf(Request $request): Response
    {
        [$orders, $filters] = $this->filteredOrders($request);

        return Pdf::loadView('exports.sales-pdf', [
            'orders' => $orders,
            'filters' => $filters,
            'grandTotal' => $orders->sum->total,
        ])
            ->setPaper('a4', 'landscape')
            ->download($this->fileName('pdf'));
    }

    public function excel(Request $request): BinaryFileResponse
    {
        [$orders] = $this->filteredOrders($request);

        return Excel::download(new SalesExport($orders), $this->fileName('xlsx'));
    }

    /**
     * @return array{0: Collection<int, Order>, 1: array{from: ?string, to: ?string, booth: ?string}}
     */
    private function filteredOrders(Request $request): array
    {
        $validated = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'booth' => 'nullable|integer|exists:booths,id',
        ]);

        $boothId = isset($validated['booth']) ? (int) $validated['booth'] : null;

        $orders = Order::salesReport($validated['from'] ?? null, $validated['to'] ?? null, $boothId)->get();

        return [$orders, [
            'from' => $validated['from'] ?? null,
            'to' => $validated['to'] ?? null,
            'booth' => $boothId ? Booth::find($boothId)?->name : null,
        ]];
    }

    private function fileName(string $extension): string
    {
        return 'rekap-penjualan-'.now()->format('Y-m-d').'.'.$extension;
    }
}
