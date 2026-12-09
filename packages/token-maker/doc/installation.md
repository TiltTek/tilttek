# Installation

```sh
composer require tilttek/token-maker
```

The package needs PHP 8.5 or later with `ext-gd`. GD reads and writes PNG in every build; it reads JPEG, GIF and WebP
only when it was built with them, and `gd_info()` says which. The package is a plain library: its values are built
where they are needed, and its services, `TokenMaker` and `TemplateCodec`, hold no state, so one instance serves every
request of a long-running worker.

The package keeps no file: it takes the bytes of an image and gives the bytes of a PNG, and an image of a template is
the identifier or the address the application keeps it under.
