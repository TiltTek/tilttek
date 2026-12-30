# Screens

The paths follow the prefix of the routes. A visitor is sent to the login of the firewall. A series or a session of another
table answers 404, as one that does not exist.

## For a member of a table

| Page | What it shows |
|---|---|
| `/coming` | The planned sessions to come they play in or run, with the buttons to answer. |
| `/series` | The series they play in or run. |
| `/series/{series}` | Its rule, its players, its next 50 sessions and its last 10. |
| `/session/{session}` | When it is, who comes, and their answer. |
| `/calendar` | Their [calendar address](calendar.md). |

A member answers for themself only, until the session starts. An absence announced after the notice of the series is marked
late: the member and the game masters read it, the other players read "absent".

## For the game master of a series

| Page | What it does |
|---|---|
| `/new`, `/new/{campaign}` | Creates a series for one of the campaigns `CampaignDirectory::runBy()` gives them. |
| `/series/{series}/edit` | Changes the rule, the length, the players, the quorum, the notice, the reminder, or hands the series over. The sessions planned keep their dates. |
| `/series/{series}/plan` | Plans the sessions of the rule through a day, 100 at most at once. |
| `/series/{series}/add` | Adds one session, on any date to come. |
| `/series/{series}/dates` | Puts up to 8 dates to the members for a new session, when `date_proposer` is set. |
| `/session/{session}/move` | Moves one session. The replies are dropped. |
| `/session/{session}/postpone` | Moves a session and all the later ones by as many days. |
| `/session/{session}/substitute` | Gives a session to a member of the campaign who does not play in the series, or takes it back. |
| `/session/{session}/propose` | Puts free days to the members, when `date_proposer` is set. |

The page of a session also cancels it, once a box is ticked, and marks it held once it has started. The substitute may mark
it held too; they read that session, and nothing else of the series.

The form of a series writes the usual rules: every one to four weeks, or every month, on the same weekday or on the same
day. A series the application gave another rule keeps it, under the choice "On the dates of a rule of its own"; a last
day typed there ends it, in place of a number of sessions.

## What every page does

The answers are private and kept in no cache. A form refused is shown again with its reason and the status 422. A button
refused goes back to the session, which says why. A button whose CSRF token is missing or old gets the status 403. The form
of a new series keeps a key drawn with the page: sent twice, it creates one series. The form that changes a series keeps
the version it showed: when somebody else changed it meanwhile, it is refused rather than undo their change. So do those
that move a session, postpone it, give it to a substitute or cancel it, with the version of the session: an answer given
meanwhile counts as a change, since a new date drops the answers. A postponement checks the session it starts from, not
the next ones, which its page does not show.

A change made while somebody else changes the same session is tried again, five times at most, before the page says so.

## Templates of your own

An application that replaces `_confirmed.html.twig` keeps its hidden field `version`, whose value the template receives;
without it, the session is never cancelled and the page says that somebody else changed it. The other forms are written
with `form_rest()`, which adds the field.
