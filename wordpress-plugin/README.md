# Extension WordPress VVTL

`tabula-ecommerce/` contient une extension WordPress personnalisée pour la boutique VVTL. Ce n’est pas un thème : elle reste installable et utilisable depuis l’administration WordPress, sous **Extensions → Ajouter une extension**.

## Installation

1. Compresser le dossier `tabula-ecommerce` en ZIP en conservant ce dossier comme racine de l’archive.
2. Dans WordPress, ouvrir **Extensions → Ajouter une extension → Téléverser une extension**, puis installer et activer le ZIP.
3. Suivre l’assistant Tabula pour installer/configurer WooCommerce, Elementor, Astra et WPForms.
4. Vérifier le nom, les coordonnées, le pays, la livraison et les paiements avant de publier.

Prérequis : WordPress 6.5+, PHP 8.0+, WooCommerce 8.5+, Elementor 4+ et le thème Astra. L’assistant de l’extension installe les dépendances manquantes qu’il prend en charge.

## Personnalisation VVTL

- Si le nom du site WordPress est vide ou correspond à une adresse technique, l’assistant propose **VVTL** et le slogan « Vélos, conseils et liberté. » ; un nom déjà configuré est conservé.
- Le modèle utilise la palette VVTL et propose des catégories de vélos électriques, urbains et VTT/gravel, ainsi que des variations de tailles de cadre.
- Le catalogue initial est un exemple : vérifier/remplacer les prix, caractéristiques, garanties, visuels, stocks et conditions avant toute vente.
- La recherche s’appuie sur le catalogue WooCommerce, ses catégories et les tailles de cadre. Cette adaptation n’ajoute ni GPS/carte de localisation physique ni réservation de location.
- Les mises à jour automatiques de l’extension Tabula d’origine sont désactivées pour éviter qu’une mise à jour amont n’écrase l’adaptation VVTL. Les mises à jour doivent être gérées manuellement.

L’extension est adaptée à partir de **Tabula Ecommerce 1.5.23** de PixelHub Studio. Les mentions d’auteur d’origine sont conservées et le code reste sous licence GPL-2.0-or-later.
