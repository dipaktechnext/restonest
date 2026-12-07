<?php
namespace App\Http\Controllers\Api\Customer;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Customer\StoreCustomerRequest;
use App\Http\Requests\Api\Customer\UpdateCustomerRequest;
use App\Http\Resources\Api\Customer\CustomerResource;
use App\Services\Api\Customer\CustomerService;
use Illuminate\Http\Request;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class CustomerController extends Controller
{
    use ApiResponse;
    /**
     * Display a listing of the resource.
     */
   
    public function index(Request $request, CustomerService $customerService): JsonResponse
    {
        $data = CustomerResource::collection($customerService->list())->resolve($request);
        return $this->successResponse($data);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCustomerRequest $request, CustomerService $customerService): JsonResponse
    {
        $customer = $customerService->create($request->validated());
        $data = (new CustomerResource($customer))->resolve($request);
        return $this->successResponse($data, Response::HTTP_CREATED);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $customer, CustomerService $customers): JsonResponse
    {
        $model = $customers->find($customer);

        if (! $model) {
            return $this->errorResponse('Customer not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new CustomerResource($model))->resolve($request));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        UpdateCustomerRequest $request,
        string $customer,
        CustomerService $customers,
    ): JsonResponse {
        $model = $customers->update($customer, $request->validated());

        if (! $model) {
            return $this->errorResponse('Customer not found.', Response::HTTP_NOT_FOUND);
        }

        return $this->successResponse((new CustomerResource($model))->resolve($request));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
