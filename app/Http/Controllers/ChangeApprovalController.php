<?php

namespace App\Http\Controllers;

use App\Models\ChangeApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class ChangeApprovalController extends Controller
{
    public function index(Request $request)
    {
        $isSuperAdmin = strtolower($request->user()->role ?? '') === 'super_admin';
        $statusFilter = in_array($request->get('status'), ['pending', 'approved', 'rejected', 'all'], true)
            ? $request->get('status')
            : ($isSuperAdmin ? 'pending' : 'all');

        $baseQuery = ChangeApproval::query();
        if (!$isSuperAdmin) {
            $baseQuery->where('requested_by', $request->user()->id);
        }

        $query = (clone $baseQuery)->latest('id');
        if ($statusFilter !== 'all') {
            $query->where('status', $statusFilter);
        }

        $approvals = $query->take(100)->get();
        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $approvedCount = (clone $baseQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'rejected')->count();

        return view('modules.approvals.index', compact(
            'isSuperAdmin',
            'approvals',
            'statusFilter',
            'pendingCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    public function approve(Request $request, ChangeApproval $approval)
    {
        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        $originalRequest = app('request');

        try {
            $payload = is_array($approval->new_data) ? $approval->new_data : [];
            if (array_key_exists('app_logo', $payload) && !is_object($payload['app_logo'])) {
                unset($payload['app_logo']);
            }
            $token = $request->session()->token();
            $payload['_token'] = $token;

            $subRequest = Request::create(
                $approval->target_url,
                $approval->http_method,
                $payload,
                $request->cookies->all(),
                [],
                [
                    'HTTP_ACCEPT' => 'application/json',
                    'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
                    'HTTP_X_CSRF_TOKEN' => $token,
                    'REMOTE_ADDR' => $request->ip(),
                ]
            );

            $subRequest->setLaravelSession($request->session());
            $subRequest->setUserResolver(fn () => $request->user());

            app()->instance('request', $subRequest);
            $response = Route::dispatch($subRequest);
            $statusCode = $response->getStatusCode();

            if ($statusCode >= 400) {
                $body = json_decode((string) $response->getContent(), true);
                $errMsg = $body['message'] ?? 'Gagal mengeksekusi perubahan (HTTP ' . $statusCode . '). Data mungkin sudah berubah atau dihapus.';

                return response()->json(['message' => $errMsg], 422);
            }

            $approval->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_by_name' => $request->user()->name,
                'reviewed_at' => now(),
                'review_note' => $request->input('review_note') ?: 'Disetujui oleh Super Admin',
            ]);

            return $this->respondOk($request, 'Pengajuan pada ' . $approval->module_label . ' berhasil disetujui dan diterapkan ke database.', 'approvals.index');
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal menerapkan perubahan: ' . $e->getMessage(),
            ], 422);
        } finally {
            app()->instance('request', $originalRequest);
        }
    }

    public function reject(Request $request, ChangeApproval $approval)
    {
        if ($approval->status !== 'pending') {
            return response()->json(['message' => 'Pengajuan ini sudah diproses sebelumnya.'], 422);
        }

        $approval->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_by_name' => $request->user()->name,
            'reviewed_at' => now(),
            'review_note' => $request->input('review_note') ?: 'Ditolak oleh Super Admin',
        ]);

        return $this->respondOk($request, 'Pengajuan pada ' . $approval->module_label . ' telah ditolak. Data asli tetap aman.', 'approvals.index');
    }
}
