<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DailyCollectionController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d'],
        ]);
        $date = $validated['date'] ?? null;
        $payments = collect();

        if ($date !== null) {
            $nextDate = CarbonImmutable::createFromFormat('!Y-m-d', $date)
                ->addDay()
                ->toDateString();

            $payments = Payment::query()
                ->where('paid_at', '>=', $date.' 00:00:00')
                ->where('paid_at', '<', $nextDate.' 00:00:00')
                ->with('paidPaymentSchedules.paymentSchedule.loan.debtor')
                ->orderBy('paid_at')
                ->orderBy('id')
                ->get();
        }

        return view('daily-collections.index', [
            'date' => $date,
            'payments' => $payments,
        ]);
    }
}
