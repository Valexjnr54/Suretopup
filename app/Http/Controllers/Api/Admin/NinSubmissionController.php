<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Nin;

class NinSubmissionController extends Controller
{
    /**
     * Get all NIN submissions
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
            $ninSubmissions = Nin::with('user')->get();

            return response()->json([
                'success' => true,
                'message' => 'NIN submissions retrieved successfully',
                'data' => [
                    'submissions' => $ninSubmissions,
                    'total' => $ninSubmissions->count()
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve NIN submissions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get a single NIN submission by ID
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
            $ninSubmission = Nin::with('user')->findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'NIN submission retrieved successfully',
                'data' => $ninSubmission
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'NIN submission not found',
                'error' => 'The requested NIN submission does not exist'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve NIN submission',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete a NIN submission by ID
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
            $ninSubmission = Nin::findOrFail($id);
            $ninSubmission->delete();

            return response()->json([
                'success' => true,
                'message' => 'NIN submission deleted successfully',
                'data' => $ninSubmission
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'NIN submission not found',
                'error' => 'The requested NIN submission does not exist'
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete NIN submission',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
