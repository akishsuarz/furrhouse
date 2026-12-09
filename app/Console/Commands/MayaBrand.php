<?php

namespace App\Console\Commands;

use App\Services\MayaCheckout;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

// Sets how Maya's payment page looks for this system (logo, browser title, colour).
// Maya keeps this per merchant key, so with the shared public sandbox keys anyone can overwrite it.
// The system also sends it again before every checkout, so this command is only a manual shortcut.
class MayaBrand extends Command
{
    protected $signature = 'maya:brand {--show : only show the look Maya has now} {--remove : remove the custom look}
                            {--title=Furrhouse Veterinary Clinic : title in the browser tab (max 64 characters)}
                            {--color=#6FA828 : colour of the pay button}
                            {--timer=5 : seconds Maya shows its result page before sending the customer back (3 to 30)}';

    protected $description = 'Set the Furrhouse logo and name on Maya\'s payment page';

    public function handle(): int
    {
        $secret = (string) config('maya.secret_key');
        if ($secret === '') {
            $this->error('MAYA_SECRET_KEY is empty in .env.');

            return self::FAILURE;
        }

        $url = rtrim((string) config('maya.base_url'), '/') . '/payments/v1/customizations';
        $http = Http::withBasicAuth($secret, '')->acceptJson()->timeout(20);

        if ($this->option('show')) {
            $response = $http->get($url);
        } elseif ($this->option('remove')) {
            $response = $http->delete($url);
        } else {
            $payload = MayaCheckout::brandingPayload([
                'customTitle' => mb_substr((string) $this->option('title'), 0, 64),
                'colorScheme' => (string) $this->option('color'),
                'redirectTimer' => max(3, min(30, (int) $this->option('timer'))),
            ]);
            $response = $http->post($url, $payload);
            $this->line('Logo used: ' . $payload['logoUrl']);
        }

        $this->line('Maya answered: HTTP ' . $response->status());
        $this->line(mb_substr($response->body(), 0, 600));

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
