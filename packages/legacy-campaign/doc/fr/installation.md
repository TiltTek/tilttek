<!-- phil-dev source-sha256=f740442974411f7bc45971f391ac4a9e86be0a57a35bfcf042d8d21d53399810 -->
# Installation

```sh
composer require tilttek/legacy-campaign
```

Le paquet exige PHP 8.5 ou une version plus récente, et rien d'autre.

```php
use Tilttek\LegacyCampaign\LegacyCampaign;

$campaign = new LegacyCampaign($store); // your Contract\LegacyCampaignStoreInterface
```
