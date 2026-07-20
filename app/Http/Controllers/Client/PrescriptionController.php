<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\MedicalRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Simulates the OTP + audit-log flow described in the defense Q&A:
 * "They need to input the OTP before viewing those sensitive data."
 *
 * Real production version would email the OTP via SMTP (e.g. Laravel's
 * Mail facade + a mailer like Mailgun/SES) and expire the signed URL
 * after ~10 minutes. Here, the OTP is generated and shown on-screen with
 * a clear label, since this environment can't send real email.
 */
class PrescriptionController extends Controller
{
    public function requestOtp(Request $request, MedicalRecord $record)
    {
        abort_unless($record->pet->owner_id === Auth::id(), 403);

        $otp = random_int(100000, 999999);
        $request->session()->put('prescription_otp_' . $record->id, $otp);
        $request->session()->put('prescription_otp_expires_' . $record->id, now()->addMinutes(10));

        return view('client.prescription_otp', compact('record', 'otp'));
    }

    public function verifyOtp(Request $request, MedicalRecord $record)
    {
        abort_unless($record->pet->owner_id === Auth::id(), 403);

        $request->validate(['otp' => ['required']]);

        $stored = $request->session()->get('prescription_otp_' . $record->id);
        $expires = $request->session()->get('prescription_otp_expires_' . $record->id);

        if (!$stored || now()->greaterThan($expires) || $request->otp != $stored) {
            return back()->withErrors(['otp' => 'Invalid or expired code. Please request a new one.']);
        }

        AuditLog::record(Auth::id(), 'VIEW_PRESCRIPTION', 'medical_record', $record->id);
        $request->session()->forget('prescription_otp_' . $record->id);

        return view('client.prescription_view', compact('record'));
    }
}
