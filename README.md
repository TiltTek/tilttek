# Tilttek

**Open PHP libraries and Symfony bundles for games and gamification: dice, loot, random generators, weather, points,
levels, badges, quests, collections and exchanges.**

Tilttek is a set of small `tilttek/*` packages, each doing one thing: a library in plain PHP, usually paired with a
Symfony bundle that wires it into configuration, Doctrine, Twig, the console and Messenger. They follow the rules of
the [`phil/*`](https://github.com/parler-haut-interagir-librement/phil) packages of PHIL: typed for PHPStan at its
maximum level and tested down to the mutation of every line of their domain.

This repository is the **monorepo** where every package is developed, tested and documented together. Each package is
then split into its own **read-only** repository, from which Composer installs it through Packagist.

## Packages

### Dice and loot

| Package | Description |
|---|---|
| [`tilttek/dice`](https://github.com/TiltTek/dice) | Dice notation parsed, checked and rolled: pools, keep and drop, explosions, rerolls, successes, verifiable and replayable rolls. |
| [`tilttek/dice-bundle`](https://github.com/TiltTek/dice-bundle) | Dice in a Symfony application: limits and custom dice in configuration, replayable rolls in Doctrine, macros, a form field, Twig and an accessible detail of a roll. |
| [`tilttek/dice-skins`](https://github.com/TiltTek/dice-skins) | A member's dice appearance — skins, colours, materials and owned dice — applied to the roller, its numbers kept readable, in high contrast for a viewer who asks. |
| [`tilttek/dice-probability`](https://github.com/TiltTek/dice-probability) | The exact odds of a dice expression, as fractions: distributions, at least and at most, mean, comparisons. |
| [`tilttek/dice-probability-bundle`](https://github.com/TiltTek/dice-probability-bundle) | The odds of a dice expression in Symfony: an accessible table and chart in Twig, updated live as the expression is typed. |
| [`tilttek/loot-tables`](https://github.com/TiltTek/loot-tables) | Loot tables rolled with any die, drawn in a way anyone can verify, physical dice included. |
| [`tilttek/loot-tables-bundle`](https://github.com/TiltTek/loot-tables-bundle) | Loot boxes sold in Symfony orders: committed when placed, drawn once paid, physical dice at a register, and the proof of each draw kept. |
| [`tilttek/accessible-dice-bundle`](https://github.com/TiltTek/accessible-dice-bundle) | An accessible dice form for Symfony, with or without JavaScript: large targets, faces spoken by label, shape and value, results announced to screen readers. |
| [`tilttek/secret-rolls`](https://github.com/TiltTek/secret-rolls) | The game master's hidden rolls, committed before they are made and verifiable by the players after the reveal. |
| [`tilttek/dice-jail`](https://github.com/TiltTek/dice-jail) | Unlucky dice sent to jail and checked with a fair statistical test, explained plainly, that never calls a die loaded without the evidence. |
| [`tilttek/dice-tower-bundle`](https://github.com/TiltTek/dice-tower-bundle) | A shared dice tower for a table in Symfony: every roll seen by everyone, live and in order, with missed rolls read back from the log. |

### Generators

| Package | Description |
|---|---|
| [`tilttek/generator`](https://github.com/TiltTek/generator) | Random generators written as data: weighted lists, Markov names, Twig templates in a sandbox, grammar in six languages, maps, tables with a memory, replayable draws. |
| [`tilttek/generator-bundle`](https://github.com/TiltTek/generator-bundle) | Random generators in a Symfony application: lists from YAML and JSON, ready-made random tables, commands, Twig, a Stimulus controller and a rate-limited draw API. |
| [`tilttek/weather`](https://github.com/TiltTek/weather) | Weather in the game world: seasons and climate zones, conditions that follow the day before, temperatures rolled within the season, reproducible from a seed. |
| [`tilttek/heraldry`](https://github.com/TiltTek/heraldry) | Coats of arms drawn from a seed, blazoned in English and French, and written as safe SVG. |

### Gamification

| Package | Description |
|---|---|
| [`tilttek/activity`](https://github.com/TiltTek/activity) | A journal of what members do, recorded once per gesture, with the projections every other module reads. |
| [`tilttek/activity-bundle`](https://github.com/TiltTek/activity-bundle) | The activity journal in a Symfony application: Doctrine DBAL tables, projections kept up to date live or by Messenger. |
| [`tilttek/points`](https://github.com/TiltTek/points) | Points kept in a double-entry ledger: currencies, earning rules, caps, expiry, spending and transfers. |
| [`tilttek/points-bundle`](https://github.com/TiltTek/points-bundle) | Points in a Symfony application: rules in configuration, the ledger in Doctrine DBAL, balances and histories. |
| [`tilttek/progression`](https://github.com/TiltTek/progression) | Experience, levels on a curve, seasons, milestones and streaks counted in the member's timezone. |
| [`tilttek/progression-bundle`](https://github.com/TiltTek/progression-bundle) | Levels and streaks in a Symfony application: tracks in configuration, a progress bar and a streak in Twig. |
| [`tilttek/play-insights-bundle`](https://github.com/TiltTek/play-insights-bundle) | Play analytics in aggregate: quest steps, badges by day, drop-off by level and dice by type, charted by phil/reporting-bundle, with no player or session identifier. |
| [`tilttek/badges`](https://github.com/TiltTek/badges) | Badges earned on members' activity: criteria, tiers, progress, hidden badges and showcases the member chooses. |
| [`tilttek/badges-bundle`](https://github.com/TiltTek/badges-bundle) | Badges in a Symfony application: criteria in configuration, awards stored, a showcase in Twig, Open Badges credentials. |
| [`tilttek/quests`](https://github.com/TiltTek/quests) | Quests and challenges: steps read on activity, dates that come back, chains, team quests and duels. |
| [`tilttek/quests-bundle`](https://github.com/TiltTek/quests-bundle) | Quests in a Symfony application: in configuration or the database, with their progress, events and templates. |
| [`tilttek/reading-quests`](https://github.com/TiltTek/reading-quests) | Reward reading that really happened: quests and yearly goals counted from how far each reader got in a book, in pages or minutes, never from screen time. |
| [`tilttek/reading-quests-bundle`](https://github.com/TiltTek/reading-quests-bundle) | Count real reading, not screen time: each reader's place in a book kept in Symfony, pages or minutes counted once, yearly goals, export and erasure. |
| [`tilttek/collections`](https://github.com/TiltTek/collections) | Collectible items and sets: copies and doubles, the item of the day, packs drawn with published odds. |
| [`tilttek/collections-bundle`](https://github.com/TiltTek/collections-bundle) | Collections in a Symfony application: the catalog in configuration or the database, copies in Doctrine DBAL, an album and the item of the day in Twig. |
| [`tilttek/exchange`](https://github.com/TiltTek/exchange) | Rewards bought with points in two steps, points given between members, and items traded by offers and counter-offers in one transaction. |
| [`tilttek/exchange-bundle`](https://github.com/TiltTek/exchange-bundle) | Exchanges in a Symfony application: rewards redeemed, points given and items traded, kept in the database with forms, safeguards and expiry. |
| [`tilttek/bounties`](https://github.com/TiltTek/bounties) | Playful bounties prepaid in points and held in escrow, claimed and awarded within a bounded time; never money. |
| [`tilttek/friend-challenges`](https://github.com/TiltTek/friend-challenges) | Challenges between friends or open to all, with a points prize held in escrow, proofs, judges and the site's moderation. |
| [`tilttek/leaderboards`](https://github.com/TiltTek/leaderboards) | Leaderboards kept up to date from the activity journal: periods and sliding windows, tie-breaks, snapshots, weekly leagues, titles and teams. |
| [`tilttek/leaderboards-bundle`](https://github.com/TiltTek/leaderboards-bundle) | Leaderboards in Symfony: boards, periods and weekly leagues in configuration, scores in Doctrine DBAL or Valkey kept up to date from members' activity, and standings drawn with a UX Toolkit kit. |
| [`tilttek/luck-tokens`](https://github.com/TiltTek/luck-tokens) | Luck, inspiration or fate tokens a table hands out and spends, every move in an append-only ledger. |
| [`tilttek/luck-tokens-bundle`](https://github.com/TiltTek/luck-tokens-bundle) | Luck tokens in Symfony: inspiration and fate tokens per table, every move stored in the database, with events, access rules and member erasure. |
| [`tilttek/rating`](https://github.com/TiltTek/rating) | Per-game ratings of players from their results: Elo or OpenSkill, duels, teams and draws, private by default, and a replay that gives the same values. |
| [`tilttek/advent-calendar`](https://github.com/TiltTek/advent-calendar) | An advent calendar: one box per day in the calendar's timezone, an opening policy, each box opened once and told by an event. |
| [`tilttek/advent-calendar-bundle`](https://github.com/TiltTek/advent-calendar-bundle) | An advent calendar in Symfony: calendars in configuration or the database, each box opened once, a screen that works without JavaScript and a celebration. |
| [`tilttek/writing-goals`](https://github.com/TiltTek/writing-goals) | An author's writing goals: a target in words or pages, a plan on a curve, a daily quota recomputed from what remains, no streak counted. |
| [`tilttek/seasonal-events`](https://github.com/TiltTek/seasonal-events) | Yearly seasons by RFC 5545 rule, with their contents and the multipliers they announce. |
| [`tilttek/sets`](https://github.com/TiltTek/sets) | Versioned sets with tiers and rewards: a neutral building block that collections and badges build on. |
| [`tilttek/sets-bundle`](https://github.com/TiltTek/sets-bundle) | Use tilttek/sets in Symfony: stores chosen by configuration, and completions whose event was lost sent again by a command or a schedule. |
| [`tilttek/celebrations`](https://github.com/TiltTek/celebrations) | Celebrate each reward a member earns exactly once: an inbox that gathers achievements from any package, groups them and honours reduced motion. |
| [`tilttek/crafting`](https://github.com/TiltTek/crafting) | Item recipes kept as data: combine or evolve items, by code or by tag, see what is missing before crafting, and craft once per request, all or nothing. |
| [`tilttek/stickers`](https://github.com/TiltTek/stickers) | Stickers placed on surfaces, with limits per surface and per holder, and moderation. |
| [`tilttek/bingo`](https://github.com/TiltTek/bingo) | Bingo with cards drawn from a server secret, printed cards that can be verified, and wins checked on the server. |
| [`tilttek/raffle`](https://github.com/TiltTek/raffle) | Raffles with one chance per entrant and none for sale: the entrant list is fixed and hashed first, and anyone can check the draw was fair. |
| [`tilttek/quiz`](https://github.com/TiltTek/quiz) | Quiz games: six kinds of questions, a timer and a speed bonus, self-paced plays and live sessions with pseudonymous guests and teams. |
| [`tilttek/game-engine`](https://github.com/TiltTek/game-engine) | Turn-based games as a log of moves: seeded randomness committed in advance, undo, snapshots and replay. |
| [`tilttek/game-engine-bundle`](https://github.com/TiltTek/game-engine-bundle) | Game tables in Symfony: opaque seat identifiers, the log in DBAL, a lock, and private Mercure updates. |
| [`tilttek/table-safety`](https://github.com/TiltTek/table-safety) | Safety tools for tabletop games: lines and veils, anonymous signals, and the credits of each tool. |
| [`tilttek/table-safety-bundle`](https://github.com/TiltTek/table-safety-bundle) | Table safety in Symfony: screens for lines, veils and signals, the game master's screen with live alerts, anonymous by default. |
| [`tilttek/check-in-rewards`](https://github.com/TiltTek/check-in-rewards) | Reward attendance from the door, never from a phone: check-in scans become passports, every-day, places-discovered and weekly visit criteria. |
| [`tilttek/kudos`](https://github.com/TiltTek/kudos) | Members thank each other with fixed, translated messages, capped per day and per member, and never ranked: no public count, generous givers earn badges. |
| [`tilttek/guilds`](https://github.com/TiltTek/guilds) | Lasting member communities for games and clubs: guilds open or on request, founder and admin roles, a capacity, and a shared points goal reached together. |
| [`tilttek/referrals`](https://github.com/TiltTek/referrals) | Reward members who bring friends, in points and never in money, paid once when the newcomer really plays, capped and guarded against self-referral. |
| [`tilttek/predictions`](https://github.com/TiltTek/predictions) | Let members forecast dated event outcomes, like a final, and reward right or well-calibrated picks in points, paid once, with no stakes and no money. |
| [`tilttek/fan-awards`](https://github.com/TiltTek/fan-awards) | Run fan awards in rounds: open nominations with write-ins, a semifinal, a ranked final with a "no award" option, eligibility rules, counts by phil/poll. |
| [`tilttek/cosplay-contest`](https://github.com/TiltTek/cosplay-contest) | A costume contest: divisions, registrations and waitlist, a running order drawn from a seed, jury scores, a public vote by badge, and the awards. |
| [`tilttek/cosplay-contest-bundle`](https://github.com/TiltTek/cosplay-contest-bundle) | Costume contests in a Symfony application: entries and waitlist, a jury, the running order, a public vote by badge, and the awards. |

### Game building

| Package | Description |
|---|---|
| [`tilttek/deck-builder`](https://github.com/TiltTek/deck-builder) | Card decks built to a format's declared rules: sizes, copies, banned cards and taboo lists, every violation readable, no publisher's catalogue bundled. |
| [`tilttek/wargame-army`](https://github.com/TiltTek/wargame-army) | Army lists for miniatures games on a generic engine: units, options, points and detachment slots checked against a catalogue the application provides. |
| [`tilttek/puzzle-builder`](https://github.com/TiltTek/puzzle-builder) | Puzzles for a scenario, checked on the server: normalized and partial answers, bounded guesses, tiered hints and a validated unlock graph. |
| [`tilttek/escape-room`](https://github.com/TiltTek/escape-room) | Escape rooms on chained puzzles: a countdown, hints that cost time, a host console, bookable sessions and a leaderboard by consent. |
| [`tilttek/escape-room-bundle`](https://github.com/TiltTek/escape-room-bundle) | Escape rooms in Symfony: rooms, bookings, a host console, live hint screens, countdowns that end on time and a leaderboard by consent. |
| [`tilttek/cosplay-progress`](https://github.com/TiltTek/cosplay-progress) | A step-by-step log of a costume in progress: dated photos, budget and expenses, a stash of materials, the convention it is due for; private by default. |

### At the table

| Package | Description |
|---|---|
| [`tilttek/card-deck`](https://github.com/TiltTek/card-deck) | Card decks for online play: shuffled from a verifiable seed, drawn, dealt and discarded, with each player sent only the cards they may see. |
| [`tilttek/turn-clock`](https://github.com/TiltTek/turn-clock) | A turn timer for the table: per-player budgets, Fischer or Bronstein increments, delays, days per move, pauses, vacations and overtime. |
| [`tilttek/spotlight`](https://github.com/TiltTek/spotlight) | Share play time fairly at a table: a discreet count, for the game master by default, of who had the scene and since when, and who waits a turn. |
| [`tilttek/table-presence`](https://github.com/TiltTek/table-presence) | Who is at an online table, away or on a break, counted once per person across tabs, and the table's own status, such as paused. |
| [`tilttek/conditions`](https://github.com/TiltTek/conditions) | Track conditions on characters during play: how long they last in rounds or time, how they stack and decay, and what they change on the sheet. |
| [`tilttek/score-sheets`](https://github.com/TiltTek/score-sheets) | Keep score from a sheet declared per game as data: totals, ranks and tie-breakers computed and explained at each entry, team scores, and a blank sheet to print. |
| [`tilttek/handouts`](https://github.com/TiltTek/handouts) | Reveal handouts to all players or some, now, at a set moment or on a cue during play, and track which revision each player has seen. |
| [`tilttek/soundboard`](https://github.com/TiltTek/soundboard) | Ambiences and sound effects for a session: a background loop with random sounds layered over it, and short sounds played by those allowed. |
| [`tilttek/soundboard-bundle`](https://github.com/TiltTek/soundboard-bundle) | The soundboard of a table in a Symfony application: a player in each browser, with its own volumes, and the game master's remote control, live through Mercure. |
| [`tilttek/token-maker`](https://github.com/TiltTek/token-maker) | Make virtual tabletop tokens from an image: cropped, masked round with a coloured ring, exported at the size of a map square, and reusable as templates. |
| [`tilttek/session-prep`](https://github.com/TiltTek/session-prep) | Prepare a game session: scenes, secrets and their clues, NPCs, places, notes and a checklist, with what the table reveals recorded and leftovers carried over. |
| [`tilttek/gm-tips`](https://github.com/TiltTek/gm-tips) | Short advice for game masters, picked for the situation at hand, such as a quiet player or a fight that drags, and written with its sources cited. |
| [`tilttek/session-scheduler`](https://github.com/TiltTek/session-scheduler) | Keep a campaign's sessions on track: recurring dates planned in batches, absences with notice, postponing, substitute game masters and reminders. |
| [`tilttek/play-log-bundle`](https://github.com/TiltTek/play-log-bundle) | A play log in a Symfony application: members log games with scores and winners, confirm the seats others give them, and read their and their groups' statistics. |
| [`tilttek/game-night-bundle`](https://github.com/TiltTek/game-night-bundle) | Game nights in a Symfony application: members sign up with a guest, wait for a place, choose a table and vote on the games their hosts plan. |
| [`tilttek/session-scheduler-bundle`](https://github.com/TiltTek/session-scheduler-bundle) | Campaign sessions in a Symfony application: recurring dates, attendance and absences, substitute game masters, reminders and a personal iCalendar feed. |
| [`tilttek/legacy-campaign`](https://github.com/TiltTek/legacy-campaign) | Legacy campaigns for tabletop games: elements unlocked or destroyed for good, sealed envelopes opened by events, and a journal of every permanent change. |
| [`tilttek/west-marches`](https://github.com/TiltTek/west-marches) | Open tabletop campaigns run by several game masters: outings proposed by players, changing parties, a mandatory report and a shared map that uncovers. |
| [`tilttek/mini-games`](https://github.com/TiltTek/mini-games) | Small games played alone, with a daily game everyone shares, results shared without spoilers and no streak that punishes a missed day. |
| [`tilttek/tournament`](https://github.com/TiltTek/tournament) | Run tournaments in Swiss rounds, pools or elimination, with fair pairings, players dropping out and tie-breakers declared in order. |
| [`tilttek/math-trade`](https://github.com/TiltTek/math-trade) | Math trades for games: from everyone's offers and ranked wishes, find the most trades as loops, each gives one and receives one, reproducible from a seed. |
| [`tilttek/tavern-games`](https://github.com/TiltTek/tavern-games) | Classic dice and card games for a tavern table online, turn by turn: fair dice and shuffles, each player sent only their own cards. |
| [`tilttek/campaign-stats`](https://github.com/TiltTek/campaign-stats) | A campaign's story in numbers: sessions held and cancelled, hours played, attendance, milestones and the table's dice, read where the campaign is kept, never stored twice. |
| [`tilttek/pbp`](https://github.com/TiltTek/pbp) | Play by post for tabletop games: scene threads by invitation, posts in and out of character, whispers, dice rolled on sending, turns, pace and absences. |

### Role-playing games

| Package | Description |
|---|---|
| [`tilttek/rpg-systems`](https://github.com/TiltTek/rpg-systems) | Describe a role-playing game system once so every tool reads it: attributes, rolls, terms, translations, and the source and licence of every record. |
| [`tilttek/rpg-data-srd-5.1`](https://github.com/TiltTek/rpg-data-srd-5.1) | Show the 5e rules of the SRD 5.1 in your app without retyping them: checked against the official PDF, each record with the CC BY 4.0 credit it requires. |
| [`tilttek/rpg-data-srd-5.2`](https://github.com/TiltTek/rpg-data-srd-5.2) | Show the 5e rules of the SRD 5.2.1 in your app without retyping them: checked against the official PDF, each record with the CC BY 4.0 credit it requires. |
| [`tilttek/rpg-data-fate-core`](https://github.com/TiltTek/rpg-data-fate-core) | Show the Fate Core and Fate Accelerated rules in your app without retyping them: checked against the official SRD, each with the CC BY 3.0 credit it requires. |
| [`tilttek/rpg-data-pf2e`](https://github.com/TiltTek/rpg-data-pf2e) | Use Pathfinder 2e rolls, variant rules, DCs and encounter budgets in your app without retyping them, with the ORC License notice they require. |
| [`tilttek/rpg-data-24xx`](https://github.com/TiltTek/rpg-data-24xx) | Use 24XX skills, dice, gear and outcomes in your app without retyping them, with the credit they require. |
| [`tilttek/rpg-data-boundless`](https://github.com/TiltTek/rpg-data-boundless) | Use Boundless attributes, dice pools, enemies and random tables in your app without retyping them, with the ORC License notice they require. |
| [`tilttek/rpg-data-breathless`](https://github.com/TiltTek/rpg-data-breathless) | Use Breathless skills, stepped dice, loot results and random tables in your app without retyping them, with the ORC License notice they require. |
| [`tilttek/rpg-data-charge`](https://github.com/TiltTek/rpg-data-charge) | Use Charge actions, dice pools, consequences and clocks in your app without retyping them, with the credits they require. |
| [`tilttek/rpg-data-basic-roleplaying`](https://github.com/TiltTek/rpg-data-basic-roleplaying) | Use Basic Roleplaying characteristics, skills, professions, powers and armor in your app without retyping them, with the ORC License notice they require. |
| [`tilttek/rpg-data-dungeon-world`](https://github.com/TiltTek/rpg-data-dungeon-world) | Use Dungeon World classes, moves, spells, equipment and monsters in your app without retyping them, with the credits they require. |
| [`tilttek/rpg-data-firelights`](https://github.com/TiltTek/rpg-data-firelights) | Use Firelights approaches, actions, Curses and card values in your app without retyping them, with the credit they require. |
| [`tilttek/reference-tables`](https://github.com/TiltTek/reference-tables) | Look up a game system's reference tables during play, by key or by range, or roll them with their die; each table keeps its source, licence and page. |
| [`tilttek/gm-screen`](https://github.com/TiltTek/gm-screen) | Keep a game master's screen for each campaign: panels of rules, reference tables, conditions and notes, in the order the game master places them. |
| [`tilttek/rules-lookup`](https://github.com/TiltTek/rules-lookup) | Search the rules of a game system, SRD included, in the reader's language: every result shows the source and licence it comes from. |
| [`tilttek/flashcards`](https://github.com/TiltTek/flashcards) | Learn a game system's rules and tables by heart: review cards drawn from its rules and reference tables, shown again by spaced repetition. |
| [`tilttek/random-character`](https://github.com/TiltTek/random-character) | Roll a ready-to-play character by the creation rules a game system declares: attributes in their bounds, names and traits from tables, replayable from a seed. |
| [`tilttek/random-character-bundle`](https://github.com/TiltTek/random-character-bundle) | A "roll me a character" button for Symfony: creation rules loaded and checked, characters shared by their seed. |
| [`tilttek/character-sheet`](https://github.com/TiltTek/character-sheet) | Keep a character sheet that knows its game system: attributes within its bounds, values computed by bounded formulas, equipment, charges, campaign fields. |
| [`tilttek/character-retirement`](https://github.com/TiltTek/character-retirement) | Mourn a character who retired, died or vanished: its sheet frozen as it stood, a cause, the player's epitaph, a campaign memorial, and a way back. |
| [`tilttek/encounter`](https://github.com/TiltTek/encounter) | Prepare game encounters balanced by the difficulty rules each game system declares, then hand the combatants to any initiative tracker. |
| [`tilttek/initiative-cards`](https://github.com/TiltTek/initiative-cards) | Turn order dealt from a card deck each round: hidden combatants, defeated ones faded and skipped, players ending their own turns and naming who goes next. |
| [`tilttek/party`](https://github.com/TiltTek/party) | Track who is in a campaign party, the purse, loot and notes they share, and which roles of their game system the party lacks or crowds. |
| [`tilttek/inventory`](https://github.com/TiltTek/inventory) | Track what characters and parties carry in play: item quantities, containers, who holds what, weight or slots by the system's rules, and a change log. |
| [`tilttek/downtime`](https://github.com/TiltTek/downtime) | Track what characters do between sessions: activities the game system declares, with their days, costs and outcomes, in a log per character. |
| [`tilttek/factions`](https://github.com/TiltTek/factions) | Track where the party and each character stand with the factions of a campaign: named tiers, ranks, relations between factions, every change with its reason. |
| [`tilttek/player-knowledge`](https://github.com/TiltTek/player-knowledge) | Keep secrets from players whose characters never learned them: revealed to one, some or all, dated, shared in play, apart from what players know. |
| [`tilttek/relationships`](https://github.com/TiltTek/relationships) | Dated links between characters and NPCs, one-way or mutual, each change kept, explored as a graph that hides what a reader never learned. |
| [`tilttek/polyglot`](https://github.com/TiltTek/polyglot) | Show each player only the words their character understands: languages, scripts, partial understanding, and hidden words that never reach the page. |
| [`tilttek/campaign-wiki`](https://github.com/TiltTek/campaign-wiki) | Keep a campaign's world in one wiki: pages linked by typing their names, game master secrets hidden by block until revealed, read as each player sees it. |
| [`tilttek/journal`](https://github.com/TiltTek/journal) | Keep a campaign's story in one journal: session summaries drafted from play, character and solo journals, secrets hidden by block, read as each player may. |
| [`tilttek/journal-bundle`](https://github.com/TiltTek/journal-bundle) | Store a campaign's journal safely in Symfony: entries and blocks saved at a version, events dispatched, a player's entries exported and erased on request. |
| [`tilttek/table-rules`](https://github.com/TiltTek/table-rules) | Keep a table's house rules versioned, accepted by each player and re-accepted when they change, with what changed between versions; system-neutral. |
| [`tilttek/homebrew-hub`](https://github.com/TiltTek/homebrew-hub) | Share house rules between tables: versioned releases under a chosen licence, credited remixes, endorsements, and adoption showing what each release changes. |
| [`tilttek/player-handbook`](https://github.com/TiltTek/player-handbook) | Put together a campaign's player handbook from its house rules, revealed setting pages and character options, versioned so players see what changed. |
| [`tilttek/grid`](https://github.com/TiltTek/grid) | Measure, snap and align game maps exactly: square, hex and isometric grids with coordinates, distances, lines of sight and areas of effect, without floats. |
| [`tilttek/hexcrawl`](https://github.com/TiltTek/hexcrawl) | Generate the land of a hex crawl from a seed: relief, sea level and rivers, with the climbs and river crossings of each route. |
| [`tilttek/larp-rules-quiz`](https://github.com/TiltTek/larp-rules-quiz) | Make sure every player knows the rules before their first LARP game: a drawn quiz explaining each rule, mandatory safety questions and unlimited retakes. |
| [`tilttek/larp-crafting`](https://github.com/TiltTek/larp-crafting) | Run crafting in a LARP: skills, workshops and minutes of game time for each recipe, ingredients taken at the start, signed item cards the staff can check. |
| [`tilttek/larp-economy`](https://github.com/TiltTek/larp-economy) | Keep a LARP's coins in a double-entry ledger where every coin is traced, and reward the items players bring with character points. |
| [`tilttek/larp-timeline`](https://github.com/TiltTek/larp-timeline) | Date a LARP world's events to the day or only the century, tell an open end from an unknown one, and reveal each entry to its players at a set time. |
| [`tilttek/larp-checkin`](https://github.com/TiltTek/larp-checkin) | Let LARP players in at the gates of phil/checkin-bundle: entry rules like the waiver and rules quiz, who is still on site, and experience for all who came. |
| [`tilttek/larp-characters`](https://github.com/TiltTek/larp-characters) | LARP character sheets whose fields each game declares, assembled with their plots and printed in batches; diets and safety for stewards only; LARP résumés. |
| [`tilttek/travel`](https://github.com/TiltTek/travel) | Plan journeys in stages: pace, fatigue, rations, terrain costs by transport, hazards from a seed that replays them, fictional time kept apart from real time. |
| [`tilttek/in-character-mail`](https://github.com/TiltTek/in-character-mail) | In-character mail between sessions: letters that take days of the campaign to arrive, sealed or in cipher, intercepted or lost, read by the game master. |

### Game collections and game nights

| Package | Description |
|---|---|
| [`tilttek/game-catalog`](https://github.com/TiltTek/game-catalog) | Keep one catalogue of board and role-playing games: open database identifiers, errata, member corrections kept apart, and collections imported by file. |
| [`tilttek/game-shelf`](https://github.com/TiltTek/game-shelf) | Know which games each member owns, trades and wants: copies with their statuses, a wishlist in their own order, private notes, collection import and CSV export. |
| [`tilttek/game-shelf-bundle`](https://github.com/TiltTek/game-shelf-bundle) | Game shelves in a Symfony application: members list the games they own, trade and wish, import their collection and choose who sees it. |
| [`tilttek/play-log`](https://github.com/TiltTek/play-log) | Log who played which game, when, how long, with scores and winners; players stay anonymous until they confirm, and statistics per member or group. |
| [`tilttek/looking-for-group`](https://github.com/TiltTek/looking-for-group) | The values of looking for group: posts of tables and players by system, language and place or online, with seats, safety tools and weekly availability compared across time zones. |
| [`tilttek/looking-for-group-bundle`](https://github.com/TiltTek/looking-for-group-bundle) | Looking for group in a Symfony application: posts and searches of tables on top of matchmaking-bundle, with their details and application messages kept in Doctrine DBAL tables. |
| [`tilttek/game-night`](https://github.com/TiltTek/game-night) | Run the game nights of a club or store: tables and seats, sign-ups with a guest and a waiting list, games picked for the players and the time, a vote. |
| [`tilttek/murder-mystery`](https://github.com/TiltTek/murder-mystery) | Murder mystery parties: roles cast from the guests' wishes, booklets opened round by round, clues handed out on cue, then accusations and the reveal. |
| [`tilttek/minis-tracker`](https://github.com/TiltTek/minis-tracker) | Miniatures from the box to the shelf: models bought, assembled, primed, painted and based, with photos of each stage and the pile shown as progress. |
| [`tilttek/paint-recipes`](https://github.com/TiltTek/paint-recipes) | Miniature painting recipes in typed steps: each paint with the alternatives its author vouches for, credited photos, and what the shelf lacks. |

### Calendars

| Package | Description |
|---|---|
| [`tilttek/geek-dates`](https://github.com/TiltTek/geek-dates) | Show geek culture days on the right date every year: rules such as "last friday of july", each with its source, community and the day it was checked. |
| [`tilttek/rpg-calendar-events`](https://github.com/TiltTek/rpg-calendar-events) | Show roleplaying community events on the right date every year, and the day index of a month of daily prompts: rules with their source, ready for quests. |
| [`tilttek/fantasy-calendar`](https://github.com/TiltTek/fantasy-calendar) | Keep time in an imaginary world: its own months, weeks, leap years, moons, eras and seasons, linked calendars, ages, reminders and a date that moves on. |

Every package is at `0.x`: its API may still change between minor versions, as its CHANGELOG records.

## Installing a package

Require the package you need; a bundle brings its library along:

```sh
composer require tilttek/points-bundle
```

Each package's README and `doc/` say what it requires, how to configure it and what it leaves to the application.

## Layout

- `packages/<name>/`: one package per folder, installable on its own, with its `composer.json`, README in English and
  in French, CHANGELOG, licence, documentation in `doc/` (French mirror in `doc/fr/`) and tests.
- `data/`: the extracts of the open sources and the scripts that build the data packages `tilttek/rpg-data-*` from
  them, as [its README](data/README.md) explains; nothing in it is split.
- The root ties them together through a Composer path repository and holds the shared quality tooling, which comes
  from [`phil/dev-tools`](https://github.com/parler-haut-interagir-librement/dev-tools).

## Contributing

Issues and pull requests go to **this repository**, never to the split repositories, which are overwritten at each
split. Read the [contribution guide](CONTRIBUTING.md) and the [code of conduct](CODE_OF_CONDUCT.md). Report a
vulnerability privately, as the [security policy](SECURITY.md) explains, never in a public issue.

## Licence

MIT, © Philippe Gamache, doing business as Le Gnome Archiviste; a Tilttek project. See [LICENSE](LICENSE). Each
package carries its own licence file.
