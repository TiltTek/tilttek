# Installation

```sh
composer require tilttek/campaign-wiki
```

The package needs PHP 8.5 or later, with the `intl` and `mbstring` extensions, and `tilttek/player-knowledge`.

An application gives `Wiki`:

- a `Contract\WikiStoreInterface` that keeps the pages and their appearances in its database;
- the `Knowledge` service of `tilttek/player-knowledge`, which the wiki asks whether a secret is one of the campaign
  before it hides a block, a page or an appearance behind it;
- a `Contract\WikiObserverInterface`, to send its messages, or nothing.

The service keeps no state between calls, so one instance serves every request of a long-running worker. A reader is
a `KnowledgeSnapshot` of `tilttek/player-knowledge`: it is read at the start of a request, passed to each call that
reads the wiki, and dropped with the request, never kept in a service.

`Store\InMemoryWikiStore` keeps the pages and their appearances in memory, for tests.
