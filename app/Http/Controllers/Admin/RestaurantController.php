<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRestaurantRequest;
use App\Http\Requests\Admin\UpdateRestaurantRequest;
use App\Models\Tenant;
use App\Services\Restaurant\RestaurantCreationVerificationService;
use App\Services\Restaurant\RestaurantOtpVerificationResult;
use App\Services\Restaurant\RestaurantService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RestaurantController extends Controller
{
    public function index(RestaurantService $restaurants, SubscriptionService $subscriptions): View
    {
        $restaurantList = $restaurants->allForAdmin();

        return view('admin.restaurants.index', [
            'restaurants' => $restaurantList,
            'subscriptionSummaries' => $subscriptions->summariesForTenants(
                $restaurantList->pluck('id')->all(),
            ),
        ]);
    }

    public function create(SubscriptionService $subscriptions): View
    {
        return view('admin.restaurants.create', [
            'planPrices' => $subscriptions->selectablePrices(),
        ]);
    }

    public function edit(Tenant $tenant): View
    {
        return view('admin.restaurants.edit', [
            'restaurant' => $tenant,
            'owner' => $tenant->users()->firstOrFail(),
        ]);
    }

    public function update(
        UpdateRestaurantRequest $request,
        Tenant $tenant,
        RestaurantService $restaurants,
    ): RedirectResponse {
        $restaurants->updateDetails($tenant, $request->validated());

        return redirect()->route('admin.restaurants.index')
            ->with('status', 'Restaurant details updated.');
    }

    public function updateStatus(Request $request, Tenant $tenant, RestaurantService $restaurants): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $isActive = (bool) $validated['is_active'];

        $restaurants->setActive($tenant, $isActive);

        return redirect()->route('admin.restaurants.index')
            ->with('status', $isActive ? 'Restaurant activated.' : 'Restaurant deactivated.');
    }

    public function verify(Request $request, RestaurantCreationVerificationService $verification): View|RedirectResponse
    {
        $verificationId = $request->session()->get('pending_restaurant_verification_id');
        if (! is_string($verificationId)) {
            return redirect()->route('admin.restaurants.create')
                ->withErrors(['otp' => 'Submit the restaurant details to request a verification code.']);
        }

        $restaurantName = $verification->restaurantNameFor(
            $verificationId,
            (int) $request->user()->getAuthIdentifier(),
        );

        if ($restaurantName === null) {
            $request->session()->forget('pending_restaurant_verification_id');

            return redirect()->route('admin.restaurants.create')
                ->withErrors(['otp' => 'The verification code expired. Submit the restaurant details again.']);
        }

        return view('admin.restaurants.verify', [
            'restaurantName' => $restaurantName,
            'expiresIn' => RestaurantCreationVerificationService::OTP_EXPIRY_MINUTES,
        ]);
    }

    public function store(
        StoreRestaurantRequest $request,
        RestaurantCreationVerificationService $verification,
    ): RedirectResponse {
        try {
            $verificationId = $verification->start(
                $request->validated(),
                (int) $request->user()->getAuthIdentifier(),
            );
        } catch (TransportExceptionInterface $exception) {
            Log::error('Could not send restaurant creation approval code.', [
                'admin_user_id' => $request->user()->getAuthIdentifier(),
                'exception' => $exception,
            ]);

            return redirect()->route('admin.restaurants.create')
                ->withErrors(['email' => 'The approval code could not be emailed. No restaurant was created. Please try again.']);
        }

        $request->session()->put('pending_restaurant_verification_id', $verificationId);

        return redirect()->route('admin.restaurants.verify')
            ->with('status', 'A verification code was emailed to the platform owner.');
    }

    public function verifyCode(
        Request $request,
        RestaurantCreationVerificationService $verification,
    ): RedirectResponse {
        $validator = Validator::make($request->all(), [
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $verificationId = $request->session()->get('pending_restaurant_verification_id');
        if (! is_string($verificationId)) {
            return redirect()->route('admin.restaurants.create')
                ->withErrors(['otp' => 'Submit the restaurant details to request a new verification code.']);
        }

        $result = $verification->verifyAndQueue(
            $verificationId,
            (int) $request->user()->getAuthIdentifier(),
            $validator->validated()['otp'],
        );

        if ($result === RestaurantOtpVerificationResult::InvalidCode) {
            return back()->withErrors(['otp' => 'The verification code is incorrect.']);
        }

        if ($result === RestaurantOtpVerificationResult::Expired) {
            $request->session()->forget('pending_restaurant_verification_id');

            return redirect()->route('admin.restaurants.create')
                ->withErrors(['otp' => 'The verification code expired. Submit the restaurant details again.']);
        }

        if ($result === RestaurantOtpVerificationResult::AttemptsExceeded) {
            $request->session()->forget('pending_restaurant_verification_id');

            return redirect()->route('admin.restaurants.create')
                ->withErrors(['otp' => 'Too many incorrect codes. Submit the restaurant details again to restart.']);
        }

        $request->session()->forget('pending_restaurant_verification_id');

        return redirect()
            ->route('admin.restaurants.index')
            ->with('status', 'Restaurant setup has been queued. The owner will receive account details when setup is complete.');
    }
}
