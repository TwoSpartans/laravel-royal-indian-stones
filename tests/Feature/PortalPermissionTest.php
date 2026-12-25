<?php

namespace Tests\Feature;

use App\Models\EmployeeDocument;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SignsInToPortal;
use Tests\TestCase;

class PortalPermissionTest extends TestCase
{
    use RefreshDatabase;
    use SignsInToPortal;

    public function test_a_manager_cannot_change_the_employer_another_manager_or_themselves(): void
    {
        $employer = User::factory()->employer()->create();
        $manager = User::factory()->manager()->create();
        $otherManager = User::factory()->manager()->create();

        foreach ([$employer, $otherManager, $manager] as $subject) {
            $payload = $this->employmentPayload($subject, ['employment_status' => 'offboarded']);
            $this->signIn($manager)->put(route('portal.people.update', $subject), $payload)->assertForbidden();
            $this->assertNull($subject->fresh()->deactivated_at);
        }

        $this->signIn($manager)->post(route('portal.people.balances.update', $manager), [
            'leave_type_id' => LeaveBalance::query()->where('user_id', $manager->id)->value('leave_type_id'),
            'allocated' => 200,
        ])->assertForbidden();
    }

    public function test_a_manager_can_still_edit_an_employee(): void
    {
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee($manager)->create();

        $this->signIn($manager)
            ->put(route('portal.people.update', $employee), $this->employmentPayload($employee, [
                'job_title' => 'Slab inspector',
                'manager_id' => $manager->id,
            ]))
            ->assertRedirect(route('portal.people.show', $employee));

        $this->assertSame('Slab inspector', $employee->profile->fresh()->job_title);
    }

    public function test_a_manager_cannot_reactivate_a_former_employer(): void
    {
        $formerEmployer = User::factory()->employer()->deactivated()->create();
        $manager = User::factory()->manager()->create();

        $this->signIn($manager)->post(route('portal.people.reactivate', $formerEmployer))->assertForbidden();

        $this->assertNotNull($formerEmployer->fresh()->deactivated_at);
    }

    public function test_an_invited_manager_does_not_get_sections_the_inviting_manager_lacks(): void
    {
        Mail::fake();
        $manager = User::factory()->manager()->create();
        $manager->profile->forceFill(['visible_sections' => ['people', 'leave']])->save();

        $this->signIn($manager)->post(route('portal.people.store'), $this->employmentPayload($manager, [
            'email' => 'second@example.com',
        ]))->assertRedirect();

        $invited = User::query()->where('email', 'second@example.com')->firstOrFail();
        $this->assertEqualsCanonicalizing(['people', 'leave'], $invited->profile->visible_sections);
        $this->assertFalse($invited->is_site_admin);
    }

    public function test_staff_documents_need_the_people_section(): void
    {
        Storage::fake('portal');
        $employer = User::factory()->employer()->create();
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee($manager)->create();
        $employeeDocument = $this->documentFor($employee);
        $employerDocument = $this->documentFor($employer);

        $this->signIn($manager)->get(route('portal.documents.download', $employeeDocument))->assertOk();
        $this->signIn($manager)->get(route('portal.documents.download', $employerDocument))->assertNotFound();
        $this->signIn($employee)->get(route('portal.documents.download', $employeeDocument))->assertOk();

        $manager->profile->forceFill(['visible_sections' => ['attendance', 'leave']])->save();
        $this->signIn($manager->fresh())->get(route('portal.documents.download', $employeeDocument))->assertNotFound();
    }

    public function test_a_confirmed_authenticator_cannot_be_replaced_with_the_password_alone(): void
    {
        $employer = User::factory()->employer()->create();
        $secret = $employer->mfa_secret;

        $this->actingAs($employer)->get(route('portal.mfa.setup'))->assertRedirect(route('portal.mfa.challenge'));
        $this->actingAs($employer)->withSession(['portal.mfa_pending' => 'JBSWY3DPEHPK3PXP'])
            ->post(route('portal.mfa.confirm'), ['code' => '123456'])
            ->assertRedirect(route('portal.mfa.challenge'));
        $this->assertSame($secret, $employer->fresh()->mfa_secret);

        $this->signIn($employer)->get(route('portal.mfa.setup'))->assertOk();
    }

