<?php

namespace Database\Seeders;

use App\Accounting\Documents;
use App\Accounting\Ledger;
use App\Accounting\Payments;
use App\Models\User;
use App\Models\VisaInquiry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('seeding.admin_password');
        if (! app()->isLocal() || DB::getDriverName() !== 'sqlite' || ! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Local demo seeding requires a local SQLite database and a SEED_ADMIN_PASSWORD of at least 12 characters.');
        }

        DB::transaction(function () use ($password): void {
            $admin = User::firstOrCreate(['username' => 'admin'], [
                'password' => Hash::make($password),
                'full_name' => 'Local Administrator',
                'role' => 'admin',
                'accounting_role' => 'super_admin',
            ]);

            foreach (['demo-employee' => 'employee', 'demo-viewer' => 'viewer'] as $username => $role) {
                User::firstOrCreate(['username' => $username], [
                    'password' => Hash::make($password),
                    'full_name' => 'Demo '.ucfirst($role),
                    'role' => 'staff',
                    'accounting_role' => $role,
                ]);
            }

            $employee = User::where('username', 'demo-employee')->firstOrFail();
            VisaInquiry::firstOrCreate(['reference_number' => 'REF-DEMO-LG-001'], [
                'applicant_name' => 'Demo Traveler',
                'phone' => '+12025550123',
                'country' => 'United Kingdom',
                'visa_type' => 'Tourism',
                'follow_up_status' => 'contacted',
                'followed_up_at' => now(),
                'followed_up_by' => $employee->id,
            ]);

            $customerId = $this->seedRecord('customers',
                ['email' => 'traveler@example.test'],
                ['name' => 'Demo Traveler', 'role' => 'customer'],
            );
            $supplierId = $this->seedRecord('suppliers',
                ['email' => 'airline@example.test'],
                ['company_name' => 'Demo Airways', 'type' => 'airline'],
            );

            $this->seedRecord('tickets', ['ticket_number' => 'DEMO-LG-001'], [
                'date' => today()->toDateString(),
                'customer_id' => $customerId,
                'customer_role' => 'customer',
                'passenger_name' => 'Demo Traveler',
                'airline' => 'Demo Airways',
                'route' => 'Erbil to Istanbul',
                'travel_date' => today()->addWeeks(2)->toDateString(),
                'supplier_id' => $supplierId,
                'sale_price' => 320,
                'cost_price' => 260,
                'profit' => 60,
            ]);

            $this->seedRecord('visa_services', ['service_key' => 'demo-uk-visitor'], [
                'country' => 'United Kingdom',
                'category' => 'Tourist',
                'service_name' => 'Demo visitor visa assistance',
                'description' => 'Sample catalogue entry for local testing.',
                'base_price' => 150,
            ]);

            $customerParty = $this->seedRecord('acct_parties', ['kind' => 'customer', 'legacy_id' => $customerId], [
                'name' => 'Demo Traveler', 'email' => 'traveler@example.test', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $supplierParty = $this->seedRecord('acct_parties', ['kind' => 'supplier', 'legacy_id' => $supplierId], [
                'name' => 'Demo Airways', 'email' => 'airline@example.test', 'created_at' => now(), 'updated_at' => now(),
            ]);

            $itemId = $this->seedRecord('acct_items', ['sku' => 'DEMO-AIRFARE'], [
                'name' => 'Demo airfare', 'kind' => 'service', 'currency' => 'USD', 'sale_price' => 32000,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->postDemoDocument($admin->id, $customerParty, $itemId, 'invoice', 'Demo Erbil to Istanbul flight', '320', '150');
            $this->postDemoDocument($admin->id, $supplierParty, $itemId, 'bill', 'Demo airfare from Demo Airways', '260');
        });
    }

    private function postDemoDocument(int $adminId, int $partyId, int $itemId, string $kind, string $description, string $price, ?string $received = null): void
    {
        $notes = 'Local demo: '.$description;
        if (DB::table('acct_documents')->where(['party_id' => $partyId, 'kind' => $kind, 'notes' => $notes])->exists()) {
            return;
        }

        $date = today()->toDateString();
        $documents = app(Documents::class);
        $id = $documents->save([
            'kind' => $kind,
            'party_id' => $partyId,
            'date' => $date,
            'due_date' => today()->addWeeks(2)->toDateString(),
            'currency' => 'USD',
            'notes' => $notes,
            'lines' => [['item_id' => $itemId, 'description' => $description, 'quantity' => 1, 'unit_price' => $price]],
        ], $adminId);
        $documents->post($id, $adminId);

        if ($received !== null) {
            app(Payments::class)->post([
                'kind' => 'customer_receipt',
                'party_id' => $partyId,
                'date' => $date,
                'currency' => 'USD',
                'parts' => [['account_id' => app(Ledger::class)->account('cash', 'USD'), 'amount' => $received]],
                'allocations' => [['document_id' => $id, 'amount' => $received]],
            ], $adminId);
        }
    }

    private function seedRecord(string $table, array $lookup, array $values): int
    {
        return DB::table($table)->where($lookup)->value('id')
            ?? DB::table($table)->insertGetId($lookup + $values);
    }
}
