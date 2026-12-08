# CoolCounter (coolcounter)

## 1.0.0 - 08/12/2026

Première version publique, libre et open source (OSL 3.0).

- produit vendu uniquement en boutique : fiche active dont « Disponible à la vente » est décochée, sans case ni table supplémentaire
- message à la place de la quantité et du bouton d'achat (`displayProductActions`), réglable par langue, conservé au changement de déclinaison
- rupture alignée sur la case à l'enregistrement de la fiche : « commandes autorisées » quand elle est décochée (plus de bloc « Prévenez-moi » ni de vignette barrée), « par défaut » quand on la recoche ; une précommande réglée à la main sur une fiche en vente n'est pas touchée
- import CSV, API et duplication couverts (`actionObjectProductAddAfter`, `actionObjectProductUpdateAfter`)
- balisage schema.org `InStoreOnly` sur la fiche et dans les listes (`actionPresentProduct`)
- fiches déjà décochées alignées à l'installation, bouton « Vérifier maintenant » dans la configuration
- message par défaut en français, anglais, allemand, espagnol, italien, néerlandais et portugais
- page de configuration : réglages, onglet Modules ZM40 (liste des modules et vérification des mises à jour, désactivables), pied de page commun avec la charte pour une cybersécurité responsable
