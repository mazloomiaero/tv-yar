<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Events\FeedbackSubmitted;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\ServiceRequest;
use App\Models\ServiceStatus;
use App\Support\ClosedServiceStatus;
use App\Support\RoleName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeedbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRbac();
    }

    public function test_customer_submits_score_and_comment_for_own_completed_service_request(): void
    {
        Event::fake([FeedbackSubmitted::class]);

        $customer = Customer::factory()->create();
        $serviceRequest = $this->completedServiceRequest($customer);

        $this->actingAs($customer, 'customer')
            ->post(route('customer.service-requests.feedback.store', $serviceRequest), [
                'score' => '8',
                'comment' => 'On time.',
            ])
            ->assertRedirect(route('customer.service-requests.feedback.create', $serviceRequest));

        $feedback = Feedback::query()->first();
        $this->assertNotNull($feedback);
        $this->assertSame($serviceRequest->id, $feedback->service_request_id);
        $this->assertSame('8', $feedback->score);
        $this->assertSame('On time.', $feedback->comment);

        Event::assertDispatched(
            FeedbackSubmitted::class,
            fn (FeedbackSubmitted $event): bool => $event->feedbackId === $feedback->id,
        );
    }

    public function test_customer_cannot_submit_feedback_before_services_completed(): void
    {
        $customer = Customer::factory()->create();
        $serviceRequest = ServiceRequest::factory()->create(['customer_id' => $customer->id]);

        $this->actingAs($customer, 'customer')
            ->from(route('customer.service-requests.feedback.create', $serviceRequest))
            ->post(route('customer.service-requests.feedback.store', $serviceRequest), [
                'score' => '8',
                'comment' => 'Too early',
            ])
            ->assertRedirect(route('customer.service-requests.feedback.create', $serviceRequest))
            ->assertSessionHasErrors('feedback');

        $this->assertSame(0, Feedback::query()->count());
    }

    public function test_customer_cannot_submit_a_second_feedback_for_same_request(): void
    {
        $customer = Customer::factory()->create();
        $serviceRequest = $this->completedServiceRequest($customer);
        Feedback::factory()->create([
            'service_request_id' => $serviceRequest->id,
            'score' => '7',
            'comment' => 'First',
        ]);

        $this->actingAs($customer, 'customer')
            ->from(route('customer.service-requests.feedback.create', $serviceRequest))
            ->post(route('customer.service-requests.feedback.store', $serviceRequest), [
                'score' => '9',
                'comment' => 'Second',
            ])
            ->assertRedirect(route('customer.service-requests.feedback.create', $serviceRequest))
            ->assertSessionHasErrors('feedback');

        $this->assertSame(1, Feedback::query()->count());
        $this->assertSame('7', Feedback::query()->first()?->score);
    }

    public function test_customer_cannot_submit_feedback_for_another_customers_request(): void
    {
        $owner = Customer::factory()->create();
        $other = Customer::factory()->create();
        $serviceRequest = $this->completedServiceRequest($owner);

        $this->actingAs($other, 'customer')
            ->post(route('customer.service-requests.feedback.store', $serviceRequest), [
                'score' => '8',
                'comment' => 'Nope',
            ])
            ->assertNotFound();

        $this->assertSame(0, Feedback::query()->count());
    }

    public function test_guest_is_redirected_from_customer_feedback(): void
    {
        $serviceRequest = ServiceRequest::factory()->create();

        $this->get(route('customer.service-requests.feedback.create', $serviceRequest))
            ->assertRedirect(route('customer.login'));
    }

    public function test_score_is_required(): void
    {
        $customer = Customer::factory()->create();
        $serviceRequest = $this->completedServiceRequest($customer);

        $this->actingAs($customer, 'customer')
            ->from(route('customer.service-requests.feedback.create', $serviceRequest))
            ->post(route('customer.service-requests.feedback.store', $serviceRequest), [
                'comment' => 'Missing score',
            ])
            ->assertRedirect(route('customer.service-requests.feedback.create', $serviceRequest))
            ->assertSessionHasErrors('score');
    }

    #[DataProvider('invalidScores')]
    public function test_score_must_be_between_one_and_ten(string $score): void
    {
        $customer = Customer::factory()->create();
        $serviceRequest = $this->completedServiceRequest($customer);

        $this->actingAs($customer, 'customer')
            ->from(route('customer.service-requests.feedback.create', $serviceRequest))
            ->post(route('customer.service-requests.feedback.store', $serviceRequest), [
                'score' => $score,
                'comment' => 'Invalid scale',
            ])
            ->assertRedirect(route('customer.service-requests.feedback.create', $serviceRequest))
            ->assertSessionHasErrors('score');

        $this->assertSame(0, Feedback::query()->count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidScores(): array
    {
        return [
            'zero' => ['0'],
            'eleven' => ['11'],
            'text' => ['good'],
        ];
    }

    public function test_feedback_create_page_shows_form_only_when_services_completed(): void
    {
        $customer = Customer::factory()->create();
        $openRequest = ServiceRequest::factory()->create(['customer_id' => $customer->id]);
        $completedRequest = $this->completedServiceRequest($customer);

        $this->actingAs($customer, 'customer')
            ->get(route('customer.service-requests.feedback.create', $openRequest))
            ->assertOk()
            ->assertSee('بازخورد فقط پس از وضعیت')
            ->assertDontSee('aria-label="امتیاز از ۱ تا ۱۰"', false);

        $this->actingAs($customer, 'customer')
            ->get(route('customer.service-requests.feedback.create', $completedRequest))
            ->assertOk()
            ->assertSee('امتیاز از ۱ تا ۱۰', false)
            ->assertSee('value="10"', false);
    }

    public function test_operator_can_view_feedback_and_technician_cannot(): void
    {
        $feedback = Feedback::factory()->create(['score' => '9', 'comment' => 'Fine']);

        $operator = $this->staffUser(RoleName::Operator);
        $this->actingAs($operator)
            ->get(route('operator.feedback.index'))
            ->assertOk()
            ->assertSee('9');

        $this->actingAs($operator)
            ->get(route('operator.feedback.show', $feedback))
            ->assertOk()
            ->assertSee('Fine');

        $technician = $this->staffUser(RoleName::Technician);
        $this->assertFalse($technician->can('viewAny', Feedback::class));
        $this->actingAs($technician)
            ->get(route('operator.feedback.index'))
            ->assertForbidden();
    }

    private function completedServiceRequest(Customer $customer): ServiceRequest
    {
        $status = ServiceStatus::query()->firstOrCreate(
            ['code' => ClosedServiceStatus::CODE],
            [
                'name' => ClosedServiceStatus::NAME,
                'is_system' => true,
            ],
        );

        if ($status->name !== ClosedServiceStatus::NAME) {
            $status->forceFill(['name' => ClosedServiceStatus::NAME, 'is_system' => true])->save();
        }

        return ServiceRequest::factory()->create([
            'customer_id' => $customer->id,
            'status_id' => $status->id,
        ]);
    }
}
