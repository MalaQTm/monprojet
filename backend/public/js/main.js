/* =====================================================================
   TechnoPlus — Scripts de la page d'accueil (JavaScript vanilla)
   Sommaire :
     1. Outils & préférences
     2. Traductions (FR / EN / AR)
     3. Lottie : arrêt des boucles si mouvement réduit
     4. Préloader
     5. Navbar (fond au scroll, menu mobile, défilement doux)
     6. Panneau « À propos »
     7. Scrollspy (lien actif)
     8. Apparitions au scroll
     9. Particules du hero
    10. Carrousel 3D en anneau
    11. Effet « tilt » des cartes membres
    12. Assistant IA
    13. Footer (année, retour en haut)
   ===================================================================== */
(function () {
    'use strict';

    /* =========================== 1. OUTILS & PRÉFÉRENCES =========================== */
    var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
    var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
    var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var isDesktop = function () { return window.matchMedia('(min-width: 992px)').matches; };

    /* =========================== 2. TRADUCTIONS =========================== */
    var I18N = {
        fr: {
            'a11y.skip': 'Aller au contenu',
            'nav.aria': 'Navigation principale',
            'nav.toggle': 'Ouvrir le menu',
            'nav.home': 'Accueil',
            'nav.about': 'À propos',
            'nav.services': 'Services',
            'nav.catalogue': 'Catalogue',
            'nav.community': 'Communauté',
            'nav.help': 'Aide (IA)',
            'nav.lang': 'Choisir la langue',
            'nav.login': 'Se connecter',
            'about.title': 'Qui sommes-nous ?',
            'about.text': "TechnoPlus est une entreprise casablancaise spécialisée dans la vente de matériel informatique. Notre application centralise les produits, les catégories, les fournisseurs et les mouvements de stock, met à jour les quantités automatiquement et vous alerte dès qu'un produit atteint son seuil minimum.",
            'aboutpage.title': 'Qui est <span>TechnoPlus</span> ?',
            'aboutpage.intro': "Une entreprise casablancaise spécialisée dans la vente de matériel informatique, qui s'appuie sur une gestion de stock moderne pour servir ses clients sans rupture.",
            'aboutpage.story.title': 'Notre histoire',
            'aboutpage.story.p1': 'TechnoPlus est née à Casablanca avec une idée simple : proposer du matériel informatique fiable — ordinateurs portables, écrans, unités centrales, claviers, souris et imprimantes — à des particuliers comme à des entreprises.',
            'aboutpage.story.p2': "Pour suivre un stock qui bouge chaque jour, nous avons développé notre propre application : elle centralise les produits, les catégories, les fournisseurs et les mouvements de stock, met à jour les quantités automatiquement et nous alerte dès qu'un produit atteint son seuil minimum.",
            'aboutpage.fact.city': 'Basée à Casablanca, Maroc',
            'aboutpage.fact.hardware': 'Matériel informatique neuf et garanti',
            'aboutpage.fact.stock': 'Stock suivi en temps réel',
            'aboutpage.fact.team': 'Projet réalisé par le Groupe 5 – EMSI',
            'aboutpage.pillars.title': 'Ce qui nous guide',
            'aboutpage.mission.title': 'Notre mission',
            'aboutpage.mission.text': 'Fournir le bon matériel, au bon moment, grâce à un stock toujours à jour.',
            'aboutpage.vision.title': 'Notre vision',
            'aboutpage.vision.text': 'Devenir la référence casablancaise du matériel informatique, en alliant conseil humain et outils numériques.',
            'aboutpage.values.title': 'Nos valeurs',
            'aboutpage.values.text': 'Fiabilité, transparence et réactivité envers nos clients comme envers nos fournisseurs.',
            'aboutpage.cta': 'Découvrir nos services',
            'servicespage.title': 'Ce que <span>TechnoPlus</span> fait pour vous',
            'servicespage.intro': 'De la vente du matériel au suivi de chaque article en stock, voici comment nous travaillons au quotidien.',
            'servicespage.cta': 'Voir le catalogue',
            'sp.sale.title': 'Vente de matériel informatique',
            'sp.sale.desc': 'Ordinateurs portables, écrans, unités centrales, claviers, souris et imprimantes.',
            'sp.sale.p1': 'Matériel neuf et vérifié',
            'sp.sale.p2': 'Large choix de marques',
            'sp.sale.p3': 'Conseil pour choisir le bon équipement',
            'sp.suppliers.title': 'Relation fournisseurs',
            'sp.suppliers.desc': 'Nous travaillons avec des fournisseurs fiables pour garder des prix justes.',
            'sp.suppliers.p1': 'Coordonnées centralisées',
            'sp.suppliers.p2': 'Achats reliés à chaque fournisseur',
            'sp.suppliers.p3': 'Réapprovisionnement rapide',
            'sp.products.title': 'Gestion des produits',
            'sp.products.desc': 'Chaque article est enregistré avec son prix, sa catégorie et sa quantité.',
            'sp.products.p1': 'Ajout et modification simples',
            'sp.products.p2': 'Classement par catégories',
            'sp.products.p3': 'Recherche instantanée',
            'sp.movements.title': 'Entrées & sorties de stock',
            'sp.movements.desc': 'Chaque réception ou vente met à jour le stock automatiquement.',
            'sp.movements.p1': 'Quantités toujours exactes',
            'sp.movements.p2': 'Aucune saisie en double',
            'sp.movements.p3': 'Suivi en temps réel',
            'sp.alerts.title': 'Alertes de stock',
            'sp.alerts.desc': 'Nous sommes prévenus avant la rupture pour ne jamais vous faire attendre.',
            'sp.alerts.p1': 'Seuil minimum par produit',
            'sp.alerts.p2': 'Alerte immédiate',
            'sp.alerts.p3': 'Commande anticipée',
            'sp.history.title': 'Historique & traçabilité',
            'sp.history.desc': 'Tous les mouvements sont datés et conservés.',
            'sp.history.p1': 'Qui, quoi, quand',
            'sp.history.p2': 'Contrôle facile des écarts',
            'sp.history.p3': 'Transparence totale',
            'sp.dashboard.title': 'Tableau de bord',
            'sp.dashboard.desc': 'Nos indicateurs clés et produits critiques en un coup d’œil.',
            'sp.dashboard.p1': 'Chiffres en direct',
            'sp.dashboard.p2': 'Produits à surveiller',
            'sp.dashboard.p3': 'Décisions plus rapides',
            'sp.assistant.title': 'Assistance IA',
            'sp.assistant.desc': 'Un assistant intelligent répond à vos questions à tout moment.',
            'sp.assistant.p1': 'Disponible 24 h/24',
            'sp.assistant.p2': 'En français, anglais et arabe',
            'sp.assistant.p3': 'Réponses immédiates',
            'svc.products': 'Gestion des produits',
            'svc.categories': 'Catégories',
            'svc.suppliers': 'Fournisseurs',
            'svc.movements': 'Entrées & sorties de stock',
            'svc.alerts': 'Alertes de stock',
            'svc.history': 'Historique des mouvements',
            'svc.dashboard': 'Tableau de bord',
            'svc.products.short': 'Produits',
            'svc.categories.short': 'Catégories',
            'svc.suppliers.short': 'Fournisseurs',
            'svc.movements.short': 'Entrées & sorties',
            'svc.alerts.short': 'Alertes',
            'svc.history.short': 'Historique',
            'svc.dashboard.short': 'Tableau de bord',
            'svc.products.desc': 'Ajoutez, modifiez et retrouvez chaque article avec son prix, sa catégorie et sa quantité.',
            'svc.categories.desc': 'Classez votre matériel : portables, écrans, claviers, imprimantes, accessoires…',
            'svc.suppliers.desc': 'Centralisez les coordonnées de vos fournisseurs et reliez-les à vos achats.',
            'svc.movements.desc': 'Chaque réception ou vente met à jour le stock automatiquement.',
            'svc.alerts.desc': 'Soyez prévenu dès qu’un produit atteint son seuil minimum.',
            'svc.history.desc': 'Consultez la trace datée de tous les mouvements de stock.',
            'svc.dashboard.desc': 'Visualisez en un coup d’œil vos indicateurs et produits critiques.',
            'hero.badge': 'Gestion de stock intelligente',
            'hero.title': 'Votre matériel informatique, <span>parfaitement maîtrisé</span>',
            'hero.subtitle': 'Produits, fournisseurs, entrées et sorties : TechnoPlus suit chaque article de votre stock en temps réel et vous prévient avant la rupture.',
            'hero.cta2': 'Découvrir nos services',
            'hero.ring': 'Carrousel 3D de notre matériel informatique',
            'hero.hint': 'Faites glisser pour faire tourner',
            'card.laptops': 'Ordinateurs portables',
            'card.notebooks': 'PC portables',
            'card.screens': 'Écrans',
            'card.kbmouse': 'Claviers & souris',
            'card.mice': 'Souris',
            'card.printers': 'Imprimantes',
            'card.towers': 'Unités centrales',
            'card.desks': 'Postes complets',
            'card.keyboards': 'Claviers',
            'card.headphones': 'Casques audio',
            'card.phones': 'Smartphones',
            'card.tablets': 'Tablettes',
            'card.ultrabooks': 'Ultrabooks',
            'card.watches': 'Montres connectées',
            'cataloguepage.title': 'Notre matériel <span>en 3D</span>',
            'cataloguepage.intro': "Faites tourner l'anneau pour découvrir tout le matériel électronique que nous vendons.",
            'services.title': 'Nos services',
            'services.subtitle': "Sept modules pensés pour suivre votre stock du fournisseur jusqu'au client.",
            'catalog.live': 'Données en direct',
            'catalog.title': 'Catalogue informatique',
            'catalog.subtitle': 'Parcourez les produits actuellement enregistrés chez TechnoPlus.',
            'catalog.products': 'Produits',
            'catalog.categories': 'Catégories',
            'catalog.available_count': 'Produits disponibles',
            'catalog.search_label': 'Rechercher un produit',
            'catalog.search': 'Rechercher un produit ou une catégorie…',
            'catalog.results': 'produits',
            'catalog.in_stock': 'En stock',
            'catalog.unavailable': 'Indisponible',
            'catalog.empty': 'Aucun produit n’est disponible pour le moment.',
            'catalog.no_results': 'Aucun produit ne correspond à cette recherche.',
            'community.title': 'Notre communauté',
            'community.subtitle': "L'équipe du Groupe 5 – EMSI",
            'community.role': 'Étudiante – Ingénierie Informatique & Réseaux',
            'footer.desc': 'Votre partenaire casablancais pour le matériel informatique : une gestion de stock claire, précise et toujours à jour.',
            'footer.links': 'Liens rapides',
            'footer.contact': 'Contact',
            'footer.rights': 'Groupe 5, EMSI. Tous droits réservés.',
            'footer.top': 'Retour en haut',
            'chat.bubble': 'Besoin d’aide ?',
            'chat.open': "Ouvrir l'assistant IA",
            'chat.title': 'Assistant TechnoPlus',
            'chat.status': 'En ligne',
            'chat.close': "Fermer l'assistant",
            'chat.welcome': "Bonjour ! Je suis l'assistant TechnoPlus. Comment puis-je vous aider ?",
            'chat.typing': "L'IA écrit…",
            'chat.s1': 'Comment ajouter un produit ?',
            'chat.s2': "Qu'est-ce qu'une alerte de stock ?",
            'chat.s3': 'Comment me connecter ?',
            'chat.label': 'Votre message',
            'chat.placeholder': 'Écrivez votre question…',
            'chat.send': 'Envoyer',
            'login.title': 'Connectez-vous',
            'login.eyebrow': 'ESPACE SÉCURISÉ',
            'login.subtitle': 'Accédez à votre espace de travail TechnoPlus.',
            'login.role': 'Je suis',
            'login.admin': 'Administrateur',
            'login.manager': 'Gestionnaire',
            'login.supplier': 'Fournisseur',
            'login.email': 'Adresse e-mail',
            'login.email_placeholder': 'nom@entreprise.ma',
            'login.password': 'Mot de passe',
            'login.password_placeholder': 'Votre mot de passe',
            'login.show_password': 'Afficher le mot de passe',
            'login.remember': 'Se souvenir de moi',
            'login.protected': 'Connexion protégée',
            'login.submit': 'Se connecter',
            'login.back': "Retour à l'accueil",
            'login.footer': 'Vos données sont protégées et votre rôle est vérifié à chaque connexion.',
            'password.eyebrow': 'SÉCURITÉ DU COMPTE',
            'password.title': 'Choisissez un nouveau mot de passe',
            'password.description': 'Pour protéger votre compte, remplacez votre mot de passe provisoire avant de continuer.',
            'password.new': 'Nouveau mot de passe',
            'password.confirm': 'Confirmer le mot de passe',
            'password.submit': 'Enregistrer le nouveau mot de passe'
        },
        en: {
            'a11y.skip': 'Skip to content',
            'nav.aria': 'Main navigation',
            'nav.toggle': 'Open menu',
            'nav.home': 'Home',
            'nav.about': 'About',
            'nav.services': 'Services',
            'nav.catalogue': 'Catalogue',
            'nav.community': 'Community',
            'nav.help': 'Help (AI)',
            'nav.lang': 'Choose language',
            'nav.login': 'Sign in',
            'about.title': 'Who are we?',
            'about.text': 'TechnoPlus is a Casablanca-based company specialised in selling computer hardware. Our application centralises products, categories, suppliers and stock movements, updates quantities automatically and alerts you as soon as a product reaches its minimum threshold.',
            'aboutpage.title': 'Who is <span>TechnoPlus</span>?',
            'aboutpage.intro': 'A Casablanca-based company specialised in selling computer hardware, backed by modern stock management to serve its customers without shortages.',
            'aboutpage.story.title': 'Our story',
            'aboutpage.story.p1': 'TechnoPlus was born in Casablanca with a simple idea: offer reliable computer hardware — laptops, monitors, desktop towers, keyboards, mice and printers — to individuals and businesses alike.',
            'aboutpage.story.p2': 'To keep track of a stock that moves every day, we built our own application: it centralises products, categories, suppliers and stock movements, updates quantities automatically and alerts us as soon as a product reaches its minimum threshold.',
            'aboutpage.fact.city': 'Based in Casablanca, Morocco',
            'aboutpage.fact.hardware': 'New, guaranteed computer hardware',
            'aboutpage.fact.stock': 'Stock tracked in real time',
            'aboutpage.fact.team': 'A project by Group 5 – EMSI',
            'aboutpage.pillars.title': 'What drives us',
            'aboutpage.mission.title': 'Our mission',
            'aboutpage.mission.text': 'Provide the right hardware at the right time, thanks to an always up-to-date stock.',
            'aboutpage.vision.title': 'Our vision',
            'aboutpage.vision.text': 'Become the Casablanca reference for computer hardware, combining human advice and digital tools.',
            'aboutpage.values.title': 'Our values',
            'aboutpage.values.text': 'Reliability, transparency and responsiveness towards our customers and suppliers.',
            'aboutpage.cta': 'Discover our services',
            'servicespage.title': 'What <span>TechnoPlus</span> does for you',
            'servicespage.intro': 'From selling hardware to tracking every item in stock, here is how we work every day.',
            'servicespage.cta': 'View the catalogue',
            'sp.sale.title': 'Computer hardware sales',
            'sp.sale.desc': 'Laptops, monitors, desktop towers, keyboards, mice and printers.',
            'sp.sale.p1': 'New, checked hardware',
            'sp.sale.p2': 'Wide choice of brands',
            'sp.sale.p3': 'Advice to pick the right equipment',
            'sp.suppliers.title': 'Supplier relations',
            'sp.suppliers.desc': 'We work with reliable suppliers to keep prices fair.',
            'sp.suppliers.p1': 'Centralised contact details',
            'sp.suppliers.p2': 'Purchases linked to each supplier',
            'sp.suppliers.p3': 'Fast restocking',
            'sp.products.title': 'Product management',
            'sp.products.desc': 'Every item is recorded with its price, category and quantity.',
            'sp.products.p1': 'Easy adding and editing',
            'sp.products.p2': 'Sorted by category',
            'sp.products.p3': 'Instant search',
            'sp.movements.title': 'Stock entries & exits',
            'sp.movements.desc': 'Every delivery or sale updates the stock automatically.',
            'sp.movements.p1': 'Always-accurate quantities',
            'sp.movements.p2': 'No double entry',
            'sp.movements.p3': 'Real-time tracking',
            'sp.alerts.title': 'Stock alerts',
            'sp.alerts.desc': 'We are warned before a shortage so you never have to wait.',
            'sp.alerts.p1': 'Minimum threshold per product',
            'sp.alerts.p2': 'Instant alert',
            'sp.alerts.p3': 'Early reordering',
            'sp.history.title': 'History & traceability',
            'sp.history.desc': 'Every movement is dated and kept.',
            'sp.history.p1': 'Who, what, when',
            'sp.history.p2': 'Easy discrepancy checks',
            'sp.history.p3': 'Full transparency',
            'sp.dashboard.title': 'Dashboard',
            'sp.dashboard.desc': 'Our key figures and critical products at a glance.',
            'sp.dashboard.p1': 'Live figures',
            'sp.dashboard.p2': 'Products to watch',
            'sp.dashboard.p3': 'Faster decisions',
            'sp.assistant.title': 'AI assistance',
            'sp.assistant.desc': 'A smart assistant answers your questions at any time.',
            'sp.assistant.p1': 'Available 24/7',
            'sp.assistant.p2': 'In French, English and Arabic',
            'sp.assistant.p3': 'Instant answers',
            'svc.products': 'Product management',
            'svc.categories': 'Categories',
            'svc.suppliers': 'Suppliers',
            'svc.movements': 'Stock entries & exits',
            'svc.alerts': 'Stock alerts',
            'svc.history': 'Movement history',
            'svc.dashboard': 'Dashboard',
            'svc.products.short': 'Products',
            'svc.categories.short': 'Categories',
            'svc.suppliers.short': 'Suppliers',
            'svc.movements.short': 'Entries & exits',
            'svc.alerts.short': 'Alerts',
            'svc.history.short': 'History',
            'svc.dashboard.short': 'Dashboard',
            'svc.products.desc': 'Add, edit and find every item with its price, category and quantity.',
            'svc.categories.desc': 'Organise your hardware: laptops, monitors, keyboards, printers, accessories…',
            'svc.suppliers.desc': 'Keep all your suppliers’ details in one place and link them to purchases.',
            'svc.movements.desc': 'Every delivery or sale updates the stock automatically.',
            'svc.alerts.desc': 'Get notified as soon as a product reaches its minimum threshold.',
            'svc.history.desc': 'Browse a dated log of every stock movement.',
            'svc.dashboard.desc': 'See your key figures and critical products at a glance.',
            'hero.badge': 'Smart stock management',
            'hero.title': 'Your computer hardware, <span>perfectly under control</span>',
            'hero.subtitle': 'Products, suppliers, entries and exits: TechnoPlus tracks every item in your stock in real time and warns you before you run out.',
            'hero.cta2': 'Discover our services',
            'hero.ring': '3D carousel of our computer hardware',
            'hero.hint': 'Drag to rotate',
            'card.laptops': 'Laptops',
            'card.notebooks': 'Notebooks',
            'card.screens': 'Monitors',
            'card.kbmouse': 'Keyboards & mice',
            'card.mice': 'Mice',
            'card.printers': 'Printers',
            'card.towers': 'Desktop towers',
            'card.desks': 'Complete workstations',
            'card.keyboards': 'Keyboards',
            'card.headphones': 'Headphones',
            'card.phones': 'Smartphones',
            'card.tablets': 'Tablets',
            'card.ultrabooks': 'Ultrabooks',
            'card.watches': 'Smartwatches',
            'cataloguepage.title': 'Our hardware <span>in 3D</span>',
            'cataloguepage.intro': 'Spin the ring to discover all the electronic hardware we sell.',
            'services.title': 'Our services',
            'services.subtitle': 'Seven modules designed to track your stock from supplier to customer.',
            'catalog.live': 'Live data',
            'catalog.title': 'Computer catalogue',
            'catalog.subtitle': 'Browse products currently listed by TechnoPlus.',
            'catalog.products': 'Products',
            'catalog.categories': 'Categories',
            'catalog.available_count': 'Products available',
            'catalog.search_label': 'Search products',
            'catalog.search': 'Search for a product or category…',
            'catalog.results': 'products',
            'catalog.in_stock': 'In stock',
            'catalog.unavailable': 'Unavailable',
            'catalog.empty': 'No products are available right now.',
            'catalog.no_results': 'No products match your search.',
            'community.title': 'Our community',
            'community.subtitle': 'Group 5 team – EMSI',
            'community.role': 'Student – Computer Science & Networks Engineering',
            'footer.desc': 'Your Casablanca partner for computer hardware: clear, accurate and always up-to-date stock management.',
            'footer.links': 'Quick links',
            'footer.contact': 'Contact',
            'footer.rights': 'Group 5, EMSI. All rights reserved.',
            'footer.top': 'Back to top',
            'chat.bubble': 'Need help?',
            'chat.open': 'Open the AI assistant',
            'chat.title': 'TechnoPlus Assistant',
            'chat.status': 'Online',
            'chat.close': 'Close the assistant',
            'chat.welcome': "Hello! I'm the TechnoPlus assistant. How can I help you?",
            'chat.typing': 'AI is typing…',
            'chat.s1': 'How do I add a product?',
            'chat.s2': 'What is a stock alert?',
            'chat.s3': 'How do I sign in?',
            'chat.label': 'Your message',
            'chat.placeholder': 'Type your question…',
            'chat.send': 'Send',
            'login.title': 'Sign in',
            'login.eyebrow': 'SECURE AREA',
            'login.subtitle': 'Access your TechnoPlus workspace.',
            'login.role': 'I am a',
            'login.admin': 'Administrator',
            'login.manager': 'Manager',
            'login.supplier': 'Supplier',
            'login.email': 'Email address',
            'login.email_placeholder': 'name@company.com',
            'login.password': 'Password',
            'login.password_placeholder': 'Your password',
            'login.show_password': 'Show password',
            'login.remember': 'Remember me',
            'login.protected': 'Protected sign-in',
            'login.submit': 'Sign in',
            'login.back': 'Back to home',
            'login.footer': 'Your data is protected and your role is checked at every sign-in.',
            'password.eyebrow': 'ACCOUNT SECURITY',
            'password.title': 'Choose a new password',
            'password.description': 'To protect your account, replace your temporary password before continuing.',
            'password.new': 'New password',
            'password.confirm': 'Confirm password',
            'password.submit': 'Save new password'
        },
        ar: {
            'a11y.skip': 'الانتقال إلى المحتوى',
            'nav.aria': 'التنقل الرئيسي',
            'nav.toggle': 'فتح القائمة',
            'nav.home': 'الرئيسية',
            'nav.about': 'من نحن',
            'nav.services': 'الخدمات',
            'nav.catalogue': 'المنتجات',
            'nav.community': 'المجتمع',
            'nav.help': 'المساعدة (ذكاء اصطناعي)',
            'nav.lang': 'اختيار اللغة',
            'nav.login': 'تسجيل الدخول',
            'about.title': 'من نحن؟',
            'about.text': 'تكنوبلس شركة من الدار البيضاء متخصصة في بيع المعدات المعلوماتية. يجمع تطبيقنا المنتجات والفئات والموردين وحركات المخزون في مكان واحد، ويحدّث الكميات تلقائيًا وينبّهك فور بلوغ أي منتج حدّه الأدنى.',
            'aboutpage.title': 'من هي <span>تكنوبلس</span>؟',
            'aboutpage.intro': 'شركة من الدار البيضاء متخصصة في بيع المعدات المعلوماتية، تعتمد على تدبير حديث للمخزون لخدمة زبنائها دون انقطاع.',
            'aboutpage.story.title': 'قصتنا',
            'aboutpage.story.p1': 'وُلدت تكنوبلس في الدار البيضاء بفكرة بسيطة: تقديم معدات معلوماتية موثوقة — حواسيب محمولة، شاشات، وحدات مركزية، لوحات مفاتيح، فأرات وطابعات — للأفراد والشركات على حد سواء.',
            'aboutpage.story.p2': 'لمتابعة مخزون يتحرك كل يوم، طوّرنا تطبيقنا الخاص: يجمع المنتجات والفئات والموردين وحركات المخزون، ويحدّث الكميات تلقائيًا وينبّهنا فور بلوغ أي منتج حدّه الأدنى.',
            'aboutpage.fact.city': 'مقرها الدار البيضاء، المغرب',
            'aboutpage.fact.hardware': 'معدات معلوماتية جديدة ومضمونة',
            'aboutpage.fact.stock': 'مخزون مُتابَع في الوقت الحقيقي',
            'aboutpage.fact.team': 'مشروع من إنجاز المجموعة 5 – EMSI',
            'aboutpage.pillars.title': 'ما يوجّهنا',
            'aboutpage.mission.title': 'مهمتنا',
            'aboutpage.mission.text': 'توفير المعدات المناسبة في الوقت المناسب بفضل مخزون محدَّث دائمًا.',
            'aboutpage.vision.title': 'رؤيتنا',
            'aboutpage.vision.text': 'أن نصبح المرجع في الدار البيضاء للمعدات المعلوماتية، بالجمع بين النصيحة البشرية والأدوات الرقمية.',
            'aboutpage.values.title': 'قيمنا',
            'aboutpage.values.text': 'الموثوقية والشفافية وسرعة الاستجابة تجاه زبنائنا ومورّدينا.',
            'aboutpage.cta': 'اكتشف خدماتنا',
            'servicespage.title': 'ما تقدّمه لك <span>تكنوبلس</span>',
            'servicespage.intro': 'من بيع المعدات إلى تتبّع كل منتج في المخزون، هكذا نعمل كل يوم.',
            'servicespage.cta': 'عرض المنتجات',
            'sp.sale.title': 'بيع المعدات المعلوماتية',
            'sp.sale.desc': 'حواسيب محمولة، شاشات، وحدات مركزية، لوحات مفاتيح، فأرات وطابعات.',
            'sp.sale.p1': 'معدات جديدة ومفحوصة',
            'sp.sale.p2': 'تشكيلة واسعة من العلامات',
            'sp.sale.p3': 'نصائح لاختيار المعدات المناسبة',
            'sp.suppliers.title': 'العلاقة مع الموردين',
            'sp.suppliers.desc': 'نتعامل مع موردين موثوقين للحفاظ على أسعار عادلة.',
            'sp.suppliers.p1': 'بيانات مجمّعة في مكان واحد',
            'sp.suppliers.p2': 'مشتريات مرتبطة بكل مورد',
            'sp.suppliers.p3': 'إعادة تموين سريعة',
            'sp.products.title': 'إدارة المنتجات',
            'sp.products.desc': 'كل منتج مسجّل بسعره وفئته وكميته.',
            'sp.products.p1': 'إضافة وتعديل بسهولة',
            'sp.products.p2': 'تصنيف حسب الفئات',
            'sp.products.p3': 'بحث فوري',
            'sp.movements.title': 'إدخالات وإخراجات المخزون',
            'sp.movements.desc': 'كل استلام أو بيع يحدّث المخزون تلقائيًا.',
            'sp.movements.p1': 'كميات دقيقة دائمًا',
            'sp.movements.p2': 'لا إدخال مكرر',
            'sp.movements.p3': 'متابعة في الوقت الحقيقي',
            'sp.alerts.title': 'تنبيهات المخزون',
            'sp.alerts.desc': 'نُنبَّه قبل نفاد المخزون حتى لا تنتظر أبدًا.',
            'sp.alerts.p1': 'حد أدنى لكل منتج',
            'sp.alerts.p2': 'تنبيه فوري',
            'sp.alerts.p3': 'طلب مسبق',
            'sp.history.title': 'السجل والتتبّع',
            'sp.history.desc': 'كل الحركات مؤرخة ومحفوظة.',
            'sp.history.p1': 'من، ماذا، متى',
            'sp.history.p2': 'مراقبة سهلة للفوارق',
            'sp.history.p3': 'شفافية كاملة',
            'sp.dashboard.title': 'لوحة القيادة',
            'sp.dashboard.desc': 'مؤشراتنا الأساسية والمنتجات الحرجة بنظرة واحدة.',
            'sp.dashboard.p1': 'أرقام مباشرة',
            'sp.dashboard.p2': 'منتجات للمراقبة',
            'sp.dashboard.p3': 'قرارات أسرع',
            'sp.assistant.title': 'مساعدة بالذكاء الاصطناعي',
            'sp.assistant.desc': 'مساعد ذكي يجيب عن أسئلتك في أي وقت.',
            'sp.assistant.p1': 'متاح 24/24',
            'sp.assistant.p2': 'بالفرنسية والإنجليزية والعربية',
            'sp.assistant.p3': 'إجابات فورية',
            'svc.products': 'إدارة المنتجات',
            'svc.categories': 'الفئات',
            'svc.suppliers': 'الموردون',
            'svc.movements': 'إدخالات وإخراجات المخزون',
            'svc.alerts': 'تنبيهات المخزون',
            'svc.history': 'سجل الحركات',
            'svc.dashboard': 'لوحة القيادة',
            'svc.products.short': 'المنتجات',
            'svc.categories.short': 'الفئات',
            'svc.suppliers.short': 'الموردون',
            'svc.movements.short': 'الإدخالات والإخراجات',
            'svc.alerts.short': 'التنبيهات',
            'svc.history.short': 'السجل',
            'svc.dashboard.short': 'لوحة القيادة',
            'svc.products.desc': 'أضف وعدّل وابحث عن كل منتج مع سعره وفئته وكميته.',
            'svc.categories.desc': 'صنّف معداتك: حواسيب محمولة، شاشات، لوحات مفاتيح، طابعات، إكسسوارات…',
            'svc.suppliers.desc': 'اجمع بيانات مورديك في مكان واحد واربطها بمشترياتك.',
            'svc.movements.desc': 'كل استلام أو بيع يحدّث المخزون تلقائيًا.',
            'svc.alerts.desc': 'احصل على تنبيه فور بلوغ أي منتج حدّه الأدنى.',
            'svc.history.desc': 'اطّلع على سجل مؤرخ لجميع حركات المخزون.',
            'svc.dashboard.desc': 'شاهد مؤشراتك والمنتجات الحرجة بنظرة واحدة.',
            'hero.badge': 'إدارة ذكية للمخزون',
            'hero.title': 'معداتك المعلوماتية، <span>تحت السيطرة التامة</span>',
            'hero.subtitle': 'المنتجات والموردون والإدخالات والإخراجات: تتابع تكنوبلس كل قطعة في مخزونك لحظة بلحظة وتنبّهك قبل نفادها.',
            'hero.cta2': 'اكتشف خدماتنا',
            'hero.ring': 'عرض دوّار ثلاثي الأبعاد لمعداتنا المعلوماتية',
            'hero.hint': 'اسحب لتدوير العرض',
            'card.laptops': 'حواسيب محمولة',
            'card.notebooks': 'أجهزة محمولة',
            'card.screens': 'شاشات',
            'card.kbmouse': 'لوحات مفاتيح وفئران',
            'card.mice': 'فئران',
            'card.printers': 'طابعات',
            'card.towers': 'وحدات مركزية',
            'card.desks': 'محطات عمل كاملة',
            'card.keyboards': 'لوحات المفاتيح',
            'card.headphones': 'سماعات الرأس',
            'card.phones': 'هواتف ذكية',
            'card.tablets': 'أجهزة لوحية',
            'card.ultrabooks': 'حواسيب خفيفة',
            'card.watches': 'ساعات ذكية',
            'cataloguepage.title': 'معداتنا <span>بتقنية ثلاثية الأبعاد</span>',
            'cataloguepage.intro': 'أدِر الحلقة لاكتشاف جميع المعدات الإلكترونية التي نبيعها.',
            'services.title': 'خدماتنا',
            'services.subtitle': 'سبع وحدات صُمّمت لمتابعة مخزونك من المورد إلى الزبون.',
            'catalog.live': 'بيانات مباشرة',
            'catalog.title': 'كتالوج المعدات المعلوماتية',
            'catalog.subtitle': 'تصفّح المنتجات المسجلة حاليًا لدى تكنوبلس.',
            'catalog.products': 'المنتجات',
            'catalog.categories': 'الفئات',
            'catalog.available_count': 'منتجات متوفرة',
            'catalog.search_label': 'ابحث عن منتج',
            'catalog.search': 'ابحث عن منتج أو فئة…',
            'catalog.results': 'منتج',
            'catalog.in_stock': 'متوفر',
            'catalog.unavailable': 'غير متوفر',
            'catalog.empty': 'لا توجد منتجات متاحة حاليًا.',
            'catalog.no_results': 'لا توجد منتجات تطابق بحثك.',
            'community.title': 'مجتمعنا',
            'community.subtitle': 'فريق المجموعة 5 – EMSI',
            'community.role': 'طالبة – هندسة المعلوميات والشبكات',
            'footer.desc': 'شريكك في الدار البيضاء للمعدات المعلوماتية: إدارة مخزون واضحة ودقيقة ومحدّثة دائمًا.',
            'footer.links': 'روابط سريعة',
            'footer.contact': 'اتصل بنا',
            'footer.rights': 'المجموعة 5، EMSI. جميع الحقوق محفوظة.',
            'footer.top': 'العودة إلى الأعلى',
            'chat.bubble': 'تحتاج مساعدة؟',
            'chat.open': 'فتح المساعد الذكي',
            'chat.title': 'مساعد تكنوبلس',
            'chat.status': 'متصل',
            'chat.close': 'إغلاق المساعد',
            'chat.welcome': 'مرحبًا! أنا مساعد تكنوبلس. كيف يمكنني مساعدتك؟',
            'chat.typing': 'الذكاء الاصطناعي يكتب…',
            'chat.s1': 'كيف أضيف منتجًا؟',
            'chat.s2': 'ما هو تنبيه المخزون؟',
            'chat.s3': 'كيف أسجّل الدخول؟',
            'chat.label': 'رسالتك',
            'chat.placeholder': 'اكتب سؤالك…',
            'chat.send': 'إرسال',
            'login.title': 'تسجيل الدخول',
            'login.eyebrow': 'مساحة آمنة',
            'login.subtitle': 'ادخل إلى مساحة عمل تكنوبلس.',
            'login.role': 'أنا',
            'login.admin': 'مدير النظام',
            'login.manager': 'مسؤول',
            'login.supplier': 'مورد',
            'login.email': 'البريد الإلكتروني',
            'login.email_placeholder': 'name@company.com',
            'login.password': 'كلمة المرور',
            'login.password_placeholder': 'كلمة المرور',
            'login.show_password': 'إظهار كلمة المرور',
            'login.remember': 'تذكرني',
            'login.protected': 'تسجيل دخول محمي',
            'login.submit': 'تسجيل الدخول',
            'login.back': 'العودة إلى الرئيسية',
            'login.footer': 'بياناتك محمية ويتم التحقق من دورك عند كل تسجيل دخول.',
            'password.eyebrow': 'أمان الحساب',
            'password.title': 'اختر كلمة مرور جديدة',
            'password.description': 'لحماية حسابك، استبدل كلمة المرور المؤقتة قبل المتابعة.',
            'password.new': 'كلمة المرور الجديدة',
            'password.confirm': 'تأكيد كلمة المرور',
            'password.submit': 'حفظ كلمة المرور الجديدة'
        }
    };

    var currentLang = 'fr';
    var t = function (key) {
        return (I18N[currentLang] && I18N[currentLang][key]) || I18N.fr[key] || key;
    };

    function applyLang(lang) {
        if (!I18N[lang]) { lang = 'fr'; }
        currentLang = lang;
        var html = document.documentElement;
        html.lang = lang;
        html.dir = lang === 'ar' ? 'rtl' : 'ltr';

        // Bascule Bootstrap LTR / RTL
        var link = document.getElementById('bootstrapCss');
        var wanted = lang === 'ar' ? link.dataset.rtl : link.dataset.ltr;
        if (link.getAttribute('href') !== wanted) { link.setAttribute('href', wanted); }

        $$('[data-i18n]').forEach(function (el) { el.textContent = t(el.dataset.i18n); });
        $$('[data-i18n-html]').forEach(function (el) { el.innerHTML = t(el.dataset.i18nHtml); });
        $$('[data-i18n-placeholder]').forEach(function (el) { el.placeholder = t(el.dataset.i18nPlaceholder); });
        $$('[data-i18n-aria]').forEach(function (el) { el.setAttribute('aria-label', t(el.dataset.i18nAria)); });
        $$('[data-i18n-alt]').forEach(function (el) { el.alt = t(el.dataset.i18nAlt); });

        var label = $('#currentLang');
        if (label) { label.textContent = lang === 'ar' ? 'ع' : lang.toUpperCase(); }
        $$('[data-lang]').forEach(function (btn) {
            var active = btn.dataset.lang === lang;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-current', active ? 'true' : 'false');
        });

        try { localStorage.setItem('tp-lang', lang); } catch (e) { /* stockage indisponible */ }
    }

    var savedLang = 'fr';
    try { savedLang = localStorage.getItem('tp-lang') || 'fr'; } catch (e) { /* ignore */ }
    applyLang(savedLang);

    $$('[data-lang]').forEach(function (btn) {
        btn.addEventListener('click', function () { applyLang(btn.dataset.lang); });
    });

    /* =========================== 3. LOTTIE & MOUVEMENT RÉDUIT =========================== */
    // Ce script s'exécute avant le chargement de dotlottie-wc : on retire l'autoplay et la boucle
    if (reducedMotion) {
        $$('dotlottie-wc').forEach(function (el) {
            el.removeAttribute('autoplay');
            el.removeAttribute('loop');
        });
    }

    /* =========================== 4. PRÉLOADER =========================== */
    var preloader = $('#preloader');
    if (preloader) {
        var hidePreloader = function () { preloader.classList.add('is-hidden'); };
        window.addEventListener('load', hidePreloader);
        setTimeout(hidePreloader, 1500); // 1,5 s maximum
    }

    /* =========================== 5. NAVBAR =========================== */
    var nav = $('#mainNav');
    var navMenu = $('#navMenu');

    function onScrollNav() {
        if (nav) { nav.classList.toggle('is-scrolled', window.scrollY > 50); }
    }
    window.addEventListener('scroll', onScrollNav, { passive: true });
    onScrollNav();

    if (navMenu && nav) {
        navMenu.addEventListener('show.bs.collapse', function () { nav.classList.add('is-open'); });
        navMenu.addEventListener('hidden.bs.collapse', function () { nav.classList.remove('is-open'); });
    }

    function closeMobileMenu() {
        if (navMenu && navMenu.classList.contains('show') && window.bootstrap) {
            window.bootstrap.Collapse.getOrCreateInstance(navMenu).hide();
        }
    }

    // Défilement doux vers les ancres de la page courante
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href*="#"]');
        if (!a || a.getAttribute('data-bs-toggle')) { return; }
        var url = new URL(a.href, location.href);
        if (url.pathname !== location.pathname || !url.hash || url.hash === '#') { return; }
        var target = document.getElementById(url.hash.slice(1));
        if (!target) { return; }
        e.preventDefault();
        target.scrollIntoView({ behavior: reducedMotion ? 'auto' : 'smooth', block: 'start' });
        history.replaceState(null, '', url.hash);
        closeMobileMenu();
    });

    /* 6. (« À propos » est désormais une page dédiée : /a-propos) */

    /* =========================== 7. SCROLLSPY =========================== */
    var spyLinks = $$('[data-spy]');
    var spySections = spyLinks
        .map(function (l) { return document.getElementById(l.dataset.spy); })
        .filter(function (s, i, arr) { return s && arr.indexOf(s) === i; });

    if (spySections.length && 'IntersectionObserver' in window) {
        var spyObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                spyLinks.forEach(function (l) {
                    var active = l.dataset.spy === entry.target.id;
                    l.classList.toggle('active', active);
                    if (active) { l.setAttribute('aria-current', 'location'); } else { l.removeAttribute('aria-current'); }
                });
            });
        }, { rootMargin: '-45% 0px -50% 0px' });
        spySections.forEach(function (s) { spyObserver.observe(s); });
    }

    /* =========================== 8. APPARITIONS AU SCROLL =========================== */
    var reveals = $$('.reveal');
    if (reducedMotion || !('IntersectionObserver' in window)) {
        reveals.forEach(function (el) { el.classList.add('is-visible'); });
    } else {
        var revealObserver = new IntersectionObserver(function (entries, obs) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
        reveals.forEach(function (el) { revealObserver.observe(el); });
    }

    /* =========================== 9. PARTICULES DU HERO =========================== */
    var canvas = $('#stars');
    if (canvas && !reducedMotion) {
        var ctx = canvas.getContext('2d');
        var stars = [];
        var dpr = Math.min(window.devicePixelRatio || 1, 2);

        var resizeStars = function () {
            var w = canvas.offsetWidth;
            var h = canvas.offsetHeight;
            canvas.width = w * dpr;
            canvas.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            var count = Math.round(Math.min(110, (w * h) / 12000));
            stars = [];
            for (var i = 0; i < count; i++) {
                stars.push({
                    x: Math.random() * w,
                    y: Math.random() * h,
                    r: Math.random() * 1.4 + 0.3,
                    vy: Math.random() * 0.15 + 0.03,
                    phase: Math.random() * Math.PI * 2
                });
            }
        };

        var heroVisible = true;
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (e) { heroVisible = e[0].isIntersecting; }).observe(canvas);
        }

        var drawStars = function (time) {
            if (heroVisible && !document.hidden) {
                var w = canvas.offsetWidth;
                var h = canvas.offsetHeight;
                ctx.clearRect(0, 0, w, h);
                for (var i = 0; i < stars.length; i++) {
                    var s = stars[i];
                    s.y -= s.vy;
                    if (s.y < -2) { s.y = h + 2; s.x = Math.random() * w; }
                    var alpha = 0.35 + 0.45 * Math.sin(time / 900 + s.phase);
                    ctx.beginPath();
                    ctx.arc(s.x, s.y, s.r, 0, Math.PI * 2);
                    ctx.fillStyle = 'rgba(252, 241, 208, ' + Math.max(0.1, alpha).toFixed(2) + ')';
                    ctx.fill();
                }
            }
            requestAnimationFrame(drawStars);
        };

        resizeStars();
        window.addEventListener('resize', resizeStars);
        requestAnimationFrame(drawStars);
    }

    /* =========================== 10. CARROUSEL 3D =========================== */
    var scene = $('#ringScene');
    var ring = $('#ring');
    if (scene && ring) {
        var CARDS = Math.max(3, ring.children.length);   // nombre de cartes réel (8 à l'accueil, plus au catalogue)
        var STEP = 360 / CARDS;                           // angle entre deux cartes
        var SPEED = 360 / (CARDS > 8 ? 40 : 25);          // degrés par seconde : un tour en 25 s (40 s si beaucoup de cartes)
        scene.style.setProperty('--step', STEP + 'deg');
        var angle = 0;
        var velocity = 0;          // inertie après un drag
        var hovering = false;
        var dragging = false;
        var lastX = 0;
        var lastMoveTime = 0;
        var resumeAt = 0;          // moment où la rotation auto reprend
        var lastFrame = performance.now();

        // Taille des cartes et rayon selon la largeur disponible
        var sizeRing = function () {
            var width = scene.clientWidth || window.innerWidth;
            // Largeur max pour que l'anneau (diamètre ≈ 2 × rayon) tienne dans la scène
            var fit = 2 * Math.tan(Math.PI / CARDS) * width * 0.42 / 1.12;
            var cw = Math.max(80, Math.min(190, width * 0.27, fit));
            var ch = cw * 1.33;
            var radius = (cw / 2) / Math.tan(Math.PI / CARDS) * 1.12;
            scene.style.setProperty('--cw', cw.toFixed(1) + 'px');
            scene.style.setProperty('--ch', ch.toFixed(1) + 'px');
            scene.style.setProperty('--r', radius.toFixed(1) + 'px');
        };

        var render = function () {
            ring.style.transform = 'rotateX(-6deg) rotateY(' + angle.toFixed(2) + 'deg)';
        };

        var tick = function (now) {
            var dt = Math.min((now - lastFrame) / 1000, 0.05);
            lastFrame = now;
            if (!dragging) {
                if (Math.abs(velocity) > 0.01) {
                    angle += velocity;
                    velocity *= 0.94;          // décélération progressive
                } else if (!hovering && !reducedMotion && now > resumeAt) {
                    angle += SPEED * dt;       // rotation continue
                }
            }
            render();
            requestAnimationFrame(tick);
        };

        scene.addEventListener('mouseenter', function () { hovering = true; });
        scene.addEventListener('mouseleave', function () { hovering = false; });

        // Drag souris / doigt (Pointer Events)
        scene.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'mouse' && e.button !== 0) { return; }
            dragging = true;
            velocity = 0;
            lastX = e.clientX;
            lastMoveTime = performance.now();
            scene.classList.add('is-dragging');
            scene.setPointerCapture(e.pointerId);
        });
        scene.addEventListener('pointermove', function (e) {
            if (!dragging) { return; }
            var dx = e.clientX - lastX;
            var dir = document.documentElement.dir === 'rtl' ? -1 : 1;
            var delta = dx * 0.35 * dir;
            angle += delta;
            velocity = delta;
            lastX = e.clientX;
            lastMoveTime = performance.now();
        });
        var endDrag = function () {
            if (!dragging) { return; }
            dragging = false;
            scene.classList.remove('is-dragging');
            if (performance.now() - lastMoveTime > 80) { velocity = 0; } // relâché sans élan
            resumeAt = performance.now() + 1200;                          // reprise auto après 1,2 s
        };
        scene.addEventListener('pointerup', endDrag);
        scene.addEventListener('pointercancel', endDrag);

        // Clavier : flèches gauche / droite pour tourner
        scene.tabIndex = 0;
        scene.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                e.preventDefault();
                angle += (e.key === 'ArrowLeft' ? STEP : -STEP);
                resumeAt = performance.now() + 2500;
            }
        });

        sizeRing();
        window.addEventListener('resize', sizeRing);
        requestAnimationFrame(tick);
    }

    /* =========================== 11. EFFET TILT =========================== */
    if (canHover && !reducedMotion) {
        $$('.tp-tilt').forEach(function (card) {
            card.addEventListener('mousemove', function (e) {
                var rect = card.getBoundingClientRect();
                var px = (e.clientX - rect.left) / rect.width - 0.5;   // -0.5 → 0.5
                var py = (e.clientY - rect.top) / rect.height - 0.5;
                card.style.transition = 'transform .1s linear, box-shadow .45s, border-color .45s';
                card.style.transform = 'perspective(900px) translateY(-10px) rotateX(' + (-py * 14).toFixed(2) + 'deg) rotateY(' + (px * 14).toFixed(2) + 'deg)';
            });
            card.addEventListener('mouseleave', function () {
                card.style.transition = '';
                card.style.transform = '';
            });
        });
    }

    /* =========================== 12. ASSISTANT IA =========================== */
    var chat = $('#tpChat');
    if (chat) {
        var fab = $('#chatFab');
        var bubble = $('#chatBubble');
        var panel = $('#chatPanel');
        var closeBtn = $('#chatClose');
        var form = $('#chatForm');
        var input = $('#chatInput');
        var messages = $('#chatMessages');
        var typing = $('#chatTyping');
        var endpoint = chat.dataset.endpoint || '/api/chat';
        var busy = false;

        // FAQ locale utilisée si l'API ne répond pas
        var FAQ = {
            fr: {
                produit: "Pour ajouter un produit : connectez-vous, ouvrez « Produits », cliquez sur « Ajouter », puis renseignez le nom, la catégorie, le prix, la quantité et le seuil minimum.",
                categorie: 'Les catégories regroupent les produits (ordinateurs portables, claviers, souris, écrans, imprimantes…). Elles facilitent la recherche et les statistiques.',
                fournisseur: 'Le module Fournisseurs enregistre les coordonnées de vos partenaires et les relie aux entrées de stock.',
                mouvement: 'Une entrée augmente la quantité (réception fournisseur), une sortie la diminue (vente, transfert). Les quantités sont mises à jour automatiquement et chaque mouvement est historisé.',
                alerte: "Une alerte de stock se déclenche dès qu'un produit atteint ou passe sous son seuil minimum, pour vous rappeler de réapprovisionner.",
                connexion: "Cliquez sur « Se connecter » en haut à droite, puis saisissez l'adresse e-mail et le mot de passe fournis par l'administrateur.",
                defaut: 'Je peux vous aider sur les produits, les catégories, les fournisseurs, les entrées/sorties, les alertes de stock et la connexion. Posez-moi votre question !'
            },
            en: {
                produit: 'To add a product: sign in, open "Products", click "Add", then fill in the name, category, price, quantity and minimum threshold.',
                categorie: 'Categories group products (laptops, keyboards, mice, monitors, printers…). They make searching and statistics easier.',
                fournisseur: "The Suppliers module stores your partners' contact details and links them to stock entries.",
                mouvement: 'An entry increases the quantity (supplier delivery), an exit decreases it (sale, transfer). Quantities update automatically and every movement is logged.',
                alerte: 'A stock alert is raised as soon as a product reaches or falls below its minimum threshold, reminding you to restock.',
                connexion: 'Click "Sign in" at the top right, then enter the email address and password given by the administrator.',
                defaut: 'I can help with products, categories, suppliers, stock entries/exits, stock alerts and signing in. Ask me anything!'
            },
            ar: {
                produit: 'لإضافة منتج: سجّل الدخول، افتح «المنتجات»، اضغط «إضافة»، ثم أدخل الاسم والفئة والسعر والكمية والحد الأدنى.',
                categorie: 'تجمع الفئات المنتجات (حواسيب محمولة، لوحات مفاتيح، فئران، شاشات، طابعات…) وتسهّل البحث والإحصائيات.',
                fournisseur: 'تحفظ وحدة الموردين بيانات شركائكم وتربطها بعمليات إدخال المخزون.',
                mouvement: 'الإدخال يزيد الكمية (استلام من المورد) والإخراج ينقصها (بيع، تحويل). تُحدَّث الكميات تلقائيًا ويُسجَّل كل تحرك.',
                alerte: 'يُطلق تنبيه المخزون عندما يبلغ المنتج حدّه الأدنى أو ينزل تحته، لتذكيرك بإعادة التموين.',
                connexion: 'اضغط «تسجيل الدخول» أعلى الصفحة، ثم أدخل البريد الإلكتروني وكلمة المرور اللذين قدّمهما المسؤول.',
                defaut: 'يمكنني مساعدتك في المنتجات والفئات والموردين وحركات المخزون والتنبيهات وتسجيل الدخول. اطرح سؤالك!'
            }
        };
        var KEYWORDS = {
            alerte: ['alerte', 'seuil', 'alert', 'threshold', 'تنبيه', 'الحد'],
            connexion: ['connect', 'login', 'mot de passe', 'password', 'sign in', 'تسجيل', 'الدخول'],
            mouvement: ['entrée', 'entree', 'sortie', 'mouvement', 'entry', 'exit', 'movement', 'إدخال', 'إخراج', 'حركة'],
            fournisseur: ['fournisseur', 'supplier', 'مورد', 'الموردين'],
            categorie: ['catégorie', 'categorie', 'category', 'categories', 'فئة', 'الفئات'],
            produit: ['produit', 'product', 'article', 'منتج']
        };

        var localAnswer = function (text) {
            var lower = text.toLowerCase();
            var topic = 'defaut';
            Object.keys(KEYWORDS).some(function (key) {
                if (KEYWORDS[key].some(function (w) { return lower.indexOf(w) !== -1; })) { topic = key; return true; }
                return false;
            });
            return FAQ[currentLang][topic] || FAQ.fr[topic];
        };

        var addMessage = function (text, who) {
            var div = document.createElement('div');
            div.className = 'tp-msg ' + (who === 'user' ? 'tp-msg-user' : 'tp-msg-ai');
            div.textContent = text; // textContent : aucune injection HTML possible
            messages.appendChild(div);
            messages.scrollTop = messages.scrollHeight;
        };

        var openChat = function () {
            chat.classList.add('is-open');
            fab.setAttribute('aria-expanded', 'true');
            bubble.classList.remove('is-visible');
            setTimeout(function () { input.focus(); }, 350);
        };
        var closeChat = function () {
            chat.classList.remove('is-open');
            fab.setAttribute('aria-expanded', 'false');
            fab.focus();
        };

        fab.addEventListener('click', function () {
            if (chat.classList.contains('is-open')) { closeChat(); } else { openChat(); }
        });
        closeBtn.addEventListener('click', closeChat);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && chat.classList.contains('is-open')) { closeChat(); }
        });
        $$('[data-chat-open]').forEach(function (btn) {
            btn.addEventListener('click', function () { closeMobileMenu(); openChat(); });
        });

        // Bulle « Besoin d'aide ? » après 3 s
        setTimeout(function () {
            if (!chat.classList.contains('is-open')) {
                bubble.classList.add('is-visible');
                setTimeout(function () { bubble.classList.remove('is-visible'); }, 7000);
            }
        }, 3000);

        var send = function (text) {
            text = (text || '').trim();
            if (!text || busy) { return; }
            busy = true;
            addMessage(text, 'user');
            input.value = '';
            typing.hidden = false;
            messages.scrollTop = messages.scrollHeight;

            var started = Date.now();
            var controller = 'AbortController' in window ? new AbortController() : null;
            var timer = setTimeout(function () { if (controller) { controller.abort(); } }, 8000);

            fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ message: text, lang: currentLang }),
                signal: controller ? controller.signal : undefined
            })
                .then(function (res) {
                    if (!res.ok) { throw new Error('HTTP ' + res.status); }
                    return res.json();
                })
                .then(function (data) { return data && data.reply ? data.reply : localAnswer(text); })
                .catch(function () { return localAnswer(text); }) // API indisponible → FAQ locale
                .then(function (reply) {
                    clearTimeout(timer);
                    // Petit délai minimum pour laisser voir l'indicateur « L'IA écrit… »
                    var wait = Math.max(0, 700 - (Date.now() - started));
                    setTimeout(function () {
                        typing.hidden = true;
                        addMessage(reply, 'ai');
                        busy = false;
                    }, wait);
                });
        };

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            send(input.value);
        });
        $$('.tp-chip', chat).forEach(function (chip) {
            chip.addEventListener('click', function () { send(chip.textContent); });
        });
    }

    /* =========================== 13. FOOTER =========================== */
    var year = $('#year');
    if (year) { year.textContent = new Date().getFullYear(); }

    var topBtn = $('#backToTop');
    if (topBtn) {
        topBtn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
        });
    }

    var catalogSearch = $('#catalogSearch');
    var catalogItems = $$('.tp-catalog-item');
    var catalogCount = $('#catalogVisibleCount');
    var catalogEmpty = $('#catalogEmpty');
    if (catalogSearch && catalogCount && catalogEmpty) {
        catalogSearch.addEventListener('input', function () {
            var query = catalogSearch.value.trim().toLocaleLowerCase();
            var visible = 0;
            catalogItems.forEach(function (item) {
                var matches = item.dataset.search.indexOf(query) !== -1;
                item.hidden = !matches;
                if (matches) { visible++; }
            });
            catalogCount.textContent = String(visible);
            catalogEmpty.hidden = visible > 0 || query === '';
        });
    }
})();
