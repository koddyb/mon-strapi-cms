=== VVTL — Boutique vélo (adaptation de Tabula Ecommerce) ===
Contributors: pixelhubstudio
Tags: woocommerce, elementor, astra, boutique, e-commerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.0
WC requires at least: 8.5
WC tested up to: 11.2
Stable tag: 1.5.24
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Édition VVTL de Tabula Ecommerce : une extension WordPress avec un assistant de création de boutique, un catalogue d’exemple de vélos et accessoires et une identité visuelle dédiée. Basée sur Tabula Ecommerce de PixelHub Studio, sous licence GPL-2.0-or-later.

== Description ==

Tabula Ecommerce est la déclinaison boutique de Tabula. Même principe : un modèle de base pensé pour vendre, à remplir avec vos textes et vos photos, et une bibliothèque de sections Elementor V4 natives qui s'enchaînent dans n'importe quel ordre.

Cette édition conserve le fonctionnement d’une extension WordPress et prépare les nouveaux sites avec le nom VVTL, une palette dédiée et des exemples de vélos et d’accessoires. Les exemples sont à vérifier et à remplacer avant la mise en ligne. Elle ne constitue pas un thème WordPress autonome.

**L'assistant (6 étapes)**

1. **Votre entreprise** : nom, activité, e-mail, téléphone, adresse, logo.
2. **Votre boutique** : ce que vous vendez (mode, maison, beauté, épicerie, artisanat…), prix de la livraison, seuil de livraison offerte, retrait sur place, moyens de paiement (carte avec Stripe, virement, paiement au retrait), produits d'exemple.
3. **Thème**, 4. **Couleurs et police** : aperçu réel, en direct.
5. **Pages** : Accueil, Boutique, À propos, Contact, Livraison et retours, Questions fréquentes, Conditions générales de vente, Mentions légales, Confidentialité.
6. **Nettoyage**.

Tabula installe Astra, Elementor, WPForms Lite et WooCommerce, puis règle WooCommerce pour la France : euros, adresses françaises, zone de livraison France, tarifs, livraison offerte, paiements, e-mails de commande aux couleurs du site, pages Panier, Commande et Mon compte, adresses en français (/produit/, /categorie/). L'assistant de WooCommerce ne s'ouvre pas : tout est déjà fait.

**Le modèle de boutique**

* Accueil : héros photo, réassurance, catégories, nouveautés, carte d'offre au milieu des produits, « shop the look », avis avec note globale, best-sellers, newsletter, galerie Instagram.
* Boutique, catégories et fiche produit : modèles natifs d'Astra, habillés par la charte et réglables dans Apparence › Personnaliser › WooCommerce (ordre des éléments, colonnes, cartes, onglets, barre d'achat collante, fil d'Ariane). Section commune facultative sous toutes les fiches.
* Panier latéral à chaque ajout (quantités, jauge « Plus que 12 € pour la livraison offerte »), panier et commande en étapes, paiement rassurant, compte client.

**244 sections boutique**

Pour chaque catégorie, des sections simples, créatives et avancées : héros, titres de page, produits et carrousels, catégories et collections, promotions (bannières, code, kit de bienvenue, formules), réassurance (garanties, presse, paiement en 3 fois, comparatif), lookbook et galeries, avis clients, marque et engagement, étapes, newsletter (formulaire WPForms créé automatiquement), questions fréquentes, contact, contenus (guide des tailles, entretien, comparatif) et journal. Elles utilisent trois widgets dynamiques (Produits, Catégories de produits, Produit vedette) : les produits s'y affichent et s'y mettent à jour tout seuls.

**Une interface simple au lieu de l'administration de WooCommerce**

