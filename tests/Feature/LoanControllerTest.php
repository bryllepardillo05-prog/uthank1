<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoanControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_browse_loans_with_debtor_details(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);

        $response = $this->get(route('loans.index'));

        $response->assertOk()
            ->assertSeeText('ID')
            ->assertSeeText('Debtor Name')
            ->assertSeeText('Type')
            ->assertSeeText('Terms')
            ->assertSeeText('Principal')
            ->assertSeeText('#'.$loanId)
            ->assertSeeText('Reyes, Ana')
            ->assertSeeText('weekly')
            ->assertSeeText('20')
            ->assertSeeText('₱10,000.00')
            ->assertSee(route('loans.show', $loanId));
    }

    public function test_guests_see_an_empty_state_when_there_are_no_loans(): void
    {
        $this->withoutVite();

        $this->get(route('loans.index'))
            ->assertOk()
            ->assertSeeText('No loans to display.');
    }

    public function test_guests_can_view_loan_details_and_unique_related_payments(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);
        $firstScheduleId = $this->insertPaymentSchedule($loanId, '2026-03-01');
        $secondScheduleId = $this->insertPaymentSchedule($loanId, '2026-03-08');
        $paymentId = $this->insertPayment(800001, '2026-03-08 10:30:00', 'Ana Reyes', 2500);
        $this->insertPaidPaymentSchedule($paymentId, $firstScheduleId);
        $this->insertPaidPaymentSchedule($paymentId, $secondScheduleId);

        $otherLoanId = $this->insertLoan($debtorId);
        $otherScheduleId = $this->insertPaymentSchedule($otherLoanId, '2026-03-15');
        $this->insertPaidPaymentSchedule(
            $this->insertPayment(800002, '2026-03-15 10:30:00', 'Ana Reyes', 1200),
            $otherScheduleId,
        );

        $response = $this->get(route('loans.show', $loanId));

        $response->assertOk()
            ->assertViewIs('loans.show')
            ->assertSeeText('Loan #'.$loanId)
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('weekly')
            ->assertSeeText('₱10,000.00')
            ->assertSeeText('Date')
            ->assertSeeText('OR No')
            ->assertSeeText('Payee')
            ->assertSeeText('Amount')
            ->assertSeeText('2026-03-08')
            ->assertSeeText('800001')
            ->assertSeeText('₱2,500.00')
            ->assertDontSeeText('800002');

        $this->assertCount(1, $response->viewData('payments'));
    }

    public function test_the_view_page_returns_not_found_for_a_missing_loan(): void
    {
        $this->get(route('loans.show', 1))->assertNotFound();
    }

    private function insertDebtor(): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => 'Ana',
            'lname' => 'Reyes',
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => 'ana@example.test',
            'cell_no' => '09000000001',
            'reference' => 'Leo Reyes',
            'reference_no' => '09000000002',
            'occupation' => 'Teacher',
            'credit_limit' => 30000,
        ]);
    }

    private function insertLoan(int $debtorId): int
    {
        return DB::table('loans')->insertGetId([
            'debtor_id' => $debtorId,
            'type' => 'weekly',
            'principal' => 10000,
            'terms' => 20,
            'interest_rate' => 15,
            'start_date' => '2026-01-01',
            'end_date' => '2026-05-21',
            'status' => 'approved',
            'release_date' => '2026-01-01',
        ]);
    }

    private function insertPaymentSchedule(int $loanId, string $date): int
    {
        return DB::table('payment_schedules')->insertGetId([
            'loan_id' => $loanId,
            'date' => $date,
            'payable' => 1250,
            'principal' => 1000,
            'interest' => 250,
            'balance' => 0,
        ]);
    }

    private function insertPayment(int $receiptNumber, string $paidAt, string $payor, int $amount): int
    {
        return DB::table('payments')->insertGetId([
            'receipt_no' => $receiptNumber,
            'paid_at' => $paidAt,
            'method' => 'cash',
            'amount' => $amount,
            'payor' => $payor,
        ]);
    }

    private function insertPaidPaymentSchedule(int $paymentId, int $paymentScheduleId): void
    {
        DB::table('paid_payment_schedules')->insert([
            'payment_id' => $paymentId,
            'payment_schedule_id' => $paymentScheduleId,
            'amount' => 1250,
            'principal' => 1000,
            'interest' => 250,
        ]);
    }
}
