# Installation

```sh
composer require tilttek/legacy-campaign
```

The package needs PHP 8.5 or later, and nothing else.

```php
use Tilttek\LegacyCampaign\LegacyCampaign;

$campaign = new LegacyCampaign($store); // your Contract\LegacyCampaignStoreInterface
```
