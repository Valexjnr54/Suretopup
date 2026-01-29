<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Cac;

class CacSubmissionController extends Controller
{
    /**
     * Get all CAC submissions
     */
    public function index()
    {
        // Verify admin authentication
        if (!Auth::guard('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Not authenticated',
                'error' => 'Admin not logged in'
            ], 401);
        }

        try {
            $cacSubmissions = Cac::with('user')->get();

            return response()->json([
                'success' => true,
                'message' => 'CAC submissions retrieved successfully',
                'data' => [
                    'submissions' => $cacSubmissions,
                    'total' => $cacSubmissions->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve CAC submissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a single CAC submission by ID
     */
    public function show($id)
    {
        // Verify admin authentication
        if (!Auth::guard('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Not authenticated',
                'error' => 'Admin not logged in'
            ], 401);
        }

        try {
            $cacSubmission = Cac::with('user')->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'CAC submission retrieved successfully',
                'data' => $cacSubmission
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'CAC submission not found',
                'error' => 'The requested CAC submission does not exist'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve CAC submission',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a CAC submission by ID
     */
    public function destroy($id)
    {
        // Verify admin authentication
        if (!Auth::guard('admin')->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Not authenticated',
                'error' => 'Admin not logged in'
            ], 401);
        }

        try {
            $cacSubmission = Cac::findOrFail($id);
            $cacSubmission->delete();

            return response()->json([
                'success' => true,
                'message' => 'CAC submission deleted successfully',
                'data' => $cacSubmission
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'CAC submission not found',
                'error' => 'The requested CAC submission does not exist'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete CAC submission',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
