<?php

namespace Tests\Feature;

use App\Models\CoursePurchase;
use App\Models\Level;
use App\Models\Payment;
use App\Models\PaymentRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Support\LmsWorld;
use Tests\TestCase;

class OpenSlotBackfillTest extends TestCase
{
    use LmsWorld;
    use RefreshDatabase;

    public function test_legacy_pending_rows_regain_an_open_slot_and_keep_catalog_guards(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher, ['slug' => 'legacy-open-slot', 'price' => 150]);
        $otherLevel = $this->withTranslations(Level::create([
            'name' => 'المستوى 2',
            'educational_stage_id' => $course->educational_stage_id,
            'level_number' => 2,
            'sort_order' => 2,
            'is_active' => true,
        ]), ['name' => 'المستوى 2'], ['name' => 'Level 2']);

        $purchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 150,
            'final_amount' => 150,
            'currency' => 'EGP',
            'payment_status' => 'pending',
            'payment_method' => 'instapay',
            'academic_year' => '2026/2027',
            'instructor_id' => $teacher->id,
            'open_slot' => null,
        ]);
        $stalePurchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 150,
            'final_amount' => 150,
            'currency' => 'EGP',
            'payment_status' => 'pending',
            'payment_method' => 'instapay',
            'academic_year' => '2026/2027',
            'instructor_id' => $teacher->id,
            'open_slot' => null,
        ]);
        $completedPurchase = CoursePurchase::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'purchase_type' => 'course',
            'amount' => 150,
            'final_amount' => 150,
            'currency' => 'EGP',
            'payment_status' => 'completed',
            'payment_method' => 'instapay',
            'academic_year' => '2025/2026',
            'instructor_id' => $teacher->id,
            'open_slot' => null,
        ]);

        $request = PaymentRequest::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'course_purchase_id' => $purchase->id,
            'status' => 'pending',
            'payment_method' => 'instapay',
            'raw_reference' => 'LEGACY-OPEN',
            'normalized_reference' => 'LEGACYOPEN',
            'amount' => 150,
            'open_slot' => null,
        ]);
        $rejected = PaymentRequest::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'status' => 'rejected',
            'payment_method' => 'instapay',
            'raw_reference' => 'LEGACY-REJECTED',
            'normalized_reference' => 'LEGACYREJECTED',
            'amount' => 150,
            'open_slot' => null,
        ]);

        $payment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'gateway' => 'fawry',
            'merchant_ref_num' => 'legacy-open-1',
            'amount' => 150,
            'currency' => 'EGP',
            'status' => 'pending',
            'open_slot' => null,
        ]);
        $stalePayment = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'gateway' => 'fawry',
            'merchant_ref_num' => 'legacy-open-2',
            'amount' => 150,
            'currency' => 'EGP',
            'status' => 'pending',
            'open_slot' => null,
        ]);

        Sanctum::actingAs($student);
        $this->getJson('/api/courses/slug/'.$course->slug)
            ->assertOk()
            ->assertJsonPath('data.pending_payment_request', null);

        $this->runBackfill();

        $this->assertSame('open', $request->fresh()->open_slot);
        $this->assertNull($rejected->fresh()->open_slot);
        $this->assertNull($payment->fresh()->open_slot);
        $this->assertSame('open', $stalePayment->fresh()->open_slot);
        $this->assertNull($purchase->fresh()->open_slot);
        $this->assertSame('open', $stalePurchase->fresh()->open_slot);
        $this->assertNull($completedPurchase->fresh()->open_slot);

        $this->getJson('/api/courses/slug/'.$course->slug)
            ->assertOk()
            ->assertJsonPath('data.pending_payment_request.id', $request->id);

        Sanctum::actingAs($teacher);
        $this->putJson('/api/courses/'.$course->id, ['level_id' => $otherLevel->id])
            ->assertStatus(422)
            ->assertJsonPath('message', api_message('stage_and_level_cannot_change_while_current_year_enrollments_or_unpaid_invoices_exist'));
    }

    public function test_backfill_leaves_an_already_open_payment_in_place(): void
    {
        $this->seedWorld();
        $teacher = $this->makeUser('teacher');
        $student = $this->makeUser('student');
        $course = $this->makeCourse($teacher);

        $open = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'gateway' => 'fawry',
            'merchant_ref_num' => 'already-open',
            'amount' => 100,
            'currency' => 'EGP',
            'status' => 'pending',
            'open_slot' => Payment::OPEN_SLOT,
        ]);
        $legacy = Payment::create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'academic_year' => '2026/2027',
            'gateway' => 'fawry',
            'merchant_ref_num' => 'legacy-null-slot',
            'amount' => 100,
            'currency' => 'EGP',
            'status' => 'pending',
            'open_slot' => null,
        ]);

        $this->runBackfill();

        $this->assertSame(Payment::OPEN_SLOT, $open->fresh()->open_slot);
        $this->assertNull($legacy->fresh()->open_slot);
    }

    private function runBackfill(): void
    {
        $migration = require database_path('migrations/2027_01_01_200000_backfill_pending_open_slots.php');
        $migration->up();
    }
}
