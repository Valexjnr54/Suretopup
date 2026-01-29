<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DataVariation;
use App\Models\CableVariation;
use Illuminate\Support\Facades\Validator;

class ServiceController extends Controller
{
    public function data_variations(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        try {
            $dataplans = DataVariation::where('availability', 'Available')
                ->orderBy('service_name')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Services retrieved successfully',
                'data' => [
                    'services' => $dataplans,
                    'total_services' => $dataplans->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Services retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve services',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function single_data_variation(Request $request, $id = null)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request
        $validator = Validator::make(['id' => $id ?? $request->id], [
            'id' => 'required|integer|exists:data_variations,id'
        ], [
            'id.exists' => 'Service not found'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $serviceId = $id ?? $request->id;
            $service = DataVariation::find($serviceId);

            if (!$service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found',
                    'error' => 'Service with ID ' . $serviceId . ' does not exist'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Service retrieved successfully',
                'data' => [
                    'service' => $service
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Service retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve service',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function update_data_variation(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request data
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:data_variations,id',
            'percentage_charge' => 'required|numeric|min:0|max:100'
        ], [
            'id.exists' => 'Service not found',
            'percentage_charge.min' => 'Percentage charge cannot be negative',
            'percentage_charge.max' => 'Percentage charge cannot exceed 100%'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $service = DataVariation::find($request->id);

            if (!$service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found',
                    'error' => 'Service with ID ' . $request->id . ' does not exist'
                ], 404);
            }

            $price = (float) $service->price;
            $percentageCharge = (float) $request->percentage_charge;
            
            // Calculate new payment price
            $paymentPrice = $price + ($percentageCharge / 100 * $price);
            
            // Store old values for response
            $oldValues = [
                'percentage_charge' => $service->percentage_charge,
                'payment_price' => $service->payment_price
            ];
            
            // Update service
            $service->percentage_charge = $percentageCharge;
            $service->payment_price = $paymentPrice;
            $service->save();

            return response()->json([
                'success' => true,
                'message' => 'Service pricing updated successfully',
                'data' => [
                    'service' => [
                        'id' => $service->id,
                        'service_name' => $service->service_name,
                        'base_price' => $price,
                        'old_percentage_charge' => $oldValues['percentage_charge'],
                        'new_percentage_charge' => $percentageCharge,
                        'old_payment_price' => $oldValues['payment_price'],
                        'new_payment_price' => $paymentPrice,
                        'price_difference' => $paymentPrice - $price
                    ],
                    'calculations' => [
                        'base_price' => $price,
                        'percentage_charge' => $percentageCharge . '%',
                        'charge_amount' => $percentageCharge / 100 * $price,
                        'final_price' => $paymentPrice
                    ],
                    'updated_at' => $service->updated_at
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Service update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update service pricing',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Get services by provider
    public function data_variation_by_provider(Request $request, $prov = null)
    {
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        $provider = $prov ?? $request->provider;

        try {
            $services = DataVariation::where('availability', 'Available')
                ->where('service_name', 'like', '%' . $provider . '%')
                ->orderBy('service_name')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Services for ' . $provider . ' retrieved successfully',
                'data' => [
                    'provider' => $provider,
                    'services' => $services,
                    'count' => $services->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Services by provider retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve services',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Bulk update services
    public function bulk_update_data_variation(Request $request)
    {
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'percentage_charge' => 'required|numeric|min:0|max:100',
            'service_ids' => 'required|array',
            'service_ids.*' => 'integer|exists:data_variations,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $percentageCharge = (float) $request->percentage_charge;
            $updatedCount = 0;
            $failedUpdates = [];

            foreach ($request->service_ids as $serviceId) {
                try {
                    $service = DataVariation::find($serviceId);
                    if ($service) {
                        $price = (float) $service->price;
                        $paymentPrice = $price + ($percentageCharge / 100 * $price);
                        
                        $service->percentage_charge = $percentageCharge;
                        $service->payment_price = $paymentPrice;
                        $service->save();
                        
                        $updatedCount++;
                    }
                } catch (\Exception $e) {
                    $failedUpdates[] = [
                        'service_id' => $serviceId,
                        'error' => $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Bulk update completed',
                'data' => [
                    'percentage_charge_applied' => $percentageCharge,
                    'total_services_targeted' => count($request->service_ids),
                    'successfully_updated' => $updatedCount,
                    'failed_updates' => $failedUpdates,
                    'failed_count' => count($failedUpdates)
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Bulk service update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to perform bulk update',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }


    public function cable_variations(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        try {
            $cableplans = CableVariation::where('availability', 'Available')
                ->orderBy('service_name')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Services retrieved successfully',
                'data' => [
                    'services' => $cableplans,
                    'total_services' => $cableplans->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Services retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve services',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function single_cable_variation(Request $request, $id = null)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request
        $validator = Validator::make(['id' => $id ?? $request->id], [
            'id' => 'required|integer|exists:cable_variations,id'
        ], [
            'id.exists' => 'Service not found'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $serviceId = $id ?? $request->id;
            $service = CableVariation::find($serviceId);

            if (!$service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found',
                    'error' => 'Service with ID ' . $serviceId . ' does not exist'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Service retrieved successfully',
                'data' => [
                    'service' => $service
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Service retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve service',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function update_cable_variation(Request $request)
    {
        // Validate admin authentication
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        // Validate request cable
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer|exists:cable_variations,id',
            'percentage_charge' => 'required|numeric|min:0|max:100'
        ], [
            'id.exists' => 'Service not found',
            'percentage_charge.min' => 'Percentage charge cannot be negative',
            'percentage_charge.max' => 'Percentage charge cannot exceed 100%'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $service = CableVariation::find($request->id);

            if (!$service) {
                return response()->json([
                    'success' => false,
                    'message' => 'Service not found',
                    'error' => 'Service with ID ' . $request->id . ' does not exist'
                ], 404);
            }

            $price = (float) $service->price;
            $percentageCharge = (float) $request->percentage_charge;
            
            // Calculate new payment price
            $paymentPrice = $price + ($percentageCharge / 100 * $price);
            
            // Store old values for response
            $oldValues = [
                'percentage_charge' => $service->percentage_charge,
                'payment_price' => $service->payment_price
            ];
            
            // Update service
            $service->percentage_charge = $percentageCharge;
            $service->payment_price = $paymentPrice;
            $service->save();

            return response()->json([
                'success' => true,
                'message' => 'Service pricing updated successfully',
                'data' => [
                    'service' => [
                        'id' => $service->id,
                        'service_name' => $service->service_name,
                        'base_price' => $price,
                        'old_percentage_charge' => $oldValues['percentage_charge'],
                        'new_percentage_charge' => $percentageCharge,
                        'old_payment_price' => $oldValues['payment_price'],
                        'new_payment_price' => $paymentPrice,
                        'price_difference' => $paymentPrice - $price
                    ],
                    'calculations' => [
                        'base_price' => $price,
                        'percentage_charge' => $percentageCharge . '%',
                        'charge_amount' => $percentageCharge / 100 * $price,
                        'final_price' => $paymentPrice
                    ],
                    'updated_at' => $service->updated_at
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Service update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update service pricing',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Get services by provider
    public function cable_variation_by_provider(Request $request, $prov = null)
    {
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        $provider = $prov ?? $request->provider;

        try {
            $services = CableVariation::where('availability', 'Available')
                ->where('service_name', 'like', '%' . $provider . '%')
                ->orderBy('service_name')
                ->get();

            return response()->json([
                'success' => true,
                'message' => 'Services for ' . $provider . ' retrieved successfully',
                'data' => [
                    'provider' => $provider,
                    'services' => $services,
                    'count' => $services->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Services by provider retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve services',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    // Bulk update services
    public function bulk_update_cable_variation(Request $request)
    {
        if (!auth('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access',
                'error' => 'Admin authentication required'
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'percentage_charge' => 'required|numeric|min:0|max:100',
            'service_ids' => 'required|array',
            'service_ids.*' => 'integer|exists:cable_variations,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $percentageCharge = (float) $request->percentage_charge;
            $updatedCount = 0;
            $failedUpdates = [];

            foreach ($request->service_ids as $serviceId) {
                try {
                    $service = CableVariation::find($serviceId);
                    if ($service) {
                        $price = (float) $service->price;
                        $paymentPrice = $price + ($percentageCharge / 100 * $price);
                        
                        $service->percentage_charge = $percentageCharge;
                        $service->payment_price = $paymentPrice;
                        $service->save();
                        
                        $updatedCount++;
                    }
                } catch (\Exception $e) {
                    $failedUpdates[] = [
                        'service_id' => $serviceId,
                        'error' => $e->getMessage()
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Bulk update completed',
                'data' => [
                    'percentage_charge_applied' => $percentageCharge,
                    'total_services_targeted' => count($request->service_ids),
                    'successfully_updated' => $updatedCount,
                    'failed_updates' => $failedUpdates,
                    'failed_count' => count($failedUpdates)
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Bulk service update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to perform bulk update',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
