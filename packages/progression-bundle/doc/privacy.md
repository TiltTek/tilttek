# Privacy

With `phil/privacy-bundle` installed, `ProgressionPrivacy` is registered as an exporter and an eraser under the module
`tilttek_progression`. The data subject is a member, referenced under `privacy.member_kind` (`member`).

**The export** lists the member's gains and those their gestures brought to an object — a character — (track, rule,
subject, member, activity, amount, moment, season), the milestones they reached and those their gestures reached for an
object, their streaks with a run ever — the current and best runs —, the days they paused, the times of their
reminders, the excuses that name them — the key, the start, the end, the streaks, never the other members named —, and
the streaks they share — the key, the streak, whether they invited or were invited, when it was invited and accepted,
the runs —: what the erasure deletes. The other member of a shared streak is masked, `with` reading
`ProgressionPrivacy::MASKED` (`[masked]`): their reference is their own data, theirs to ask for. It is empty when there
is none.

**The erasure** deletes the member's gains and those their gestures brought to an object, their milestones, and their
streak gestures, frozen and paused units, states and reminders, and the streaks they share, which end for the other
member too, and takes them out of the excuses that name them — an excuse that named only them is deleted —; the report
names those nine tables as deleted. The excuses of every member are the site's and stay. Their journal of activity is
erased by `tilttek/activity-bundle`'s own module.
