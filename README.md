# CoolCounter pour PrestaShop

> L'inverse de « Exclusivité web » : un produit présenté en ligne, avec son prix, mais qui ne s'achète que
> dans votre boutique physique.

Module libre et open source (OSL 3.0) pour PrestaShop 9.

![PrestaShop 9](https://img.shields.io/badge/PrestaShop-9-blue) [![Téléchargements](https://img.shields.io/github/downloads/zenmod40/coolcounter/total.svg)](https://github.com/zenmod40/coolcounter/releases) [![Version](https://img.shields.io/github/v/release/zenmod40/coolcounter)](https://github.com/zenmod40/coolcounter/releases/latest)
![License: OSL 3.0](https://img.shields.io/badge/License-OSL--3.0-blue) [![Ko-fi](https://img.shields.io/badge/Ko--fi-soutenir-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/magicgardenfrance)

## Le problème

PrestaShop sait dire « Exclusivité web », pas « uniquement en magasin ». Décocher « Disponible à la vente »
retire bien l'achat en ligne, mais une fiche sans stock affiche alors « Rupture de stock », le bloc
« Prévenez-moi lorsque le produit est disponible » et un bouton « Ajouter au panier » grisé. Google lit
« en rupture ». Pour un produit qui ne se vend qu'au comptoir, tout est faux.

## Ce que fait le module

Un seul geste : sur la fiche produit, onglet Options, décocher **Disponible à la vente**. Toute fiche active
non disponible à la vente est considérée comme vendue uniquement en boutique. Le module se charge du reste :

- la quantité et le bouton d'achat laissent place à un message, réglable par langue (« Ce produit est
  disponible uniquement dans notre boutique. ») ; le message reste en place quand le client change de
  déclinaison ;
- la rupture de la fiche passe en « commandes autorisées » : plus de bloc « Prévenez-moi », plus de badge
  rupture, et les modules qui barrent les produits épuisés (CoolCluster par exemple) ne la barrent plus ;
- le balisage schema.org annonce `InStoreOnly` (disponible en magasin uniquement) au lieu de `BackOrder` ou
  `OutOfStock`, sur la fiche comme dans les listes ;
- le panier refuse le produit, même par un lien direct : c'est le comportement natif de « Disponible à la
  vente ».

Recochez la case et la fiche redevient vendable en ligne : la rupture revient au réglage général de la
boutique. Une fiche en vente que vous avez réglée vous-même sur « commandes autorisées » (précommande) n'est
jamais modifiée.

Aucune table, aucune case ajoutée à la fiche, aucun override. Le réglage est fait sur les champs natifs, si
bien que le panier, les alertes de stock, les flux et les autres modules suivent d'eux-mêmes.

## Comment le module s'accroche

- `actionAfterUpdateProductFormHandler` : après l'enregistrement de la fiche produit (toutes les commandes du
  formulaire passées), la rupture est alignée sur la case. `actionBeforeUpdateProductFormHandler` retient
  l'état précédent, pour ne remettre « par défaut » que sur une fiche qu'on vient de recocher.
- `actionObjectProductAddAfter` et `actionObjectProductUpdateAfter` : import CSV, API, duplication.
- `displayProductActions` : le message, rendu dans le bloc d'achat ; la quantité et le bouton sont masqués par
  une règle CSS `:has()` limitée à ce bloc.
- `actionPresentProduct` : `seo_availability` passe à `https://schema.org/InStoreOnly`.

À l'installation, les fiches déjà décochées sont alignées. Le bouton « Vérifier maintenant » de la
configuration refait cette passe, utile après une modification directe en base.

## Compatibilité

PrestaShop 9.0 et suivantes, PHP 8.1 et suivantes. Aucune dépendance Composer.

Testé sur PrestaShop 9.2.0 (PHP 8.3), thèmes Classic, Hummingbird et un thème enfant de Hummingbird, avec des
produits à déclinaisons.

Le masquage du bouton vise la structure du bloc d'achat de Classic et de Hummingbird (`.product-quantity`,
`#quantity_wanted`, `[data-button-action="add-to-cart"]`). Un thème qui s'en éloigne garde son bouton grisé :
le produit reste non commandable, seul l'affichage diffère.

Message par défaut en français, anglais, allemand, espagnol, italien, néerlandais et portugais ; la page de
configuration est en français.

## Installation

1. Télécharger la dernière release (`coolcounter_vX.Y.Z.zip`).
2. Back-office, Modules, Téléverser un module.
3. Ajuster le message si besoin (Modules, CoolCounter, Configurer).
4. Sur chaque produit vendu uniquement en boutique : fiche produit, onglet Options, décocher « Disponible à la
   vente », enregistrer.

Le libellé de rupture de la fiche (« Libellé si en rupture de stock ») reste affiché au-dessus du message.
Laissez-le vide si les deux textes font doublon.

## Désinstallation

Les fiches gardent « commandes autorisées » et restent non disponibles à la vente : rien ne redevient
commandable en ligne. Le bouton grisé de votre thème réapparaît.

## Confidentialité

Le module ne collecte rien et n'appelle aucun service depuis la boutique. La page de configuration vérifie au
plus une fois par jour la dernière version publiée sur GitHub et récupère la liste des autres modules ZM40
depuis zm40.com. Ces requêtes sont anonymes : aucune donnée de la boutique n'est transmise. Vous pouvez les
désactiver dans l'onglet Modules ZM40.

## Support et services

Le module est offert à la communauté, sans support garanti. Les issues GitHub sont les bienvenues pour les bugs
et les idées. Voir [SUPPORT.md](SUPPORT.md).

Besoin d'aide à l'installation ou d'une adaptation à votre thème ? Voir [zm40.com](https://zm40.com).

## Contribuer

Les pull requests sont bienvenues. Merci de garder le style du code et d'ouvrir une issue avant les gros
changements.

## Licence

OSL 3.0 — 2026 Nicolas Michaud — ZM40 / Magic Garden — [zm40.com](https://zm40.com)

Voir [LICENSE](LICENSE) pour le texte complet.
