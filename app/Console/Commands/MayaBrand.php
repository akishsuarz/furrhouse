<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

// Sets how Maya's payment page looks for this system (logo, browser title, colour).
// Maya keeps this per merchant key, so with the shared public sandbox keys anyone can overwrite it:
// run it again if another name or logo shows up. Own sandbox keys keep it permanently.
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
            $logo = rtrim((string) config('app.url'), '/') . '/images/furrhouse-logo.jpeg';
            $response = $http->post($url, [
                'logoUrl' => $logo,
                'iconUrl' => $logo,
                'appleTouchIconUrl' => $logo,
                'customTitle' => mb_substr((string) $this->option('title'), 0, 64),
                'colorScheme' => (string) $this->option('color'),
                'hideReceiptInput' => false,
                'skipResultPage' => false,
                'showMerchantName' => false,
                'redirectTimer' => max(3, min(30, (int) $this->option('timer'))),
            ]);
            $this->line('Logo used: ' . $logo);
        }

        $this->line('Maya answered: HTTP ' . $response->status());
        $this->line(mb_substr($response->body(), 0, 600));

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
