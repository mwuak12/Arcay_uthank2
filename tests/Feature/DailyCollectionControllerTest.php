<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyCollectionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_search_shows_only_payments_from_the_selected_day_with_allocations(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);
        $paymentScheduleId = $this->insertPaymentSchedule($loanId);
        $includedPaymentId = $this->insertPayment(5001, '2026-11-23 00:00:00', '210.00');
        $latePaymentId = $this->insertPayment(5002, '2026-11-23 23:59:59', '75.00');
        $this->insertPayment(5003, '2026-11-24 00:00:00', '99.00');
        $this->insertPaymentAllocation($includedPaymentId, $paymentScheduleId);

        $response = $this->get(route('daily-collections.index', ['date' => '2026-11-23']));

        $response->assertOk()
            ->assertViewIs('daily-collections.index')
            ->assertSeeText('Collections for November 23, 2026')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Loan ID')
            ->assertSeeText((string) $loanId)
            ->assertSeeText('2026-11-23')
            ->assertSeeText('balance ₱0.00');

        $payments = $response->viewData('payments');
        $this->assertCount(2, $payments);
        $this->assertSame([$includedPaymentId, $latePaymentId], $payments->pluck('id')->all());
    }

    public function test_page_prompts_for_a_date_instead_of_showing_all_payments(): void
    {
        $this->withoutVite();
        $this->insertPayment(6001, '2026-11-23 09:05:55', '300.00');

        $response = $this->get(route('daily-collections.index'));

        $response->assertOk()
            ->assertSeeText('Select a date to view that day’s collections.')
            ->assertDontSeeText('6001');
        $this->assertCount(0, $response->viewData('payments'));
    }

    public function test_search_rejects_dates_not_in_year_month_day_format(): void
    {
        $response = $this->get(route('daily-collections.index', ['date' => 'November 23, 2026']));

        $response->assertSessionHasErrors('date');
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
            'type' => 'daily',
            'principal' => 1000,
            'terms' => 2,
            'interest_rate' => 12,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'status' => 'approved',
            'release_date' => '2026-11-01',
        ]);
    }

    private function insertPaymentSchedule(int $loanId): int
    {
        return DB::table('payment_schedules')->insertGetId([
            'loan_id' => $loanId,
            'date' => '2026-11-23',
            'payable' => 210,
            'principal' => 180,
            'interest' => 30,
            'balance' => 0,
        ]);
    }

    private function insertPayment(int $receiptNumber, string $paidAt, string $amount): int
    {
        return DB::table('payments')->insertGetId([
            'receipt_no' => $receiptNumber,
            'paid_at' => $paidAt,
            'method' => 'cash',
            'amount' => $amount,
            'payor' => 'Ana Reyes',
        ]);
    }

    private function insertPaymentAllocation(int $paymentId, int $paymentScheduleId): void
    {
        DB::table('paid_payment_schedules')->insert([
            'payment_id' => $paymentId,
            'payment_schedule_id' => $paymentScheduleId,
            'amount' => 210,
            'principal' => 180,
            'interest' => 30,
        ]);
    }
}
