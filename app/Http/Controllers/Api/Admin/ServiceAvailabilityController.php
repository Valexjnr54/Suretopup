<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceAvailability;
use App\Helpers\ServiceAvailabilityHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServiceAvailabilityController extends Controller
{
    /**
     * Get all services with their current availability status
     */
    public function index()
    {
        try {
            $services = [];
            
            foreach (ServiceAvailabilityHelper::SERVICES as $service) {
                $availability = ServiceAvailability::where('service_name', $service)->first();
                
                $services[] = [
                    'service_name' => $service,
                    'is_available' => $availability ? $availability->is_available : true,
                    'description' => $availability ? $availability->description : null
                ];
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Services retrieved successfully',
                'data' => $services
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Service availability retrieval error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve services'
            ], 500);
        }
    }

    /**
     * Get a single service availability status
     */
    public function show(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'service_name' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $serviceName = strtolower($request->service_name);
            $availability = ServiceAvailability::where('service_name', $serviceName)->first();

            if (!$availability) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Service not found'
                ], 404);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Service retrieved successfully',
                'data' => [
                    'service_name' => $availability->service_name,
                    'is_available' => $availability->is_available,
                    'description' => $availability->description
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Service availability fetch error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch service'
            ], 500);
        }
    }

    /**
     * Enable a service
     */
    public function enable(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'service_name' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $serviceName = strtolower($request->service_name);
            
            $availability = ServiceAvailability::where('service_name', $serviceName)->first();

            if ($availability) {
                $availability->update(['is_available' => true]);
            } else {
                ServiceAvailability::create([
                    'service_name' => $serviceName,
                    'is_available' => true
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => ucfirst(str_replace('-', ' ', $serviceName)) . ' service has been enabled'
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Service enable error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to enable service'
            ], 500);
        }
    }

    /**
     * Disable a service
     */
    public function disable(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'service_name' => 'required|string'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $serviceName = strtolower($request->service_name);
            
            $availability = ServiceAvailability::where('service_name', $serviceName)->first();

            if ($availability) {
                $availability->update(['is_available' => false]);
            } else {
                ServiceAvailability::create([
                    'service_name' => $serviceName,
                    'is_available' => false
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => ucfirst(str_replace('-', ' ', $serviceName)) . ' service has been disabled'
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Service disable error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to disable service'
            ], 500);
        }
    }

    /**
     * Update service availability and description
     */
    public function update(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'service_name' => 'required|string',
                'is_available' => 'required|boolean',
                'description' => 'nullable|string|max:255'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $serviceName = strtolower($request->service_name);
            
            $availability = ServiceAvailability::where('service_name', $serviceName)->first();

            if ($availability) {
                $availability->update([
                    'is_available' => $request->is_available,
                    'description' => $request->description
                ]);
            } else {
                $availability = ServiceAvailability::create([
                    'service_name' => $serviceName,
                    'is_available' => $request->is_available,
                    'description' => $request->description
                ]);
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Service updated successfully',
                'data' => [
                    'service_name' => $availability->service_name,
                    'is_available' => $availability->is_available,
                    'description' => $availability->description
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Service update error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update service'
            ], 500);
        }
    }

    /**
     * Bulk update service availability
     */
    public function bulkUpdate(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'services' => 'required|array',
                'services.*.service_name' => 'required|string',
                'services.*.is_available' => 'required|boolean'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $updated = [];

            foreach ($request->services as $service) {
                $serviceName = strtolower($service['service_name']);
                
                $availability = ServiceAvailability::where('service_name', $serviceName)->first();

                if ($availability) {
                    $availability->update(['is_available' => $service['is_available']]);
                } else {
                    $availability = ServiceAvailability::create([
                        'service_name' => $serviceName,
                        'is_available' => $service['is_available']
                    ]);
                }

                $updated[] = [
                    'service_name' => $availability->service_name,
                    'is_available' => $availability->is_available
                ];
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Services updated successfully',
                'data' => $updated
            ], 200);

        } catch (\Exception $e) {
            \Log::error("Bulk service update error: " . $e->getMessage());
            
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to update services'
            ], 500);
        }
    }
}
