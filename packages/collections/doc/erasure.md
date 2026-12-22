# Erasure

`MemberData::export(member)` lists what the collections keep of a member: their copies, the keys that gave them one, the
sets they completed, the packs they opened with their seeds, the dice they chose, and the items their activity dropped,
each as plain values. The drops are covered when `MemberData` is given the `LootStore`.

`erase(member)` deletes all of it and returns an `Erasure` with the count of each. The copies the member traded away
belong to other members and stay theirs: a copy remembers its source, never the members it went through nor the
key it was given under. That key, which may name the member or derive from them, is exported to them alone and erased
with them; once erased, it may give a copy again. Their
activity is erased by `tilttek/activity`, and their offers by `tilttek/exchange`.
