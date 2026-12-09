# Installation

```sh
composer require tilttek/cosplay-progress
```

The package needs PHP 8.5 or later with `ext-mbstring`. It is a plain library: its values are built where they are
needed, and its only service, `ProgressCodec`, holds no state, so one instance serves every request of a long-running
worker.

The package keeps no file: a photo is the identifier or the address of an upload the application keeps, and a member,
a convention or a contest entry is the identifier the application gives it.
