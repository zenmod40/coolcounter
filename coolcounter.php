<?php
/**
 * CoolCounter - Produits vendus uniquement en boutique pour PrestaShop
 *
 * Repère : la case native « Disponible à la vente » décochée sur une fiche active.
 * Le module en tire le reste : rupture « commandes autorisées » (ni « Prévenez-moi »,
 * ni vignette barrée), message à la place du bouton d'achat, balisage InStoreOnly.
 *
 * @author    ZM40 — Nicolas Michaud (Magic Garden)
 * @copyright 2026 Nicolas Michaud — ZM40 / Magic Garden
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/OSL-3.0
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/lib/zm40/Zm40Common.php';

class CoolCounter extends Module
{
    const MESSAGE = 'COOLCOUNTER_MESSAGE';

    // valeurs de stock_available.out_of_stock (OutOfStockType du cœur)
    const OOS_ALLOW = 1;
    const OOS_DEFAULT = 2;

    const HOOKS = [
        'displayProductActions',
        'actionPresentProduct',
        'actionBeforeUpdateProductFormHandler',
        'actionAfterUpdateProductFormHandler',
        'actionObjectProductAddAfter',
        'actionObjectProductUpdateAfter',
    ];

    /** Message posé à l'installation, par langue (anglais pour les autres). */
    const DEFAULT_MESSAGES = [
        'fr' => 'Ce produit est disponible uniquement dans notre boutique.',
        'en' => 'This product is only available in our shop.',
        'de' => 'Dieses Produkt ist nur in unserem Geschäft erhältlich.',
        'es' => 'Este producto solo está disponible en nuestra tienda.',
        'it' => 'Questo prodotto è disponibile solo nel nostro negozio.',
        'nl' => 'Dit product is alleen verkrijgbaar in onze winkel.',
        'pt' => 'Este produto está disponível apenas na nossa loja.',
    ];

    /** @var array<int, bool> id produit => « Disponible à la vente » avant l'enregistrement de la fiche */
    private static $before = [];

    public function __construct()
    {
        $this->name = 'coolcounter';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'ZM40';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = 'CoolCounter';
        $this->description = 'Produits vendus uniquement en boutique : décochez « Disponible à la vente », le bouton d\'achat laisse place à un message.';
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook(self::HOOKS)) {
            return false;
        }
        $msg = [];
        foreach (Language::getLanguages(false) as $l) {
            $iso = isset(self::DEFAULT_MESSAGES[$l['iso_code']]) ? $l['iso_code'] : 'en';
            $msg[(int) $l['id_lang']] = self::DEFAULT_MESSAGES[$iso];
        }
        Configuration::updateValue(self::MESSAGE, $msg);
        $this->syncAll();

        return true;
    }

    public function uninstall()
    {
        // les fiches gardent « commandes autorisées » : rien ne redevient commandable
        Configuration::deleteByName(self::MESSAGE);

        return parent::uninstall();
    }

    /** Fiche active, non disponible à la vente, hors mode catalogue = vendue en boutique seulement. */
    private static function storeOnly($p)
    {
        return !empty($p['active']) && empty($p['available_for_order']) && !Configuration::get('PS_CATALOG_MODE');
    }

    /* ---------- Boutique ---------- */

    /** Message à la place de la quantité et du bouton (masqués par :has, le hook est rendu dans leur bloc). */
    public function hookDisplayProductActions($params)
    {
        if (empty($params['product']) || !self::storeOnly($params['product'])) {
            return '';
        }
        $msg = (string) Configuration::get(self::MESSAGE, (int) $this->context->language->id);
        if ($msg === '') {
            return '';
        }

        // Thèmes Classic, Hummingbird et dérivés : quantité et bouton sont des enfants de .product-quantity
        return '<style>'
            . '.product-quantity:has(.ccn-counter)>:has([data-button-action="add-to-cart"],#quantity_wanted){display:none!important}'
            . '.ccn-counter{display:flex;align-items:center;gap:.5rem;width:100%;margin:0;padding:.75rem 1rem;border:1px solid currentColor;border-radius:.375rem;font-weight:600;line-height:1.3}'
            . '.ccn-counter svg{flex:none;width:1.5rem;height:1.5rem;fill:currentColor}'
            . '</style>'
            . '<p class="ccn-counter">'
            . '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z"/></svg>'
            . '<span>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</span>'
            . '</p>';
    }

    /** Balisage schema.org : InStoreOnly au lieu de BackOrder (fiche et listes). */
    public function hookActionPresentProduct($params)
    {
        $p = isset($params['presentedProduct']) ? $params['presentedProduct'] : null;
        if ($p instanceof ArrayAccess && self::storeOnly($p)) {
            $p->offsetSet('seo_availability', 'https://schema.org/InStoreOnly', true);
        }
    }

    /* ---------- Back-office : rupture tenue en phase avec « Disponible à la vente » ---------- */

    public function hookActionBeforeUpdateProductFormHandler($params)
    {
        $id = (int) $params['id'];
        self::$before[$id] = (bool) Db::getInstance()->getValue(
            'SELECT `available_for_order` FROM `' . _DB_PREFIX_ . 'product_shop`
             WHERE `id_product` = ' . $id . ' AND `id_shop` = ' . (int) $this->context->shop->id
        );
    }

    /** Après toutes les commandes du formulaire : la commande de stock aurait écrasé un réglage posé plus tôt. */
    public function hookActionAfterUpdateProductFormHandler($params)
    {
        $id = (int) $params['id'];
        $now = $this->availableForOrder($id);
        if (!$now) {
            StockAvailable::setProductOutOfStock($id, self::OOS_ALLOW);
        } elseif (isset(self::$before[$id]) && !self::$before[$id]
            && (int) StockAvailable::outOfStock($id) === self::OOS_ALLOW) {
            // recochée : retour au réglage général de la boutique
            StockAvailable::setProductOutOfStock($id, self::OOS_DEFAULT);
        }
        unset(self::$before[$id]);
    }

    /** Import CSV, API, duplication, anciens écrans. */
    public function hookActionObjectProductAddAfter($params)
    {
        $this->hookActionObjectProductUpdateAfter($params);
    }

    public function hookActionObjectProductUpdateAfter($params)
    {
        $product = isset($params['object']) ? $params['object'] : null;
        if ($product instanceof Product && $product->id && !$product->available_for_order) {
            StockAvailable::setProductOutOfStock((int) $product->id, self::OOS_ALLOW);
        }
    }

    private function availableForOrder($id)
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT `available_for_order` FROM `' . _DB_PREFIX_ . 'product_shop`
             WHERE `id_product` = ' . (int) $id . ' AND `id_shop` = ' . (int) $this->context->shop->id
        );
    }

    /** Fiches déjà décochées avant l'installation (ou modifiées en SQL) : rupture en « commandes autorisées ». */
    private function syncAll()
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_product`, `id_shop` FROM `' . _DB_PREFIX_ . 'product_shop` WHERE `available_for_order` = 0'
        ) ?: [];
        foreach ($rows as $r) {
            StockAvailable::setProductOutOfStock((int) $r['id_product'], self::OOS_ALLOW, (int) $r['id_shop']);
        }

        return count($rows);
    }

    /* ---------- Configuration ---------- */

    public function getContent()
    {
        $notice = '';
        $languages = Language::getLanguages(false);
        if (Tools::isSubmit('submitCoolCounter')) {
            $msg = [];
            foreach ($languages as $l) {
                $msg[(int) $l['id_lang']] = trim(strip_tags((string) Tools::getValue('message_' . (int) $l['id_lang'])));
            }
            Configuration::updateValue(self::MESSAGE, $msg);
            if ((int) (bool) Tools::getValue('zm40_net') !== (Zm40CommonCcn::isNetEnabled() ? 1 : 0)) {
                Configuration::updateValue('ZM40_NET_ENABLED', (int) (bool) Tools::getValue('zm40_net'));
                Zm40CommonCcn::clearFeedCache();
            }
            $notice = 'Réglages enregistrés.';
        } elseif (Tools::isSubmit('syncCoolCounter')) {
            $n = $this->syncAll();
            $notice = $n > 1 ? $n . ' fiches vérifiées.' : $n . ' fiche vérifiée.';
        }

        $messages = [];
        foreach ($languages as $l) {
            $messages[] = [
                'id' => (int) $l['id_lang'],
                'name' => $l['name'],
                'value' => (string) Configuration::get(self::MESSAGE, (int) $l['id_lang']),
            ];
        }
        $count = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'product_shop`
             WHERE `available_for_order` = 0 AND `active` = 1 AND `id_shop` = ' . (int) $this->context->shop->id
        );

        $this->context->controller->addCSS($this->_path . 'views/css/zm40-common.css');
        $this->context->controller->addCSS($this->_path . 'views/css/coolcounter-admin.css');
        $this->context->smarty->assign([
            'ccn' => [
                'version' => $this->version,
                'action' => $this->context->link->getAdminLink('AdminModules') . '&configure=' . $this->name,
                'notice' => $notice,
                'messages' => $messages,
                'count' => $count,
                'catalog' => (bool) Configuration::get('PS_CATALOG_MODE'),
                'partials' => _PS_MODULE_DIR_ . $this->name . '/views/templates/admin/_partials/',
            ],
            'zm40_net_enabled' => Zm40CommonCcn::isNetEnabled() ? 1 : 0,
            'zm40_footer_html' => Zm40CommonCcn::footer('CoolCounter', $this->version, 'coolcounter'),
            'zm40_update' => Zm40CommonCcn::checkUpdate('coolcounter', $this->version),
            'zm40_modules' => Zm40CommonCcn::modulesFeed('coolcounter'),
            'zm40_about_name' => 'CoolCounter',
            'zm40_about_license' => 'OSL 3.0',
            'zm40_about_github' => Zm40CommonCcn::githubUrl('coolcounter'),
            'zm40_about_site' => Zm40CommonCcn::siteUrl('coolcounter', 'panel', '/contact'),
            'zm40_about_modules' => Zm40CommonCcn::siteUrl('coolcounter', 'panel', '/'),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }
}
