<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DebtorControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_can_browse_debtors_and_find_the_view_link(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();

        $response = $this->get(route('debtors.index'));

        $response->assertOk()
            ->assertSeeText('Reyes, Ana')
            ->assertSeeText('Poblacion, Dauis, Bohol')
            ->assertSeeText('09000000001')
            ->assertSeeText('ID')
            ->assertSeeText('Name')
            ->assertSeeText('Address')
            ->assertSeeText('Phone')
            ->assertSeeText('Credit Limit')
            ->assertSee(route('debtors.show', $debtorId));
    }

    public function test_guests_can_browse_paginated_debtors(): void
    {
        $this->withoutVite();

        for ($number = 1; $number <= 26; $number++) {
            $this->insertDebtor($number);
        }

        $response = $this->get(route('debtors.index'));

        $response->assertOk()
            ->assertSeeText('Reyes, Ana')
            ->assertDontSeeText('Reyes, Ana 26')
            ->assertSee(route('debtors.index', ['page' => 2]));
    }

    public function test_guests_see_an_empty_state_when_there_are_no_debtors(): void
    {
        $this->withoutVite();

        $this->get(route('debtors.index'))
            ->assertOk()
            ->assertSeeText('No debtors to display.');
    }

    public function test_guests_can_view_debtor_details_and_related_loans(): void
    {
        $this->withoutVite();
        $debtorId = $this->insertDebtor();
        $loanId = $this->insertLoan($debtorId);

        $response = $this->get(route('debtors.show', $debtorId));

        $response->assertOk()
            ->assertViewIs('debtors.show')
            ->assertSeeText('Ana Reyes')
            ->assertSeeText('Poblacion, Dauis, Bohol')
            ->assertSeeText('09000000001')
            ->assertSeeText('₱30,000.00')
            ->assertSeeText('weekly')
            ->assertSeeText('₱10,000.00')
            ->assertSee(route('loans.show', $loanId));
    }

    public function test_the_view_page_returns_not_found_for_a_missing_debtor(): void
    {
        $this->get(route('debtors.show', 1))->assertNotFound();
    }

    private function insertDebtor(int $number = 1): int
    {
        return DB::table('debtors')->insertGetId([
            'fname' => $number === 1 ? 'Ana' : sprintf('Ana %02d', $number),
            'lname' => 'Reyes',
            'barangay' => 'Poblacion',
            'town' => 'Dauis',
            'province' => 'Bohol',
            'email' => sprintf('ana-%02d@example.test', $number),
            'cell_no' => sprintf('090000000%02d', $number),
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
}