    public function test_changing_the_email_field_does_not_reset_the_authenticator_limit(): void
    {
        $employer = User::factory()->employer()->create();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($employer)
                ->post(route('portal.mfa.verify'), ['code' => '000000', 'email' => "guess{$attempt}@example.com"])
                ->assertRedirect();
        }

        $this->actingAs($employer)
            ->post(route('portal.mfa.verify'), ['code' => '000000', 'email' => 'guess6@example.com'])
            ->assertTooManyRequests();
    }

    public function test_leave_keeps_working_in_a_new_year_with_the_standard_allowance(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        $manager = User::factory()->manager()->create();
        $employee = User::factory()->employee($manager)->create();

        $this->signIn($employee)->post(route('portal.leave.store'), $this->leavePayload('2027-01-05'))->assertSessionHasNoErrors();
        $this->travelTo('2027-01-04 10:00:00');
        $this->signIn($employee)->get(route('portal.leave.index'))->assertOk()->assertSee('31 of 31 days left');

        $request = LeaveRequest::query()->where('user_id', $employee->id)->firstOrFail();
        $this->signIn($manager)->post(route('portal.leave.decide', $request), ['decision' => 'approved'])->assertSessionHasNoErrors();

        $this->assertSame(1.0, (float) LeaveBalance::query()->where('user_id', $employee->id)->where('year', 2027)->value('used'));
        $this->assertSame(0.0, (float) LeaveBalance::query()->where('user_id', $employee->id)->where('year', 2026)->value('used'));
    }

    public function test_viewing_leave_in_a_new_year_does_not_write_a_balance(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        $employee = User::factory()->employee()->create();
        $this->travelTo('2027-01-04 10:00:00');

        $this->signIn($employee)->get(route('portal.home'))->assertOk()->assertSee('31 of 31 days left');

        $this->assertDatabaseMissing('leave_balances', ['user_id' => $employee->id, 'year' => 2027]);
    }

    public function test_leave_outside_this_year_and_next_year_does_not_open_a_balance(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        $employee = User::factory()->employee()->create();

        $this->signIn($employee)->post(route('portal.leave.store'), $this->leavePayload('2029-01-09'))->assertSessionHasErrors('ends_on');

        $this->assertDatabaseMissing('leave_balances', ['user_id' => $employee->id, 'year' => 2029]);
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function employmentPayload(User $person, array $changes = []): array
    {
        $profile = $person->profile;

        return array_merge([
            'name' => $person->name,
            'email' => $person->email,
            'portal_role' => $person->portal_role->value,
            'job_title' => $profile->job_title,
            'department_id' => $profile->department_id,
            'work_location_id' => $profile->work_location_id,
            'shift_id' => $profile->shift_id,
            'joined_on' => $profile->joined_on->toDateString(),
            'employment_status' => $profile->employment_status->value,
        ], $changes);
    }

    /**
     * @return array{starts_on: string, ends_on: string, reason: string}
     */
    private function leavePayload(string $day): array
    {
        return ['starts_on' => $day, 'ends_on' => $day, 'reason' => 'Family visit'];
    }

    private function documentFor(User $owner): EmployeeDocument
    {
        $path = "documents/{$owner->id}/passport.pdf";
        Storage::disk('portal')->put($path, 'scan');

        return EmployeeDocument::query()->create([
            'user_id' => $owner->id,
            'category' => 'identity',
            'title' => 'Passport',
            'path' => $path,
            'original_name' => 'passport.pdf',
            'uploaded_by' => $owner->id,
        ]);
    }
}
