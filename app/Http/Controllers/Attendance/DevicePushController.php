<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\DevicePushRequest;
use App\Models\AttendanceImportBatch;
use App\Services\Attendance\HttpPushAttendanceDeviceAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class DevicePushController extends Controller
{
    private const HEADERS = ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff'];

    public function push(DevicePushRequest $request, HttpPushAttendanceDeviceAdapter $adapter): JsonResponse
    {
        $token = $request->attributes->get('attendance_device_token');
        $payload = $request->validated();

        // validated() drops unknown row keys; the adapter must see them to reject them.
        if ($payload['format'] === 'json') {
            $payload['rows'] = $request->input('rows');
        }

        try {
            $batch = $adapter->push($token, $payload);
        } catch (ValidationException $e) {
            $adapter->reject($token, (int) $payload['pay_period_id'], $e);

            return $this->json(['message' => DevicePushRequest::INVALID_MESSAGE, 'errors' => $e->errors()], 422);
        }

        return $this->json($this->summary($batch), 201);
    }

    /**
     * @return array<string, int>
     */
    private function summary(AttendanceImportBatch $batch): array
    {
        return [
            'batch_id' => (int) $batch->id,
            'pay_period_id' => (int) $batch->pay_period_id,
            'total_rows' => $batch->total_rows,
            'accepted_rows' => $batch->accepted_rows,
            'pending_rows' => $batch->pending_rows,
            'rejected_rows' => $batch->rejected_rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function json(array $body, int $status): JsonResponse
    {
        return response()->json($body, $status, self::HEADERS, JSON_UNESCAPED_UNICODE);
    }
}
