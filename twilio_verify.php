<?php

require_once 'C:\\xampp\\htdocs\\SMS\\vendor\\autoload.php';

use Twilio\Rest\Client;

function getTwilioCredentials()
{
    $sid = '[Twilio Account SID]';
    $token = '[Twilio Auth Token]';
    $serviceSid = '[Verify Service SID]';

    if ($sid === '' || $token === '' || $serviceSid === '') {
        throw new RuntimeException('Twilio credentials are incomplete.');
    }

    return [$sid, $token, $serviceSid];
}

function normalizePhilippinePhone($phoneNumber)
{
    $phoneNumber = preg_replace('/\s+/', '', trim((string) $phoneNumber));

    if (preg_match('/^09\d{9}$/', $phoneNumber)) {
        return '+63' . substr($phoneNumber, 1);
    }

    if (preg_match('/^\+63\d{10}$/', $phoneNumber)) {
        return $phoneNumber;
    }

    throw new RuntimeException('Invalid Philippine phone number.');
}

function sendOtpViaTwilio($phoneNumber)
{
    [$sid, $token, $serviceSid] = getTwilioCredentials();

    try {
        $twilio = new Client($sid, $token);
        $verification = $twilio->verify->v2->services($serviceSid)
            ->verifications
            ->create($phoneNumber, 'sms');

        return !empty($verification->sid);
    } catch (Exception $e) {
        throw new RuntimeException('SMS could not be sent.');
    }
}

function verifyOtpViaTwilio($phoneNumber, $otpCode)
{
    [$sid, $token, $serviceSid] = getTwilioCredentials();

    try {
        $twilio = new Client($sid, $token);
        $verificationCheck = $twilio->verify->v2->services($serviceSid)
            ->verificationChecks
            ->create([
                'to' => $phoneNumber,
                'code' => $otpCode,
            ]);

        return $verificationCheck->status === 'approved';
    } catch (Exception $e) {
        return false;
    }
}
