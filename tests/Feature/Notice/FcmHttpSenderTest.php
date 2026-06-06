<?php

use App\Models\User;
use App\Services\Notice\Fcm\FcmHttpSender;
use App\Services\Notice\Fcm\GoogleAccessToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/** A throwaway RSA private key (test-only; never used outside tests). */
const TEST_RSA_KEY = <<<'PEM'
-----BEGIN PRIVATE KEY-----
MIIEvgIBADANBgkqhkiG9w0BAQEFAASCBKgwggSkAgEAAoIBAQCo5O/nZ3esVyS9
pKMhwxsWVCd7dN9XUKJHaZ7J15Fb6GUqoBwCVm2L2tfKdowk4ql9Jh7cDudMMF+3
BQCNxzSJyP1dhxeIfVVxvo5cJ7MBaHGyaa7lIlT/55vkNevygYNU/+m4HvrmcuGa
fsQnmbFyrLrEcppDD1jKyB5hfFAr+VK5oJZ9truXtnHqpSDyJgUxdBhAK/MrEtnM
3mGFhe9sDNL0vjrHmdYz0t9/iEGIMhKmKiOK15w+opOt05frHPfyXU1yZFh+OmA5
mPVnxqDe+7AWQtiOQf8hzHPUQnWkXTNkCfWJsXcD86lMbL34XnmSqpP08yRiPLss
ZmzvqZCtAgMBAAECggEAFcUYtUOtdc3vwvAXRPFQqwKi6jNo3Gjc2gafvJWoO2gL
rkBgC98XFLlbKlI4g0KiJSsGPEhBgR0VIVKoPR4pw/7fxa/1lRbOrjApSnCljq9n
RF+B9zADM88nVXWr2aDfDFRGTIDVx2GUeeUQJKiXalggZNT+1FkEkXLVE6zB6sDs
7QdoD8SRkrpmJjzVaNwU0gzLtj6CQxLyrqvrAxpBtv16HWUnuNZofJKptzn9qc0k
L9OQbspH7XKM53H09EwG0U5DikNtAQ8LkCVVi98Djfkswo3CVCm/FYIx6F12fPv8
ZW+cEhu/DYIIDe8W8CZgm4i9Wh2yHHP5GJcdueKEIwKBgQDqqF76eYhsysWYfNa6
A23rJMHFHII0imxfaIvmwJ4I/hSF6jelUMq3WhThh9TYDjWCVWy+pZSPPt1AXcXb
3SPGtEmkxIGjM23CEYdOGtEbmjzzwJizX9daEJBON5ypTYxgOQulA3gNcXhcAIcm
ICiRq6F9d8ldldVtcURnJ9+xmwKBgQC4QV7KTToKZMDw7Roo4KSQmRxHE6fKL7Kn
IiInKFPtXKUYirjbIpaIFapYhZEMuED2Ssb+LohSLZelOg566Bus/1AjCL2Pvra4
B/LvCoOPwR/PY7H3qnOyzYaIW70XhukG4q+Y+f6GdcurHwqVhNzczGb14qMvmmnF
oU6H4QZvVwKBgD7jePDv+VwOy/4eFv4rRR4r77J//XVPU9QOFNB29uO6FI3/Q4KO
sIWLIuV+ndB5nmWbt1Uw0yvA0VMazpgqIBh04PfDomq2sce9IuIP1dLr90HscABC
w1hj8AjGZroJCoIPR8ulrlsL+hHOImpZXAYOVW1m2RS3v0dhf8+VpCHZAoGBAJv3
YbiW5GF15chKu5EMjuCDamdT4P0JoQ1OnGBPB7Ptbya2DkIYJhntVPN3pE+DDCIv
LABu/R+qzimjWix5myu2NmxhcqxhwCNJPz9OxAyEalvPxQ6i7yrURGPaW9a1cT1N
11wDiYrh3VPtg7UK8TXJpAHRJVcfOxd6MpJcTWkjAoGBAMs1JkZgG/OXBfM5sWWZ
FwJ9lHrs5WPRO03cSn61hcYPa4mnjNbtxeHJQuFNioFIuQXDNMWm6RLuSFfAhYzp
ku4HG43lhsew+GwSEwzeaiKvJB0QIfdiuF4TIobnMM+6qkKtjXzUaMPZx823vY06
dkT6i2PVStXOHsvn9nm2inLo
-----END PRIVATE KEY-----
PEM;

/** A throwaway service-account credential set with the test RSA key. */
function fakeFcmCredentials(): array
{
    return [
        'client_email' => 'svc@demo.iam.gserviceaccount.com',
        'private_key' => TEST_RSA_KEY,
        'token_uri' => 'https://oauth2.googleapis.com/token',
    ];
}

function makeSender(): FcmHttpSender
{
    return new FcmHttpSender(new GoogleAccessToken(fakeFcmCredentials()), 'demo-project');
}

test('it mints an access token and posts a v1 message per device token', function () {
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.fake', 'expires_in' => 3600]),
        'fcm.googleapis.com/*' => Http::response(['name' => 'projects/demo-project/messages/1']),
    ]);

    makeSender()->send(['tok-a', 'tok-b'], 'Title', 'Body', ['notice_id' => '5']);

    Http::assertSentCount(3); // 1 token exchange + 2 sends

    Http::assertSent(function ($request) {
        return str_contains($request->url(), 'projects/demo-project/messages:send')
            && $request->hasHeader('Authorization', 'Bearer ya29.fake')
            && $request['message']['notification']['title'] === 'Title'
            && $request['message']['data']['notice_id'] === '5';
    });
});

test('it clears device tokens that FCM reports as unregistered', function () {
    $user = User::factory()->student()->create(['fcm_token' => 'dead-token']);

    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.fake']),
        'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'UNREGISTERED']], 404),
    ]);

    makeSender()->send(['dead-token'], 'T', 'B');

    expect($user->fresh()->fcm_token)->toBeNull();
});

test('it sends nothing when there are no tokens', function () {
    Http::fake();

    makeSender()->send([], 'T', 'B');

    Http::assertNothingSent();
});
