<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SlipType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SlipTypeController extends Controller
{
    // Add this method to your controller
    protected function generateSlug($name)
    {
        $slug = Str::slug($name, '-');
        
        // Check if slug already exists and make it unique if needed
        $count = SlipType::where('type', 'like', $slug . '%')->count();
        
        if ($count > 0) {
            return $slug . '-' . ($count + 1);
        }
        
        return $slug;
    }

    public function index()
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
            $slips = SlipType::all();

            return response()->json([
                'success' => true,
                'message' => 'Slip types retrieved successfully',
                'data' => [
                    'slip_types' => $slips,
                    'total_slips' => $slips->count(),
                    'active_slips' => $slips->where('status', 'active')->count(),
                    'inactive_slips' => $slips->where('status', 'inactive')->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Slip types retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve slip types',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function storeOrUpdate(Request $request)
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
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
            'id' => 'sometimes|integer|exists:slip_types,id'
        ], [
            'type.unique' => 'The slip type already exists',
            'type.alpha_dash' => 'Type can only contain letters, numbers, dashes, and underscores'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $isUpdate = !empty($request->id);

            // Always generate slug from name
            $type = $this->generateSlug($request->name);
            
            $slip = SlipType::updateOrCreate(
                ['id' => $request->id],
                [
                    'name' => $request->name,
                    'type' => $type,
                    'price' => $request->price,
                    'status' => $request->status,
                ]
            );

            $action = $isUpdate ? 'updated' : 'created';

            return response()->json([
                'success' => true,
                'message' => "Slip type {$action} successfully",
                'data' => [
                    'slip_type' => $slip,
                    'action' => $action,
                    'formatted_price' => 'NGN ' . number_format($slip->price, 2)
                ]
            ], $isUpdate ? 200 : 201);

        } catch (\Exception $e) {
            \Log::error('Slip type store/update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to ' . ($isUpdate ? 'update' : 'create') . ' slip type',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function show($id)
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
            $slip = SlipType::find($id);

            if (!$slip) {
                return response()->json([
                    'success' => false,
                    'message' => 'Slip type not found',
                    'error' => 'Slip type with ID ' . $id . ' does not exist'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Slip type retrieved successfully',
                'data' => [
                    'slip_type' => $slip,
                    'formatted_price' => 'NGN ' . number_format($slip->price, 2)
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Slip type retrieval failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve slip type',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function update(Request $request, $id)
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
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $slip = SlipType::find($id);

            if (!$slip) {
                return response()->json([
                    'success' => false,
                    'message' => 'Slip type not found',
                    'error' => 'Slip type with ID ' . $id . ' does not exist'
                ], 404);
            }

            // Store old values for response
            $oldValues = $slip->toArray();

            // Always generate slug from name
            $type = $this->generateSlug($request->name);

            $slip->update([
                'name' => $request->name,
                'type' => $type,
                'price' => $request->price,
                'status' => $request->status,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Slip type updated successfully',
                'data' => [
                    'slip_type' => $slip,
                    'changes' => [
                        'name' => ['old' => $oldValues['name'], 'new' => $slip->name],
                        'type' => ['old' => $oldValues['type'], 'new' => $slip->type],
                        'price' => ['old' => $oldValues['price'], 'new' => $slip->price],
                        'status' => ['old' => $oldValues['status'], 'new' => $slip->status],
                    ],
                    'formatted_price' => 'NGN ' . number_format($slip->price, 2)
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Slip type update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update slip type',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    public function destroy($id)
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
            $slip = SlipType::find($id);

            if (!$slip) {
                return response()->json([
                    'success' => false,
                    'message' => 'Slip type not found',
                    'error' => 'Slip type with ID ' . $id . ' does not exist'
                ], 404);
            }

            // Store slip data before deletion for response
            $deletedSlip = $slip->toArray();
            
            $slip->delete();

            return response()->json([
                'success' => true,
                'message' => 'Slip type deleted successfully',
                'data' => [
                    'deleted_slip' => $deletedSlip,
                    'formatted_price' => 'NGN ' . number_format($deletedSlip['price'], 2),
                    'deleted_at' => now()->toDateTimeString()
                ]
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Slip type deletion failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete slip type',
                'error' => env('APP_DEBUG') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }
}
