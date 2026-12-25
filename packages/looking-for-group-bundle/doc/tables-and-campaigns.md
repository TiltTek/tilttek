# Tables and campaigns

What a site adds to posting and searching: the safety tools it asks for, the first steps of a newcomer, the templates
of a game master and the campaigns players apply to.

## Safety tools

`LookingForGroup` takes a `SafetyToolPolicy`, the site's answer to whether a table names a safety tool of
`tilttek/table-safety`, as StartPlaying shows one on every table; the option `safety_tool_policy` chooses it:

| Policy | A table without a tool |
|---|---|
| `Optional` | Is posted; nothing is said. |
| `Recommended` | Is posted; `suggestsSafetyTool()` is true, so that the form suggests one. The default. |
| `Required` | Is refused by `post()`, `postFromTemplate()` and `edit()` with `SafetyToolRequired`, before anything is saved. |

A post of players runs no table: the policy never applies to it.

## First steps and the reverse request

A newcomer answers the questionnaire of first steps, gathered in `OnboardingAnswers`: the languages they play in,
how many come, where, and, when they know, the systems, the times, the safety tools and the format they want.

```php
use Phil\MatchmakingBundle\Domain\PlacePreference;
use Tilttek\LookingForGroupBundle\Domain\OnboardingAnswers;
use Tilttek\LookingForGroup\Seats;

$answers = new OnboardingAnswers(['fr'], Seats::of(2), PlacePreference::nearOrOnline('Montréal'), systems: ['srd-5.2']);
$tables = $lookingForGroup->onboard($newcomer, $answers);

if ($tables->isEmpty() && $newcomerAgrees) {
    $lookingForGroup->requestTable(ListingId::of('P-7'), $newcomer, Title::of('Two newcomers, Thursday evenings'), $answers, Location::online());
}
```

`onboard()` searches the tables for beginners that fit the answers. When none does, `requestTable()` posts and
submits the same answers as a post of players for beginners — the reverse request — which game masters find and answer.
It names at least one system: game masters answer a request for a game, and answers without a system are refused with
`InvalidPost`. The bundle never posts the request by itself: the application proposes it, and calls `requestTable()` once
the newcomer agrees.

## Table templates

A `TableTemplate` is a table a game master posts again and again: a key, a title and the details of a table.
`postFromTemplate()` posts it, at the template's times or at the ones given; every post carries the key under the
criterion `lfg.template`.

```php
use Tilttek\LookingForGroup\TableTemplate;

$template = TableTemplate::introductory('first-steps', Title::of('First steps in the SRD'), 'srd-5.2', ['fr'], Seats::of(5));
$lookingForGroup->postFromTemplate(ListingId::of('T-12'), $gameMaster, $template, Location::online(), $saturday);
```

`TableTemplate::introductory()` is a ready-made one-shot for newcomers: beginners welcome, lines and veils to set
limits before play, and the X-card to stop a scene during it. `otherTablesOf()` lists the other tables posted from the
template of a post that the searcher may answer, newest first, never the post itself.

A key holds for the whole site: two game masters who use the same one see their tables listed together. The application
puts a prefix of the game master in it, such as `gm42-first-steps`, to keep them apart.

## The campaign directory and applications

`TableDetails` says whether a table is a one-shot or a campaign with `GameFormat`. `campaigns()` lists the campaigns
the searcher may apply to, by place, system and language, newest first.

A campaign takes applications unless its author passes another `AcceptanceMode` to `post()`; any other post takes the
site's mode. `edit()` keeps the mode the post had: a one-shot that becomes a campaign goes on being taken at once, unless
`edit()` is given `AcceptanceMode::Application`.

`apply()` sends the response with an `ApplicationMessage` of 1 to 1 000 characters, kept in the
`Contract\ApplicationMessages` of the store under the response's identifier, and read back with
`applicationMessage()`, which checks no right: the application shows it to the applicant and to the author of the post
only. Accepting, declining with a reason and the deadline of an application are steps of
`Matchmaking`; its events, `PartnersIntroduced` and `ResponseDeclined`, are how the application notifies the
applicant of the answer.

`withdraw()` takes a response back and deletes its message; how long the other messages stay is in
[Privacy and retention](privacy.md).

## When a write fails

With the "doctrine" store on the connection of `phil/matchmaking-bundle`, `post()`, `edit()`, `requestTable()`,
`apply()` and `withdraw()` write everything or nothing. With other stores, each is written on its own:

- `post()` may leave a draft without details, which no search shows, and `edit()` a listing whose criteria are ahead of
  its details: calling it again completes it;
- `apply()` writes the message first and deletes it when the response is refused, so that no application waits without its
  message. After any other failure, such as a listener's, the response may have been sent: the message stays until the
  purge.

Each application takes a new response identifier: one that another application has is refused with `InvalidPost`, two at
the same instant included, and the first keeps its message. Once that message is gone, `phil/listings` refuses the
identifier with `ResponseRefused`.

An event
of `Matchmaking` is dispatched before the transaction is committed, the one of `apply()` and `withdraw()` as one the
application opened itself: a listener that sends an e-mail or writes outside the database goes through a queue of the same
transaction, so that nothing is announced when it is undone.
