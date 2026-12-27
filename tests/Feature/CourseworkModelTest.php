<?php

namespace Tests\Feature;

use App\Models\AccountingDocument;
use App\Models\AccountingItem;
use App\Models\User;
use App\Models\VisaInquiry;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseworkModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_exercises_document_items_and_inquiry_assignees(): void
    {
        $this->app->instance('env', 'local');
        config(['seeding.admin_password' => 'test-demo-password']);
        $this->seed(LocalDemoSeeder::class);

        $employee = User::whereUsername('demo-employee')->firstOrFail();
        $inquiry = $employee->followedUpInquiries()->firstOrFail();
        $this->assertInstanceOf(VisaInquiry::class, $inquiry);
        $this->assertTrue($inquiry->followedUpBy->is($employee));

        $item = AccountingItem::whereSku('DEMO-AIRFARE')->firstOrFail();
        $this->assertCount(2, $item->documents);
        $document = AccountingDocument::where('kind', 'invoice')->firstOrFail();
        $this->assertTrue($document->items->firstOrFail()->is($item));
        $this->assertSame(1, (int) $document->items->firstOrFail()->pivot->quantity);
    }
}
