# Upgrading

## From 0.2 to 0.3

Each key of `tilttek_generator.limits` now sets the limit it names. Until 0.2.7, the keys were passed in the order in
which they were written: an application that wrote only some of them, or wrote them in another order than the
documentation, ran with other limits than those it asked for. Check the values it writes; they apply from this version
on. An application that writes no limit, or all of them in the order of the [configuration](configuration.md), keeps
its own.

The catalog and the draws also have new limits, listed there: a catalog or a draw that goes past one, accepted before,
is refused. Raise the limit it names:

```yaml
tilttek_generator:
    limits:
        files: 2000
```
