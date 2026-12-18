<?php

namespace App\Controller;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Assistant IA de la page d'accueil (version « stub »).
 *
 * Pour l'instant, la réponse est choisie par mots-clés.
 * Plus tard, c'est ICI que l'on appellera le modèle d'IA :
 * la clé d'API restera côté serveur (fichier .env.local), jamais dans le front.
 */
final class ChatController extends AbstractController
{
    /** Réponses prédéfinies par sujet et par langue. */
    private const ANSWERS = [
        'produit' => [
            'fr' => "Pour ajouter un produit : connectez-vous, ouvrez « Produits », cliquez sur « Ajouter », puis renseignez le nom, la catégorie, le prix, la quantité et le seuil minimum.",
            'en' => 'To add a product: sign in, open "Products", click "Add", then fill in the name, category, price, quantity and minimum threshold.',
            'ar' => 'لإضافة منتج: سجّل الدخول، افتح «المنتجات»، اضغط «إضافة»، ثم أدخل الاسم والفئة والسعر والكمية والحد الأدنى.',
        ],
        'categorie' => [
            'fr' => 'Les catégories regroupent les produits (ordinateurs portables, claviers, souris, écrans, imprimantes…). Elles facilitent la recherche et les statistiques.',
            'en' => 'Categories group products (laptops, keyboards, mice, monitors, printers…). They make searching and statistics easier.',
            'ar' => 'تجمع الفئات المنتجات (حواسيب محمولة، لوحات مفاتيح، فئران، شاشات، طابعات…) وتسهّل البحث والإحصائيات.',
        ],
        'fournisseur' => [
            'fr' => 'Le module Fournisseurs enregistre les coordonnées de vos partenaires et les relie aux entrées de stock.',
            'en' => 'The Suppliers module stores your partners\' contact details and links them to stock entries.',
            'ar' => 'تحفظ وحدة الموردين بيانات شركائكم وتربطها بعمليات إدخال المخزون.',
        ],
        'mouvement' => [
            'fr' => "Une entrée augmente la quantité (réception fournisseur), une sortie la diminue (vente, transfert). Les quantités sont mises à jour automatiquement et chaque mouvement est historisé.",
            'en' => 'An entry increases the quantity (supplier delivery), an exit decreases it (sale, transfer). Quantities update automatically and every movement is logged.',
            'ar' => 'الإدخال يزيد الكمية (استلام من المورد) والإخراج ينقصها (بيع، تحويل). تُحدَّث الكميات تلقائيًا ويُسجَّل كل تحرك.',
        ],
        'alerte' => [
            'fr' => "Une alerte de stock se déclenche dès qu'un produit atteint ou passe sous son seuil minimum, pour vous rappeler de réapprovisionner.",
            'en' => 'A stock alert is raised as soon as a product reaches or falls below its minimum threshold, reminding you to restock.',
            'ar' => 'يُطلق تنبيه المخزون عندما يبلغ المنتج حدّه الأدنى أو ينزل تحته، لتذكيرك بإعادة التموين.',
        ],
        'connexion' => [
            'fr' => 'Cliquez sur « Se connecter » en haut à droite, puis saisissez l\'adresse e-mail et le mot de passe fournis par l\'administrateur.',
            'en' => 'Click "Sign in" at the top right, then enter the email address and password given by the administrator.',
            'ar' => 'اضغط «تسجيل الدخول» أعلى الصفحة، ثم أدخل البريد الإلكتروني وكلمة المرور اللذين قدّمهما المسؤول.',
        ],
        'defaut' => [
            'fr' => "Je peux vous aider sur les produits, les catégories, les fournisseurs, les entrées/sorties, les alertes de stock et la connexion. Posez-moi votre question !",
            'en' => 'I can help with products, categories, suppliers, stock entries/exits, stock alerts and signing in. Ask me anything!',
            'ar' => 'يمكنني مساعدتك في المنتجات والفئات والموردين وحركات المخزون والتنبيهات وتسجيل الدخول. اطرح سؤالك!',
        ],
    ];

    /** Mots-clés (FR / EN / AR) associés à chaque sujet. */
    private const KEYWORDS = [
        'alerte' => ['alerte', 'seuil', 'alert', 'threshold', 'تنبيه', 'الحد'],
        'connexion' => ['connect', 'login', 'mot de passe', 'password', 'sign in', 'تسجيل', 'الدخول'],
        'mouvement' => ['entrée', 'entree', 'sortie', 'mouvement', 'entry', 'exit', 'movement', 'إدخال', 'إخراج', 'حركة'],
        'fournisseur' => ['fournisseur', 'supplier', 'مورد', 'الموردين'],
        'categorie' => ['catégorie', 'categorie', 'category', 'categories', 'فئة', 'الفئات'],
        'produit' => ['produit', 'product', 'article', 'منتج'],
    ];

    public function __construct(private readonly Connection $connection)
    {
    }

    #[Route('/api/chat', name: 'api_chat', methods: ['POST'])]
    public function chat(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $message = is_array($data) ? trim((string) ($data['message'] ?? '')) : '';
        $lang = is_array($data) && in_array($data['lang'] ?? 'fr', ['fr', 'en', 'ar'], true) ? $data['lang'] : 'fr';

        if ($message === '' || mb_strlen($message) > 500) {
            return $this->json(['error' => 'Message vide ou trop long (500 caractères maximum).'], 400);
        }

        // Recherche du sujet par mots-clés
        $topic = 'defaut';
        $lower = mb_strtolower($message);
        foreach (self::KEYWORDS as $key => $words) {
            foreach ($words as $word) {
                if (str_contains($lower, $word)) {
                    $topic = $key;
                    break 2;
                }
            }
        }

        $reply = self::ANSWERS[$topic][$lang];

        // Petit lien avec la base « technoplus » : nombre de produits en alerte
        if ($topic === 'alerte') {
            try {
                $count = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM produit WHERE stock_actuel <= stock_min');
                $reply .= match ($lang) {
                    'en' => " Currently, {$count} product(s) are on alert.",
                    'ar' => " حاليًا، عدد المنتجات في حالة تنبيه: {$count}.",
                    default => " Actuellement, {$count} produit(s) sont en alerte.",
                };
            } catch (\Throwable) {
                // Base indisponible : on garde la réponse générique
            }
        }

        return $this->json(['reply' => $reply, 'topic' => $topic]);
    }
}