* **Boutique** : ventes, commandes, panier moyen, commandes à préparer, liste « À faire » (produits d'exemple, carte bancaire, IBAN, ruptures de stock), meilleures ventes.
* **Produits** : liste avec recherche et filtres, fiche d'édition en une page : nom, descriptions, photos, versions (taille, couleur… avec prix et stock par version), prix promo programmable, stock, catégories, mise en avant. Duplication, corbeille, catégories avec image.
* **Commandes** : à traiter, détail, adresses, « Paiement reçu », « Marquer comme expédiée » avec numéro de suivi envoyé au client.
* **Apparence** : raccourcis vers les réglages d'Astra (fiche produit, catalogue), cartes des sections, barre d'annonce, mini-panier, garanties, section commune.
* **Réglages** : livraison, paiements, coordonnées bancaires.

Les données restent celles de WooCommerce : les réglages avancés sont toujours accessibles dans WooCommerce.

**Compatibilité** : WooCommerce 8.5 et plus (HPOS compatible), Elementor 4 (éléments atomiques), Astra gratuit. Tabula Ecommerce remplace Tabula : n'activez pas les deux en même temps.

== Changelog ==

= 1.5.24 =
* Édition VVTL : identité par défaut, palette dédiée et produits d’exemple pour une boutique de vélos.
* Désactivation des mises à jour automatiques de l’extension d’origine afin de ne pas écraser cette adaptation.

= 1.5.23 =
* Sécurité : dans les grilles de produits, le bouton « Voir plus », les filtres et le tri chargent toujours les produits depuis votre site. Un compte Auteur ou Contributeur pouvait publier un bloc qui chargeait du contenu venu d'un autre site. Mise à jour recommandée.

= 1.5.22 =
* Éditeur Elementor : l'en-tête n'est plus remonté de la hauteur de la barre d'annonce. La barre s'affiche en haut de l'aperçu, sans espace vide sous l'en-tête.

= 1.5.21 =
* Bouton « Ajouter au panier » de la fiche produit (et autres boutons d'Astra) : texte blanc comme tous les autres boutons. Astra choisissait lui-même un texte noir sur une marque moyennement claire, comme un orange. Une couleur réglée dans Personnaliser est conservée.

= 1.5.20 =
* Couleur de la marque : icônes, étoiles, coches « Achat vérifié », numéros et repères prennent exactement la couleur des boutons, au lieu d'une version assombrie qui les rendait ternes. Elle n'est ajustée que si elle se verrait à peine sur le fond (marque très claire, jaune ou vert vif). Les liens dans le texte des articles gardent une version lisible.

= 1.5.19 =
* Barre d'annonce : après la mise à jour en 1.5.18, elle restait masquée tant qu'aucun administrateur n'avait ouvert l'administration. Elle passe désormais dans l'en-tête d'Astra dès la première page vue.

= 1.5.18 =
* Espacement entre sections : le même écart partout entre deux sections au même fond, y compris sous un titre de page, sous un panneau encadré et dans les pages construites autrement que par l'assistant (copier-coller, import). Il est recalculé à chaque affichage : plus de marges doublées.
* Pages Livraison et CGV : le texte ne touche plus un titre de page posé sur une photo.
* Nouveau titre de page « Titre à gauche, centré sur une photo plein cadre » (surtitre, titre et texte l'un sous l'autre). « Assortir les titres » le propose pour les héros photo dont le texte est à gauche.
* Étoiles des avis à la couleur de la marque (sections, cartes produits, fiche produit), en version claire sur une photo ou un fond sombre.
* Icônes posées sur une pastille (garanties, contact, chevrons des questions fréquentes, panier) : noires sur fond gris, blanches en section sombre. Une marque claire assombrie pour rester lisible les rendait ternes ; la marque reste sur les boutons, étoiles, badges et liens. Les pages déjà créées sont mises à jour.
* Barre d'annonce : elle fait désormais partie de l'en-tête d'Astra (rangée du haut, élément HTML 1), réglable dans Personnaliser › En-tête comme le reste. Même rendu, même texte ; elle défile toujours avec la page, la barre principale reste en haut.

= 1.5.17 =
* Sécurité : la section et le code court « Produit à la une » n'affichent plus un produit non publié (brouillon, privé, en attente) aux visiteurs ; seules les personnes qui peuvent modifier ce produit le voient encore.

= 1.5.16 =
* Pays de la boutique choisi dans l'assistant (étape « Votre boutique », juste au-dessus des frais de livraison) : tous les pays de WooCommerce, plus « Canada — Québec ».
* Pays proposé par défaut d'après les réglages de WordPress (pays de WooCommerce, sinon fuseau horaire, sinon langue du site) au lieu de la France pour tout le monde.
* Menu déroulant avec recherche (sans accents), pays francophones suggérés en premier, navigation au clavier.
* Le pays règle la devise, les formats de prix, les unités, la zone de livraison et les textes de la boutique (« Livraison offerte au Maroc dès 600 DH ») ; les frais proposés et les prix des produits d'exemple suivent la devise.
* Zone Europe proposée seulement aux boutiques européennes.

= 1.5.15 =
* Mises à jour depuis le tableau de bord : WordPress propose désormais chaque nouvelle version de Tabula Ecommerce (Extensions › « Mettre à jour »), téléchargée depuis tabulawp.com avec contrôle d'empreinte.
* Mises à jour automatiques activées par défaut (désactivables dans Extensions › « Désactiver les mises à jour auto », choix respecté).
* Balise « generator » Tabula Ecommerce dans l'en-tête des pages, comme WordPress et Elementor.

= 1.5.14 =
* Catalogue : le filtre « Catégories » affichait « Aucune catégorie de produit » tant que les catégories n'avaient jamais été réordonnées par glisser-déposer. Elles sont maintenant toujours listées, et chaque nouvelle catégorie prend place à la suite des autres.

= 1.5.13 =
* Descriptions des produits : même écart au-dessus de « Description courte » que pour les autres champs. Un clic sur le titre du champ ou sur la barre de mise en forme place le curseur dans le texte ; les boutons ne s'allument que pour le style réellement appliqué (l'italique paraissait activé après un clic sur la barre).
* Panier vide : le titre « Nos produits du moment » n'apparaît plus quand la boutique n'a encore aucun produit.

= 1.5.12 =
* Panier refait : les articles en liste (photo, nom et prix, quantité, total, retirer) et le total dans une carte à droite qui suit le défilement. Sur mobile, chaque article tient à côté de sa photo (fini le tableau empilé « Produit: / Prix: »). La bande claire derrière les titres du tableau (visible sur les fonds teintés) disparaît.
* Panier : la quantité met le panier à jour d'elle-même (boutons − et + ou chiffre tapé), le bouton grisé « Mettre à jour le panier » n'apparaît plus. Bouton du code promo raccourci (« Appliquer ») et « Retirer » sans crochets ; dans le total, montants alignés à droite et livraison sur toute la largeur.
* Produits : les descriptions courte et détaillée ont un petit éditeur (gras, italique, liste à puces, liste numérotée). Les listes existantes étaient aplaties à l'ouverture et perdues à l'enregistrement : elles sont maintenant conservées. Le texte collé depuis Word ou une page web garde ses listes, sans styles parasites.
* Fiche produit : les listes de la description sont alignées sur le texte.
* Accueil de la boutique : « Supprimer les exemples » ouvre la confirmation sur place (elle n'apparaissait qu'en allant dans Produits).

= 1.5.11 =
* Apparence : l'onglet ouvre directement les réglages de la boutique (cartes produits, annonce, panier, garanties, sections sous les fiches). « Couleurs et police » est une carte en tête de page, avec un aperçu de la charte (« Aa » dans la police des titres, couleurs réellement appliquées), qui ouvre l'éditeur et son aperçu en direct (l'aperçu ne s'affichait plus en 1.5.10).
* Codes promo : « Produits concernés » remplace la note interne. On recherche et on ajoute des produits précis ; le code ne s'applique qu'à eux (et aux catégories choisies). Les notes déjà saisies sont conservées.
* Livraison : la zone France créée par l'assistant ne contient plus que la France (Monaco s'ajoute au besoin).

