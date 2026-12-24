<!-- phil-dev source-sha256=0d5faabf27967a5e0a1317071a9e1ebdf6aa8cdc2134e119d3e9ae7ded585c30 -->
<!-- phil-dev source-sha256=X -->
# Mise à niveau

## De 0.2 à 0.3

Chaque clé de `tilttek_generator.limits` règle maintenant la limite qu'elle nomme. Jusqu'à la 0.2.7, les clés étaient
passées dans l'ordre où elles étaient écrites : une application qui n'en écrivait que certaines, ou dans un autre ordre
que la documentation, tournait avec d'autres limites que celles qu'elle demandait. Vérifiez les valeurs qu'elle écrit ;
elles s'appliquent à partir de cette version. Une application qui n'écrit aucune limite, ou qui les écrit toutes dans
l'ordre de la [configuration](configuration.md), garde les siennes.

Le catalogue et les tirages ont aussi de nouvelles limites, énumérées au même endroit : un catalogue ou un tirage qui en
dépasse une, accepté avant, est refusé. Relevez la limite qu'il nomme :

```yaml
tilttek_generator:
    limits:
        files: 2000
```
