<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceMethod;
use App\Exceptions\AttendanceException;
use App\Exceptions\FingerprintException;
use App\Models\User;
use App\Services\FingerprintAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;

class FingerprintPunchController extends Controller
{
    public function __invoke(Request $request, FingerprintAttendanceService $service): JsonResponse
    {
        // Server tidak melakukan pencocokan biometrik. Pencocokan 1:1/1:N
        // dilakukan agent di kiosk; hasilnya dikirim sebagai `pin` (NIK) + `score`.

        $validator = Validator::make($request->all(), [
            'pin' => ['required', 'string', 'max:64'],
            'direction' => ['sometimes', Rule::in(['in', 'out', 'auto'])],
            'score' => ['sometimes', 'integer', 'between:0,100'],
            'finger' => ['sometimes', 'integer', 'between:1,10'],
            'punched_at' => ['sometimes', 'date'],
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }

        $data = $validator->validated();
        $direction = (string) ($data['direction'] ?? 'auto');
        $score = $data['score'] ?? null;
        $finger = $data['finger'] ?? null;

        try {
            $device = $service->resolveDevice(
                $request->header('X-Device-Serial'),
                $request->header('X-Device-Token'),
            );
        } catch (FingerprintException $exception) {
            return response()->json(['error' => $exception->getMessage()], 403);
        }

        $pin = trim($data['pin']);
        $user = User::query()
            ->whereRaw('LOWER(TRIM(employee_code)) = ?', [mb_strtolower($pin)])
            ->first();

        if (! $user) {
            return response()->json(['error' => 'NIK tidak dikenal.'], 422);
        }

        $punchedAt = isset($data['punched_at']) ? Carbon::parse($data['punched_at']) : null;
        $rawPayload = json_encode($request->all());

        try {
            $attendance = $service->record(
                $user,
                $device,
                $direction,
                $score,
                $finger,
                $punchedAt,
                $request,
                $pin,
                $rawPayload,
            );
        } catch (AttendanceException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        }

        $action = $attendance->check_out_method === AttendanceMethod::Fingerprint
            ? 'check_out'
            : 'check_in';

        return response()->json([
            'status' => 'ok',
            'action' => $action,
            'attendance_id' => $attendance->id,
            'user_id' => $user->id,
            'punched_at' => ($punchedAt ?? now())->toIso8601String(),
        ]);
    }
}
