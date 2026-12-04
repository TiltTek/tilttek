# Exceptions

Every exception of the library implements `Exception\CampaignWikiExceptionInterface`: catch it to catch them all.

| Exception | Extends | When |
|---|---|---|
| `Exception\InvalidWiki` | `InvalidArgumentException` | A value out of its shape or its bounds: an identifier, a name, a text, two names of a page that read the same, two blocks of one identifier, more than 16 other names, 200 blocks or 200 mentions, a negative version, a text that is not UTF-8. |
| `Exception\WikiRefused` | `DomainException` | A call well formed but not allowed: a name another page of the campaign holds, a secret that is not one of the campaign, a campaign of 10 000 pages, a page of 1 000 appearances. |
| `Exception\PageNotFound` | `RuntimeException` | No page has the identifier; or, for a reader, the page belongs to another campaign or hides behind a secret the reader does not know. |
| `Exception\WikiConflict` | `RuntimeException` | The page changed since the version the change was made on, or the store refused a name another request gave meanwhile: nothing is kept, and the change is made again on the page read anew. |

The messages name identifiers and names, never the text of a block. A `PageNotFound` raised for a reader reads the same
whether the page is missing or secret.
