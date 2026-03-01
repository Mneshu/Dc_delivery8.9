<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Earning;
use App\Models\Order;
use App\Models\Restaurant;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EarningController extends Controller
{
    /**
     * Display a listing of earnings
     */
    public function index()
    {
        // Get earnings with relationships
        $earnings = Earning::with('restaurant', 'user')
            ->latest()
            ->paginate(15);
        
        // Calculate summary statistics
        $totalEarnings = Earning::sum('amount');
        $todayEarnings = Earning::whereDate('created_at', Carbon::today())->sum('amount');
        $pendingEarnings = Earning::where('status', 'pending')->sum('amount');
        $completedEarnings = Earning::where('status', 'completed')->sum('amount');
        
        // Get earnings by restaurant
        $earningsByRestaurant = Earning::select('restaurant_id', DB::raw('SUM(amount) as total'))
            ->with('restaurant')
            ->groupBy('restaurant_id')
            ->get();
        
        // Get monthly earnings for chart
        $monthlyEarnings = Earning::select(
                DB::raw('MONTH(created_at) as month'),
                DB::raw('YEAR(created_at) as year'),
                DB::raw('SUM(amount) as total')
            )
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        return view('earnings.index', compact(
            'earnings', 
            'totalEarnings', 
            'todayEarnings',
            'pendingEarnings',
            'completedEarnings',
            'earningsByRestaurant',
            'monthlyEarnings'
        ));
    }

    /**
     * Show the form for editing the specified earning
     */
    public function edit($id)
    {
        $earning = Earning::with('restaurant', 'user', 'order')->findOrFail($id);
        
        // Get related data for the edit form
        $restaurants = Restaurant::all();
        $orders = Order::where('restaurant_id', $earning->restaurant_id)
            ->whereDate('created_at', '>=', Carbon::now()->subDays(30))
            ->get();
        
        return view('earnings.edit', compact('earning', 'restaurants', 'orders'));
    }

    /**
     * Update the specified earning
     */
    public function update(Request $request, $id)
    {
        $earning = Earning::findOrFail($id);
        
        $validated = $request->validate([
            'amount' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:pending,processing,completed,cancelled',
            'restaurant_id' => 'sometimes|exists:restaurants,id',
            'order_id' => 'sometimes|exists:orders,id',
            'commission_rate' => 'sometimes|numeric|min:0|max:100',
            'commission_amount' => 'sometimes|numeric|min:0',
            'payout_date' => 'sometimes|date|nullable',
            'notes' => 'sometimes|string|nullable',
            'payment_method' => 'sometimes|string|nullable',
            'reference_number' => 'sometimes|string|nullable'
        ]);

        $earning->update($validated);

        // If status changed to completed, maybe trigger some actions
        if ($request->status === 'completed' && $earning->wasChanged('status')) {
            // Update related records or send notifications
            // $this->processCompletedEarning($earning);
        }

        return redirect()->route('earnings')
            ->with('success', 'Earning updated successfully!');
    }

    /**
     * Display the specified earning
     */
    public function show($id)
    {
        $earning = Earning::with(['restaurant', 'user', 'order.orderItems'])->findOrFail($id);
        return view('earnings.show', compact('earning'));
    }

    /**
     * Export earnings report
     */
    public function export(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $earnings = Earning::whereBetween('created_at', [
                Carbon::parse($request->start_date)->startOfDay(),
                Carbon::parse($request->end_date)->endOfDay()
            ])
            ->with('restaurant')
            ->get();

        // Generate CSV
        $filename = 'earnings_report_' . Carbon::now()->format('Y_m_d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $columns = ['ID', 'Restaurant', 'Amount', 'Status', 'Order ID', 'Date'];

        $callback = function() use ($earnings, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($earnings as $earning) {
                fputcsv($file, [
                    $earning->id,
                    $earning->restaurant->name ?? 'N/A',
                    number_format($earning->amount, 2),
                    ucfirst($earning->status),
                    $earning->order_id ?? 'N/A',
                    $earning->created_at->format('Y-m-d H:i:s')
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Get earning statistics for dashboard
     */
    public function getStats()
    {
        $stats = [
            'total_earnings' => Earning::sum('amount'),
            'monthly_earnings' => Earning::whereMonth('created_at', Carbon::now()->month)
                ->whereYear('created_at', Carbon::now()->year)
                ->sum('amount'),
            'average_per_order' => Earning::avg('amount'),
            'pending_payouts' => Earning::where('status', 'pending')->count(),
            'completed_payouts' => Earning::where('status', 'completed')->count(),
            'top_earning_restaurants' => Earning::with('restaurant')
                ->select('restaurant_id', DB::raw('SUM(amount) as total'))
                ->groupBy('restaurant_id')
                ->orderBy('total', 'desc')
                ->limit(5)
                ->get()
        ];

        return response()->json($stats);
    }

    /**
     * Process payout for an earning
     */
    public function processPayout(Request $request, $id)
    {
        $earning = Earning::findOrFail($id);
        
        $request->validate([
            'payment_method' => 'required|string',
            'reference' => 'required|string'
        ]);

        $earning->update([
            'status' => 'processing',
            'payment_method' => $request->payment_method,
            'reference_number' => $request->reference,
            'payout_date' => Carbon::now()
        ]);

        // Trigger payout processing (maybe queue job)
        // ProcessPayoutJob::dispatch($earning);

        return redirect()->back()->with('success', 'Payout initiated successfully!');
    }
}