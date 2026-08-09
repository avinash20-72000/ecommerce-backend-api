<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()
            ->addresses()
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Addresses retrieved successfully',
            'data' => AddressResource::collection($addresses),
        ]);
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $user = $request->user();

        $isDefault = $request->boolean('is_default');

        $hasAddresses = $user->addresses()->exists();

        if (!$hasAddresses) {
            $isDefault = true;
        }

        DB::transaction(function () use ($user, $request, $isDefault) {
            if ($isDefault) {
                $user->addresses()->update([
                    'is_default' => false,
                ]);
            }

            $user->addresses()->create([
                'name' => $request->name,
                'phone' => $request->phone,
                'address_line_1' => $request->address_line_1,
                'address_line_2' => $request->address_line_2,
                'city' => $request->city,
                'state' => $request->state,
                'postal_code' => $request->postal_code,
                'country' => $request->country,
                'is_default' => $isDefault,
            ]);
        });

        $address = $user->addresses()->latest('id')->first();

        return response()->json([
            'success' => true,
            'message' => 'Address created successfully',
            'data' => new AddressResource($address),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $address = $request->user()
            ->addresses()
            ->find($id);

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found',
                'errors' => [],
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Address retrieved successfully',
            'data' => new AddressResource($address),
        ]);
    }

    public function update(
        AddressRequest $request,
        int $id
    ): JsonResponse {
        $user = $request->user();

        $address = $user->addresses()->find($id);

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found',
                'errors' => [],
            ], 404);
        }

        $isDefault = $request->boolean('is_default');

        DB::transaction(function () use (
            $user,
            $request,
            $address,
            $isDefault
        ) {
            if ($isDefault) {
                $user->addresses()
                    ->where('id', '!=', $address->id)
                    ->update([
                        'is_default' => false,
                    ]);
            }

            $address->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'address_line_1' => $request->address_line_1,
                'address_line_2' => $request->address_line_2,
                'city' => $request->city,
                'state' => $request->state,
                'postal_code' => $request->postal_code,
                'country' => $request->country,
                'is_default' => $isDefault,
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Address updated successfully',
            'data' => new AddressResource($address->fresh()),
        ]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $address = $user->addresses()->find($id);

        if (!$address) {
            return response()->json([
                'success' => false,
                'message' => 'Address not found',
                'errors' => [],
            ], 404);
        }

        $wasDefault = $address->is_default;

        $address->delete();

        /*
         * If the deleted address was the default,
         * make the newest remaining address default.
         */
        if ($wasDefault) {
            $newDefaultAddress = $user->addresses()
                ->latest('id')
                ->first();

            if ($newDefaultAddress) {
                $newDefaultAddress->update([
                    'is_default' => true,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Address deleted successfully',
            'data' => [],
        ]);
    }
}