= 1.5.10 =
* Survols progressifs partout : zoom des photos (1 s, en douceur à l'aller comme au retour), boutons, liens et cartes qui se soulèvent. La version gratuite d'Elementor n'écrit pas la transition des classes globales : l'extension l'ajoute (une transition réglée dans Elementor reste prioritaire).
* Section « Deux grandes cartes collection » (accueil du modèle de base) : voile plus léger au repos, qui fonce progressivement au survol (nouvelle classe « tb-veil-hover », à retirer dans Elementor pour garder un voile fixe).
* Codes promo dans Tabula (Produits › Codes promo) : créer, modifier, désactiver ou supprimer les codes promo de WooCommerce. Pourcentage ou montant fixe, livraison offerte, panier minimum, date de fin, nombre d'utilisations, une fois par client, non cumulable, hors promotions, catégories concernées. Les options avancées restent dans WooCommerce.
* Le code BIENVENUE10 annoncé par la section « Offre de bienvenue » est créé par l'assistant (−10 %, une fois par client) : il fonctionne dès l'installation.
* Livraison offerte : accordée dès le seuil ou avec un code promo « livraison offerte » (sans seuil, seulement avec un tel code). Appliqué à l'enregistrement de la livraison.
* Interface simplifiée, tous les réglages conservés : 6 onglets au lieu de 8. Apparence regroupe « Couleurs et police » et « Boutique » ; Pages regroupe « Vos pages », « Ajouter une page » et « Sections » (ancienne Bibliothèque) ; Réglages est découpé en « Livraison et paiement », « Identité et contact » et « Options », chacun avec un seul bouton Enregistrer ; Produits a ses sous-onglets Produits, Catégories et Codes promo. Le tableau de bord de la boutique ne répète plus les blocs des autres onglets.
* Garanties du produit vedette : icônes avec un nom en français et un aperçu (au lieu des noms techniques) ; l'icône « cadeau », qui n'existait pas et s'affichait comme une coche, est retirée.

= 1.5.9 =
* Pied de page : plus aucun trait clair entre la dernière section (sur photo) et le pied de page, sur le site comme dans l'aperçu de l'assistant. Le filet, quand il reste (dernière section de fond uni), est peint sur le fond du pied de page au lieu de laisser voir le fond blanc de la page.
* Modèle de base, boutons reliés à leur vraie destination : « Nouveautés » et « Meilleures ventes » ouvrent la boutique triée, « Voir le produit » le produit mis en avant (la boutique s'il n'y en a pas), « Voir les mieux notés » (anciennement « Lire tous les avis ») la boutique triée par note, « Découvrir notre histoire » descend au mot de la fondatrice, « Écrivez-nous » (Contact) au formulaire, « Conditions de retour » ouvre les CGV, « Retour à l'accueil » l'accueil. Produits d'exemple supprimés : les boutons qui y menaient renvoient vers la boutique.
* Section « Pourquoi Votre marque ? » (aussi sous les fiches produits) : retrait de la mention « Fiches techniques et résultats de nos contrôles disponibles sur simple demande ».
* Cartes produits : retrait des pastilles de couleur (logique peu lisible, teintes devinées d'après le nom).

= 1.5.8 =
* Bibliothèque : chaque section s'insère telle qu'elle apparaît sur sa vignette, quel que soit le thème. En thème Light, une section sombre reste sombre ; en thème Sombre, une section claire reste claire (classe « tb-hors-theme » sur la section, à retirer dans Elementor pour qu'elle suive le thème). En-tête transparent, logos et espacement entre sections suivent.
* Retrait des versions claires / sombres des sections et du sélecteur « Tous / Clair / Sombre » de la 1.5.7 (versions claires des sections sur photo trop pâles).

= 1.5.7 =
* Bibliothèque : chaque section existe en version claire et en version sombre (333 sur 373). En thème Contraste, un sélecteur « Tous / Clair / Sombre » au-dessus des sections ; en thème Light, toutes les sections sont proposées sur fond clair, en thème Sombre sur fond sombre. Aperçus des deux versions.
* Nouvelles couleurs de la charte : voiles clairs des photos (versions claires des sections sur photo).

= 1.5.6 =
* Fiche produit dans Pages : les sections affichées sous chaque fiche produit sont une page privée « Fiche produit » (Pages et Tabula › Pages), modifiable avec Elementor ; seules ces sections changent, pas le contenu des produits. Les boutiques existantes la reçoivent avec leurs sections actuelles.
* Zones de livraison dans Tabula › Réglages : celles de WooCommerce, en simple. Nom, pays (raccourci « Union européenne »), prix, livraison offerte et retrait par zone, plus le reste du monde ; tout est enregistré dans WooCommerce, dont les réglages avancés (départements, codes postaux, autres modes d'envoi) sont conservés.
* Images de produits disparues (médiathèque vidée par « Remettre WordPress à zéro ») : réparées automatiquement, les produits d'exemple reprennent leurs images.
* Thème Light : le logo du pied de page garde ses couleurs (il passait en blanc).
* Aperçu de l'assistant : plus de fines lignes entre les sections (fond de page aligné sur le thème).
* Bibliothèque : section « Vente flash » à compte à rebours figé retirée (373 sections).

= 1.5.5 =
* Livraison hors de France : zones « Europe » (Union européenne et Suisse) et « Reste du monde », chacune avec son prix (et sa livraison offerte pour l'Europe), dans l'assistant et dans Tabula › Réglages. Elles sont créées dans les zones d'expédition de WooCommerce et les pays de vente suivent.
* Barre d'annonce : « Livraison offerte dès 60 € d'achat » (le montant suit le seuil choisi), modifiable aussi dans Apparence › Personnaliser › En-tête › Barre d'annonce.
* Sections sous les fiches produits (nouvelles boutiques) : « Pourquoi nous », avis clients, questions fréquentes.
* Texte sélectionné lisible sur les sections sombres, sur photo et dans le pied de page (quelle que soit la palette).
* Tri du catalogue et listes déroulantes : chevron à la même distance du bord que le texte.
* Mobile, après revue des 374 sections : bandeau de réassurance en 2 × 2, dernière catégorie en bandeau quand elles sont en nombre impair, grandes grilles de produits en rangée à faire défiler, onglets sur une seule ligne.
* Montants ronds sans centimes dans les textes (« dès 60 € »).

= 1.5.4 =
* Aperçu de l'assistant : photo de fond sur le bandeau « Offre de bienvenue », plus de filet sous l'en-tête en version mobile.
* Plus de filet entre une dernière section sur photo et le pied de page (il reste sous une dernière section unie, pour l'en détacher).
* Fiche produit : loupe de la galerie centrée dans son bouton.

= 1.5.3 =
* Personnaliser › WooCommerce › Produit seul réorganisé dans l'ordre de la fiche : Galerie et résumé (vignettes, résumé fixe, fil d'Ariane), Éléments du résumé (ordre glisser-déposer, avec une aide), Réglages des éléments (mention à côté du prix, coches, disposition et boutons des options), Sous le bouton d'achat, Barre d'achat collante, Sous chaque fiche produit. Réglages d'Astra et de Tabula mêlés au bon endroit, intitulés courts avec une aide « ? » au survol, icônes de réassurance nommées en français.

= 1.5.2 =
* Virement bancaire désactivé par défaut dans l'assistant (à activer dans Tabula › Réglages). Avec WooPayments ou Stripe, la boutique attend l'activation de la carte : Tabula › Boutique le signale en tête (« Vos clients ne peuvent pas encore payer ») avec le bouton d'activation. Sans carte, le virement reste activé pour que la boutique puisse encaisser.

= 1.5.1 =
* Paiement par carte : WooPayments par défaut dans l'assistant (le plus simple : intégré à WooCommerce, carte, Apple Pay et Google Pay, activation en quelques minutes sans quitter WordPress). Stripe reste au choix pour ceux qui ont déjà un compte.
* Rappel « Activer le paiement par carte » sur l'écran de fin et dans Tabula › Boutique tant que le compte n'est pas validé ; la carte n'est proposée aux clients qu'une fois le compte prêt (le virement reste actif en attendant).
* Les extensions de paiement (WooPayments, Stripe, PayPal) ne sont plus retirées par le nettoyage.

= 1.5.0 =
* Un seul menu pour la fiche produit : les réglages Tabula (résumé collant, vignettes, coches, options en boutons, stock, date de livraison, réassurance, accordéons) sont dans la section « Produit » d'Astra (Personnaliser › WooCommerce › Produit), avec ses interrupteurs ; les options d'un élément n'apparaissent que s'il est activé.
* Sections communes sous les fiches produits, posées par défaut : « Pourquoi nous » (3 raisons), tableau comparatif et questions fréquentes avec contact, en pleine largeur entre la fiche et les produits similaires. Une section Elementor modifiable une fois pour toutes les fiches, à choisir (ou retirer) dans Personnaliser › WooCommerce › Produit › Sous chaque fiche produit ; les boutiques existantes la reçoivent si aucune n'était choisie.
* Avis clients désactivés au départ sur les nouvelles boutiques (WooCommerce › Réglages › Produits pour les activer).
* Logos de paiement par défaut alignés sur Stripe : Visa, Mastercard, Amex, Apple Pay.

= 1.4.9 =
* Fiche produit pensée pour la conversion, réglable dans Apparence › Personnaliser › WooCommerce › « Fiche produit (Tabula) » : résumé qui suit le défilement, vignettes sous la photo ou à gauche, points forts en coches, options (taille, couleur…) en boutons, indicateur de stock (« Plus que 3 en stock »), date de livraison estimée, réassurance en 3 icônes, description et informations en accordéons sous le bouton, avis en pleine largeur avec note moyenne. Chaque élément a son interrupteur et ses textes ; l'ordre (note, titre, prix…), les logos de paiement et la barre d'achat collante restent les réglages d'Astra.
* Nouvelles valeurs de départ d'Astra pour la fiche produit : note au-dessus du titre, logos de paiement (Visa, Mastercard, Amex, PayPal, Apple Pay) sous un bouton d'achat pleine largeur.
* 40 nouvelles sections inspirées des meilleures boutiques : en-têtes avec note et garanties, bénéfices et comparatifs (nouvelle catégorie : tableau comparatif, « nous / les autres », onglets avant / après, chiffres clés), avis (cartes vérifiées, presse, avant / après, mosaïque d'experts, photos clients), récit de marque, étapes et frise de résultats, FAQ avec contact, routine, pack, raisons numérotées.
* Bibliothèque : catégories dans l'ordre où l'on compose une page (haut de page, produits, pourquoi acheter, marque, aide, contenu).
* Produits d'exemple : trois points forts dans la description courte.

= 1.4.8 =
* Nouveau modèle de base de la boutique : les 10 pages (accueil, à propos, contact, questions fréquentes, livraison et retours, blog, CGV, mentions légales, confidentialité, page 404) reprennent les compositions faites à la main sur un site boutique, avec les images de substitution.
* Questions fréquentes : page par thèmes (commande et paiement, livraison, retours et échanges, produits), 16 questions et réponses rédigées, sommaire et contact à gauche.
* Titres de page en panneau photo un peu plus hauts sur toutes les pages.
* « À propos » (photo et deux boutons) : photo de 700 px de haut sur ordinateur. « Résultats » : une icône par carte.
* Liens « Lire tous les avis » : vers la boutique (les avis sont sur les fiches produits) au lieu d'un lien vide.

= 1.4.7 =
* Page boutique et catégories : fil d'Ariane et titre en pleine largeur au-dessus des filtres et des produits ; « Filtres » aligné sur la ligne « résultats / tri » ; cases à cocher pour les couleurs et autres valeurs, pastilles pour les tailles (S, M, XL…), nombres sans parenthèses, fourchette de prix lisible (« 10 € – 90 € ») ; sur tablette et mobile, titre puis « Filtrer » et tri côte à côte.
* Photos des produits : toutes les sections suivent le format choisi pour la boutique (plus de mélange carré / portrait d'une section à l'autre).
* Produits d'exemple : des noms du métier choisi (« T-shirt en coton bio », « Vase en céramique »…) au lieu de « Nom de votre premier produit » ; ceux d'une boutique déjà créée sont renommés s'ils n'ont pas été modifiés.
* Héros de l'accueil : titre puis texte dessous, bouton à droite ; nouveau titre d'exemple.
* Formulaires newsletter : e-mail et bouton sur une ligne, consentement discret dessous ; cartes avec un retrait égal tout autour.
* Assortir les titres : quand le héros de l'accueil change (enregistré dans Elementor), Tabula propose d'appliquer le titre de page de la même famille aux autres pages (textes et photo gardés, révision conservée). Quatre nouveaux titres de page : photo plein cadre (titre en bas ou centré), titre et photo côte à côte (fond clair ou sombre).
* Sections : en-têtes « titre, texte et lien » avec le texte sous le titre et le lien seul à droite ; photo des offres et de la newsletter à la hauteur du texte.
* Robustesse (repris de Tabula) : liens des pages créées une à une corrigés (plus de boutons « # »), mise à jour sans bloquer l'ouverture d'Elementor, assistant protégé contre le double clic, bibliothèque qui se recharge en cas d'erreur, droits vérifiés à chaque étape, adresse de la grille dynamique sûre, recherche d'icônes en français, bibliothèque en colonnes sans trous, aperçus plus rapides.
* Vignettes des modèles de pages (Tabula › Pages) : celles de la boutique (certaines montraient la vitrine).

= 1.4.6 =
* E-mails sans SMTP qui arrivent (et pas en indésirables) : les notifications des formulaires de contact et de newsletter partent de « noreply@ » + domaine du site, avec l'adresse de retour alignée (SPF/DMARC) ; l'expéditeur suit le domaine si le site change d'adresse ; sur un site local, rien ne change.
* Formulaire de contact : objet « Nouvelle demande de contact : nom du visiteur », « Répondre » écrit directement au visiteur, page d'envoi rappelée dans le message, anti-spam (et Akismet s'il est installé). Les formulaires déjà créés sont mis à jour sans écraser ce qui a été réglé à la main dans WPForms.
* E-mails de WooCommerce : une adresse d'expéditeur d'un autre domaine que le site (Gmail, Outlook…) est remplacée à l'envoi par « noreply@ » + domaine ; les clients qui répondent écrivent toujours à l'adresse de la boutique, et les e-mails pour la boutique répondent toujours au client. Une adresse du domaine du site est gardée telle quelle.

= 1.4.5 =
* Page de confirmation : plus de coche à côté du numéro de commande (doublon des étapes) ; l'étape « Confirmation » est cochée comme les deux autres ; numéro, titre et phrase alignés.

= 1.4.4 =
* Options des produits (taille, couleur, contenance…) en attributs globaux de WooCommerce (Produits › Attributs) : les filtres du catalogue par taille, couleur… fonctionnent pour tous les produits. Un nouvel attribut ajoute tout seul son filtre dans la barre latérale (sauf si les filtres ont été retirés). Les produits existants passent en attributs globaux à leur prochain enregistrement dans Tabula, sans perdre prix, promotions, stocks ni photos de leurs versions ; un nom réservé par WordPress garde une option propre au produit.
* Produits d'exemple en attributs globaux (filtre Couleur dès la création).
* Coches des étapes du panier centrées dans leurs cercles.

= 1.4.3 =
* Filtres du catalogue : barre latérale à gauche sur la boutique et les catégories, avec les widgets natifs de WooCommerce (filtres actifs, catégories, prix, attributs globaux, note), modifiables dans Apparence › Widgets ; sur mobile, bouton « Filtrer » à côté du tri qui ouvre les filtres en panneau. Raccourci dans Tabula › Apparence.
* Page de confirmation de commande refaite : coche, numéro et grand titre, e-mail de confirmation, résumé en une carte, détail de la commande à gauche, adresses à droite, « Continuer mes achats ».
* Page Commande : « Déjà client ? » et « Vous avez un code promo ? » en lignes discrètes (plus d'allure d'alerte), code promo dans une petite carte ; marge sous le bouton Commander ; cases à cocher à la couleur de la marque.
* Étapes du panier : alignées sur le contenu, étapes franchies cochées.
* Panier latéral au-dessus de la barre d'administration de WordPress.
* Plus de pointillés autour d'un lien ou d'un bouton cliqué (le contour reste au clavier).

= 1.4.2 =
* Héros et titres de page : autant d'espace sous le contenu qu'au-dessus (la marge basse reprend la marge haute réglée sur la section), sauf quand une image est volontairement posée sur le bas de la section.
* Pages boutique (catalogue, panier, commande, compte) : même espace sous l'en-tête du site et sous le titre que les autres pages ; sur mobile, le compteur de résultats et le tri l'un sous l'autre.
* Tabula › Boutique propose de recréer les pages pour en profiter sur un site déjà créé.

= 1.4.1 =
* Correctifs de Tabula 3.7 repris pour la boutique.
* Couleurs : texte des boutons choisi selon le contraste perçu (APCA) : blanc sur corail, émeraude ou orange, foncé sur une marque claire ; une marque foncée éclaircie sur fond sombre garde sa teinte (un vert reste vert) ; libellés de marque à 4,5:1.
* Photos : voiles un peu plus denses, pour un texte blanc lisible sur une vraie photo claire (toujours noirs neutres).
* Éditeur Elementor : l'en-tête ne recouvre plus la première section et ne bloque plus ses poignées, même quand Elementor perd sa propre classe d'éditeur ; calques de la Structure nommés « Image · … », « Icône · … », « … · image de fond ».
* Espacement automatique : le retrait d'une section encadrée disparaît contre une voisine du même fond et reste contre un autre fond.
* Remise à zéro : les pages WooCommerce (boutique, panier, commande, compte) ne sont jamais supprimées.
* Assistant plus sûr : droits vérifiés étape par étape (création des pages possible même si l'installation d'extensions est bloquée), remise à zéro seulement si elle est demandée, Tabula Ecommerce protégé quel que soit le nom de son dossier.
* Formulaire de contact : champs côte à côte empilés sur téléphone, pas de marge au-dessus du premier champ.

= 1.4.0 =
* 60 nouvelles sections pensées pour vendre (330 au total), d'après les boutiques fournies en inspiration : nouvelle catégorie « Photos plein cadre » (produit en situation, bord à bord, avec ou sans texte : légende, bande, titre en bas, carte produit, nom de collection géant, moitié photo / moitié texte, triptyque, repères du look), héros photo plein cadre, titre géant et grande photo, produit vedette, grilles « Nouveautés », bande sombre en carrousel, rangées alternées, duo bento, classement des ventes, mosaïques de collections, catégories en pictos, offre magasin « −50 % », bande de réassurance en capitales, chiffres clés, « Pourquoi nous ? », newsletter sur photo, Instagram bord à bord.
* Bibliothèque : vignettes avec de vraies photos (les sections insérées gardent leurs images à remplacer).
* Assistant : l'aperçu montre une vraie boutique (photos, produits, textes) ; plus de demande « accéder à d'autres applis et services sur cet appareil » dans Chrome (l'aperçu ne contient plus aucune adresse locale).
* Thèmes : Light (sections gris clair) et Contraste (sections sombres) se distinguent vraiment sur l'accueil ; un panneau encadré qui suit une bande d'un autre fond garde son espace.
* Étape Pages : Accueil, À propos, Contact, Questions fréquentes, Blog, Livraison et retours, CGV, Mentions légales, Confidentialité ; Questions fréquentes, Blog et Livraison décochés par défaut.
* Coches et interrupteurs de l'interface : coche blanche sur violet, bien visible.
* Éditeur produit : photo de chaque version directement dans le tableau des versions (plus de case à cocher ; une photo choisie pour une couleur va aussi aux autres tailles de cette couleur) ; catégories en puces à cocher.
* Catalogue et fiche produit (gabarits natifs d'Astra, toujours réglables dans Personnaliser) : photos à la même proportion, grand titre produit, prix, choix des versions, quantité, onglets soulignés, produits similaires, badges et tri soignés.
* En-tête : l'icône compte mène à « Mon compte » (connecté ou non) ; recherche, compte et panier au même trait, même taille, alignés.
* Newsletter posée sur un fond sombre ou une photo : texte de consentement lisible.

= 1.3.0 =
* 180 nouvelles sections boutique : 12 par catégorie (5 simples, 4 créatives, 3 avancées), d'après les inspirations et les grandes boutiques (IM8, Casper) : bannières d'offres, gammes « À partir de », formules avec « Meilleure offre », kit de bienvenue, paiement en 3 fois, « Vu dans la presse », comparatifs, guide des tailles, mot de la fondatrice, centre d'aide, suivi de commande…
* Pages À propos (mot de la fondatrice, valeurs, avis) et Livraison et retours (retour en trois étapes) enrichies.
* Carrousels : flèches sous les produits (elles ne gênent plus le titre) ; sur mobile, la carte suivante dépasse pour montrer qu'on peut faire défiler.
* Les widgets Produits, Catégories, Produit vedette et Articles prennent toute la largeur partout ; les photos d'articles remplissent leur cadre.

= 1.2.1 =
* Fiche produit et catalogue : modèles natifs d'Astra, entièrement réglables dans Apparence › Personnaliser › WooCommerce (ordre des éléments, onglets, barre d'achat collante, fil d'Ariane, colonnes, nombre de produits, contenu des cartes). Tabula ne fait plus que les habiller aux couleurs de la charte et pose de bonnes valeurs de départ.
* Tabula › Apparence (ex-« Fiche produit ») : raccourcis vers les réglages d'Astra ; garde les cartes des sections Tabula, l'annonce, le mini-panier, les garanties du produit vedette et la section commune sous les fiches.
* Carrousels : flèches rondes, masquées s'il n'y a rien à faire défiler, grisées en bout de course ; « Meilleures ventes » toujours sur une rangée complète ; style « carte » sans ombre.

= 1.2.0 =
* Site déjà passé par Tabula (vitrine ou ancienne version) : l'assistant boutique s'ouvre et transforme le site (anciennes pages Tabula à la corbeille, style boutique) ; quand le modèle évolue, Tabula › Boutique propose de recréer les pages.
* Assistant : une page qui n'a pas pu être créée arrête l'étape (« Réessayer ») au lieu de laisser un site sans accueil ni menu.
* Produits à options : l'interrupteur « plusieurs versions » réagit au premier clic (le clic n'est plus perdu après la saisie du prix) ; conversion simple ↔ options fiable même avec un cache d'objets.
* Aperçu de l'assistant : les thèmes et palettes s'appliquent vraiment à l'aperçu.
* Accueil refait d'après les inspirations : grande photo encadrée, produits avec puces de catégories, deux collections, look, marque, meilleures ventes, avis, garanties, newsletter sur photo, Instagram.
* Fil d'Ariane au-dessus de tous les titres boutique (fiche, panier, commande, compte, catalogue) ; en-tête sans filet ; panier et paiement sans fonds blancs superposés ; un seul bouton principal dans le panier.
* Palette Prune au violet de la nouvelle identité WooCommerce (#873EFF) ; correction des palettes Forêt et Terracotta.

= 1.1.1 =
* Photos par version : l'éditeur ne prend plus la photo du produit pour celle d'une version ; Mes adresses en cartes ; titre de « Mes informations ».

= 1.1.0 =
* Fiche produit : le bloc d'achat ne passe plus sur les avis ni les produits similaires ; ajout au panier par le vrai formulaire WooCommerce (toutes les variantes, attributs WooCommerce compris) ; produits similaires toujours sur une rangée complète.
* Versions d'un produit : une photo par valeur d'option (ex. une photo par couleur), qui remplace la photo principale quand le client la choisit ; une version sans prix ne peut plus être enregistrée.
* Paiement : la boutique n'est jamais sans moyen de paiement (le virement reste actif tant que Stripe n'est pas connecté) ; alerte dans Tabula › Boutique.
* Catalogue et catégories : gabarits natifs d'Astra et WooCommerce mis en forme par la charte (titre de page, puces des catégories, tri, 4 colonnes, pagination).
* Mon compte redessiné : connexion et inscription en deux cartes, tableau de bord (dernière commande, raccourcis), navigation avec icônes, commandes, adresses en cartes, informations.
* Un seul style partout : en-tête plein sur toutes les pages, même titre de page compact (pages, catalogue, catégories, panier, commande, compte).
* Thèmes : Light (blanc et gris clair), Contraste (blanc et noir), Sombre. Nouvelles palettes boutique, dont Prune (violet, par défaut) et quatre palettes à fond teinté (Lin, Caramel, Olive, Sauge, Poudré).
* Bibliothèque : 61 sections boutique et 26 sections utiles (contact, questions, textes légaux, blog, 404) ; les sections vitrine sont retirées.
* Modèle de base repensé pour vendre : accueil en parcours d'achat (promesse, réassurance, catégories, meilleures ventes, engagement, produit vedette, avis, nouveautés, newsletter).
* Interface Tabula Ecommerce aux couleurs violettes.

= 1.0.0 =
* Charte boutique plus sobre : fonds blancs, gris clair, gris foncé et noir neutres (plus de teinte de palette ni de dégradé sur les sections sombres et le pied de page) ; la couleur de marque reste sur les boutons, les icônes et les petits détails ; libellés, catégories, étoiles, badges promo et prix barrés en neutre.
* L'aperçu de l'assistant (étapes Thème et Couleurs) montre la vraie page d'accueil de la boutique.
* Thèmes Light, Contraste et Sombre vérifiés sur l'accueil, la fiche produit, le panier et la commande ; champs du formulaire d'avis et de la commande lisibles sur fond sombre.
* Fin de l'assistant : bouton « Ajouter mes produits ».
* Pages de catégories : mise en page pleine largeur (le titre et la grille ne se retrouvent plus côte à côte).
* Page Boutique : son titre ne disparaît plus après la visite d'une catégorie (cache d'Elementor).
* Images des cartes de catégories, de produits et du produit vedette : remplissent toujours leur cadre.
* Formulaire d'avis : un seul cadre. Produits d'exemple : trois images, la galerie et ses vignettes se voient tout de suite.

= 0.2.0 =
* Vignettes des 60 sections boutique dans la bibliothèque.
* Livraison offerte : la livraison payante n'est plus proposée une fois le seuil atteint.
* Versions d'un produit : changer d'options ne laisse plus de versions en double.
* Fiche produit : bloc « Avis clients » (note, nombre d'avis, formulaire), photo du produit vedette en plein cadre.
* Adresses en français (/produit/, /categorie/), plus de redirection vers l'accueil de WooCommerce, menu « Projets » masqué.
* Grilles de catégories sans case vide, pastilles de couleur visibles sur fond sombre.

= 0.1.0 =
* Première version intermédiaire : assistant boutique, modèle de base, 56 sections boutique, widgets dynamiques, panier latéral, interface Boutique / Produits / Commandes / Fiche produit.
