<?php

declare(strict_types=1);

namespace App\Actions\Feedback;

use App\Events\FeedbackSubmitted;
use App\Models\Customer;
use App\Models\Feedback;
use App\Models\ServiceRequest;
use App\Support\ClosedServiceStatus;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateFeedback
{
    /**
     * @param  array{score: string, comment?: string|null}  $attributes
     */
    public function execute(Customer $customer, ServiceRequest $serviceRequest, array $attributes): Feedback
    {
        if ($serviceRequest->customer_id !== $customer->id) {
            throw new InvalidArgumentException('Service request does not belong to the customer.');
        }

        $feedback = DB::transaction(function () use ($serviceRequest, $attributes): Feedback {
            /** @var ServiceRequest $locked */
            $locked = ServiceRequest::query()
                ->with('status')
                ->whereKey($serviceRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status?->code !== ClosedServiceStatus::CODE) {
                throw new InvalidArgumentException(
                    'بازخورد فقط پس از وضعیت «'.ClosedServiceStatus::NAME.'» قابل ثبت است.',
                );
            }

            if ($locked->feedbacks()->exists()) {
                throw new InvalidArgumentException('برای این درخواست قبلاً بازخورد ثبت شده است.');
            }

            return Feedback::query()->create([
                'service_request_id' => $locked->id,
                'score' => $attributes['score'],
                'comment' => $attributes['comment'] ?? null,
            ]);
        });

        FeedbackSubmitted::dispatch((int) $feedback->id);

        return $feedback;
    }
}
