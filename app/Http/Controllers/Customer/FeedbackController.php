<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Actions\Feedback\CreateFeedback;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreFeedbackRequest;
use App\Models\Customer;
use App\Models\ServiceRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class FeedbackController extends Controller
{
    public function create(Request $request, ServiceRequest $serviceRequest): View
    {
        $this->ownServiceRequest($request->user('customer'), $serviceRequest);

        $serviceRequest->load(['feedbacks', 'feedback', 'status', 'serviceType']);

        return view('customer.feedback.create', [
            'title' => 'Feedback '.$serviceRequest->request_number,
            'serviceRequest' => $serviceRequest,
            'canSubmit' => $serviceRequest->canAcceptFeedback(),
        ]);
    }

    public function store(
        StoreFeedbackRequest $request,
        ServiceRequest $serviceRequest,
        CreateFeedback $createFeedback,
    ): RedirectResponse {
        $customer = $this->ownServiceRequest($request->user('customer'), $serviceRequest);

        try {
            $createFeedback->execute($customer, $serviceRequest, $request->payload());
        } catch (InvalidArgumentException $exception) {
            if ($exception->getMessage() === 'Service request does not belong to the customer.') {
                abort(404);
            }

            return redirect()
                ->route('customer.service-requests.feedback.create', $serviceRequest)
                ->withErrors(['feedback' => $exception->getMessage()]);
        }

        return redirect()
            ->route('customer.service-requests.feedback.create', $serviceRequest)
            ->with('status', 'بازخورد ثبت شد.');
    }

    private function ownServiceRequest(mixed $customer, ServiceRequest $serviceRequest): Customer
    {
        if (! $customer instanceof Customer || $serviceRequest->customer_id !== $customer->id) {
            abort(404);
        }

        return $customer;
    }
}
