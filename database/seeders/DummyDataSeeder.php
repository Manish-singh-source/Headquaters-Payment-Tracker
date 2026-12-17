<?php

namespace Database\Seeders;

use App\Models\Adjustment;
use App\Models\BankAccount;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Seeder;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = User::where('role', 'accounts')->first();
        $director = User::where('role', 'director')->first();
        $bank = BankAccount::first();

        // Update opening balance
        $bank->update([
            'opening_balance' => 500000,
            'opening_balance_date' => '2026-12-01',
        ]);

        // Payment 1 — PAID
        Payment::create([
            'payment_number'         => 'PAY-00001',
            'payment_date'           => '2026-12-10',
            'payee'                  => 'Sharma Construction Pvt Ltd',
            'description'            => 'Site work — Phase 1 completion',
            'amount_due'             => 150000,
            'amount_to_release'      => 125000,
            'remarks'                => 'Partial payment as per agreement',
            'status'                 => 'paid',
            'bank_account_id'        => $bank->id,
            'requested_by'           => $accounts->id,
            'approved_by'            => $director->id,
            'paid_by'                => $accounts->id,
            'approved_at'            => '2026-12-11 10:30:00',
            'paid_at'                => '2026-12-11 14:00:00',
            'utr_number'             => 'HDFC2612110045678',
            'payment_advice_generated' => false,
        ]);

        // Payment 2 — APPROVED (not paid yet)
        Payment::create([
            'payment_number'    => 'PAY-00002',
            'payment_date'      => '2026-12-14',
            'payee'             => 'Ravi Electricals',
            'description'       => 'Electrical fittings — Block B',
            'amount_due'        => 85000,
            'amount_to_release' => 85000,
            'remarks'           => 'Invoice #RE-2024-089',
            'status'            => 'approved',
            'bank_account_id'   => $bank->id,
            'requested_by'      => $accounts->id,
            'approved_by'       => $director->id,
            'approved_at'       => '2026-12-15 09:15:00',
        ]);

        // Payment 3 — PENDING
        Payment::create([
            'payment_number'    => 'PAY-00003',
            'payment_date'      => '2026-12-16',
            'payee'             => 'Mehta Cement Suppliers',
            'description'       => 'Cement supply — December batch',
            'amount_due'        => 62500,
            'amount_to_release' => 62500,
            'remarks'           => 'Urgent — site work pending',
            'status'            => 'pending',
            'bank_account_id'   => $bank->id,
            'requested_by'      => $accounts->id,
        ]);

        // Receipt 1
        Receipt::create([
            'receipt_number'   => 'REC-00001',
            'receipt_date'     => '2026-12-05',
            'debtor'           => 'Gupta Developers',
            'amount'           => 300000,
            'reference_number' => 'NEFT2612050012345',
            'remarks'          => 'Project advance payment',
            'bank_account_id'  => $bank->id,
            'created_by'       => $accounts->id,
        ]);

        // Receipt 2
        Receipt::create([
            'receipt_number'   => 'REC-00002',
            'receipt_date'     => '2026-12-12',
            'debtor'           => 'Jain Infrastructure Ltd',
            'amount'           => 175000,
            'reference_number' => 'RTGS2612120067890',
            'remarks'          => 'Milestone 2 payment received',
            'bank_account_id'  => $bank->id,
            'created_by'       => $accounts->id,
        ]);

        // Manual Adjustment
        Adjustment::create([
            'adjustment_date' => '2026-12-08',
            'type'            => 'debit',
            'amount'          => 1500,
            'description'     => 'Bank charges — NEFT fees',
            'bank_account_id' => $bank->id,
            'created_by'      => $accounts->id,
        ]);

        echo "Dummy data seeded successfully!\n";
    }
}
