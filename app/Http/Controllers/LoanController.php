<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function index(): View
    {
        $loans = Loan::query()
            ->with('debtor')
            ->orderByDesc('id')
            ->paginate(25);

        return view('loans.index', ['loans' => $loans]);
    }

    public function show(Loan $loan): View
    {
        $loan->load('debtor');

        $payments = Payment::query()
            ->whereHas('paidPaymentSchedules.paymentSchedule', function (Builder $query) use ($loan): void {
                $query->where('loan_id', $loan->id);
            })
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        return view('loans.show', [
            'loan' => $loan,
            'payments' => $payments,
        ]);
    }
}
