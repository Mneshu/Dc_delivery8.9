<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payment; // Assuming you have a Payment model
use App\Models\Payout;
use App\Models\Order;

class PaymentController extends Controller
{
    /**
     * Display a listing of payments
     */
    public function index()
    {
        $payments = Payment::with('user', 'order')->latest()->paginate(15);
        return view('payments.index', compact('payments'));
    }

    /**
     * Show the form for editing the specified payment
     */
    public function edit($id)
    {
        $payment = Payment::with('user', 'order')->findOrFail($id);
        
        // Get additional data that might be useful for the edit form
        $orders = Order::where('user_id', $payment->user_id)->get();
        $payouts = Payout::where('payment_id', $id)->get();
        
        return view('payments.edit', compact('payment', 'orders', 'payouts'));
    }

    /**
     * Update the specified payment
     */
    public function update(Request $request, $id)
    {
        $payment = Payment::findOrFail($id);
        
        $validated = $request->validate([
            'amount' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:pending,completed,failed,refunded',
            'transaction_id' => 'sometimes|string|nullable',
            'payment_method' => 'sometimes|string',
            'notes' => 'sometimes|string|nullable'
        ]);

        $payment->update($validated);

        return redirect()->route('payments')
            ->with('success', 'Payment updated successfully!');
    }

    /**
     * Remove the specified payment
     */
    public function destroy($id)
    {
        $payment = Payment::findOrFail($id);
        $payment->delete();

        return redirect()->route('payments')
            ->with('success', 'Payment deleted successfully!');
    }

    /**
     * View payment details
     */
    public function show($id)
    {
        $payment = Payment::with('user', 'order', 'payouts')->findOrFail($id);
        return view('payments.show', compact('payment'));
    }
}