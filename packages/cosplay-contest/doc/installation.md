# Installation

```sh
composer require tilttek/cosplay-contest
```

The package needs PHP 8.5 or later with `ext-mbstring`, phil/poll and phil/proposal-review. It is a plain library:
its values are built where they are needed, and its only service, `ContestCodec`, holds no state, so one instance
serves every request of a long-running worker.

To run the jury, an application also wires the `ReviewBoard` of phil/proposal-review with its stores, a clock and an
event dispatcher; see the installation guide of that package.
