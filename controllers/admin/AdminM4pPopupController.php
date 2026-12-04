<?php

declare(strict_types=1);

/**
 * m4p_advancedpopup
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminM4pPopupController extends ModuleAdminController
{

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'm4p_popup';
        $this->className = 'M4pPopup';
        $this->identifier = 'id_m4p_popup';
        $this->lang = true;
        $this->allow_export = false;
        $this->context = Context::getContext();

        parent::__construct();

        $this->fields_list = [
            'id_m4p_popup' => [
                'title' => $this->trans('ID', [], 'Modules.M4padvancedpopup.Admin'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'name' => [
                'title' => $this->trans('Campaign name', [], 'Modules.M4padvancedpopup.Admin'),
            ],
            'kind' => [
                'title' => $this->trans('Type', [], 'Modules.M4padvancedpopup.Admin'),
                'type' => 'select',
                'list' => $this->getKindOptions(),
                'filter_key' => 'a!kind',
                'callback' => 'displayKind',
            ],
            'pages' => [
                'title' => $this->trans('Where', [], 'Modules.M4padvancedpopup.Admin'),
                'search' => false,
                'orderby' => false,
                'callback' => 'displayPages',
            ],
            'position' => [
                'title' => $this->trans('Position', [], 'Modules.M4padvancedpopup.Admin'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'date_start' => [
                'title' => $this->trans('From', [], 'Modules.M4padvancedpopup.Admin'),
                'type' => 'datetime',
                'align' => 'center',
            ],
            'date_end' => [
                'title' => $this->trans('To', [], 'Modules.M4padvancedpopup.Admin'),
                'type' => 'datetime',
                'align' => 'center',
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Modules.M4padvancedpopup.Admin'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-sm',
            ],
        ];

        $this->fields_options = [
            'general' => [
                'title' => $this->trans('Settings', [], 'Modules.M4padvancedpopup.Admin'),
                'fields' => [
                    M4p_AdvancedPopup::CFG_MODULE_CSS => [
                        'title' => $this->trans('Load the module stylesheet', [], 'Modules.M4padvancedpopup.Admin'),
                        'desc' => $this->trans('Turn it off when the theme styles the popup itself.', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'bool',
                        'validation' => 'isBool',
                        'cast' => 'intval',
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4padvancedpopup.Admin')],
            ],
            'form_texts' => [
                'title' => $this->trans('E-mail form', [], 'Modules.M4padvancedpopup.Admin'),
                'description' => $this->trans('Texts of the form in "File for an e-mail address" campaigns. {email} is replaced with the visitor\'s address.', [], 'Modules.M4padvancedpopup.Admin'),
                'fields' => [
                    M4p_AdvancedPopup::CFG_EMAIL_LABEL => [
                        'title' => $this->trans('E-mail field label', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'textLang',
                        'validation' => 'isCleanHtml',
                    ],
                    M4p_AdvancedPopup::CFG_EMAIL_PLACEHOLDER => [
                        'title' => $this->trans('Example in the e-mail field', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'textLang',
                        'validation' => 'isCleanHtml',
                    ],
                    M4p_AdvancedPopup::CFG_ACCOUNT_NOTE => [
                        'title' => $this->trans('Note for a logged-in customer', [], 'Modules.M4padvancedpopup.Admin'),
                        'desc' => $this->trans('Shown instead of the e-mail field, e.g. "We will send it to {email}."', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'textLang',
                        'validation' => 'isCleanHtml',
                    ],
                    M4p_AdvancedPopup::CFG_SUCCESS => [
                        'title' => $this->trans('Message after sending', [], 'Modules.M4padvancedpopup.Admin'),
                        'desc' => $this->trans('E.g. "Sent. Check your inbox at {email}."', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'textLang',
                        'validation' => 'isCleanHtml',
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4padvancedpopup.Admin')],
            ],
            'limits' => [
                'title' => $this->trans('Request limits', [], 'Modules.M4padvancedpopup.Admin'),
                'description' => $this->trans('Protects the shop\'s mailbox from mass sending. Over a limit the visitor is asked to try again later.', [], 'Modules.M4padvancedpopup.Admin'),
                'fields' => [
                    M4p_AdvancedPopup::CFG_LIMIT_MINUTES => [
                        'title' => $this->trans('Time window', [], 'Modules.M4padvancedpopup.Admin'),
                        'suffix' => $this->trans('minutes', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'text',
                        'class' => 'fixed-width-sm',
                        'validation' => 'isUnsignedId',
                        'cast' => 'intval',
                    ],
                    M4p_AdvancedPopup::CFG_LIMIT_PER_IP => [
                        'title' => $this->trans('Requests from one IP address', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'text',
                        'class' => 'fixed-width-sm',
                        'validation' => 'isUnsignedId',
                        'cast' => 'intval',
                    ],
                    M4p_AdvancedPopup::CFG_LIMIT_PER_EMAIL => [
                        'title' => $this->trans('Requests for one e-mail address', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'text',
                        'class' => 'fixed-width-sm',
                        'validation' => 'isUnsignedId',
                        'cast' => 'intval',
                    ],
                    M4p_AdvancedPopup::CFG_LIMIT_PER_SHOP => [
                        'title' => $this->trans('Requests in the whole shop', [], 'Modules.M4padvancedpopup.Admin'),
                        'type' => 'text',
                        'class' => 'fixed-width-sm',
                        'validation' => 'isUnsignedId',
                        'cast' => 'intval',
                    ],
                ],
                'submit' => ['title' => $this->trans('Save', [], 'Modules.M4padvancedpopup.Admin')],
            ],
        ];

        $this->bulk_actions = [
            'delete' => [
                'text' => $this->trans('Delete selected', [], 'Modules.M4padvancedpopup.Admin'),
                'confirm' => $this->trans('Delete the selected campaigns?', [], 'Modules.M4padvancedpopup.Admin'),
                'icon' => 'icon-trash',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function getPageOptions(): array
    {
        return [
            'index' => $this->trans('Home page', [], 'Modules.M4padvancedpopup.Admin'),
            'category' => $this->trans('Category', [], 'Modules.M4padvancedpopup.Admin'),
            'product' => $this->trans('Product page', [], 'Modules.M4padvancedpopup.Admin'),
            'cms' => $this->trans('CMS pages', [], 'Modules.M4padvancedpopup.Admin'),
            'manufacturer' => $this->trans('Brands', [], 'Modules.M4padvancedpopup.Admin'),
            'supplier' => $this->trans('Suppliers', [], 'Modules.M4padvancedpopup.Admin'),
            'search' => $this->trans('Search results', [], 'Modules.M4padvancedpopup.Admin'),
            'best-sales' => $this->trans('Best sellers', [], 'Modules.M4padvancedpopup.Admin'),
            'new-products' => $this->trans('New products', [], 'Modules.M4padvancedpopup.Admin'),
            'prices-drop' => $this->trans('Price drops', [], 'Modules.M4padvancedpopup.Admin'),
            'contact' => $this->trans('Contact', [], 'Modules.M4padvancedpopup.Admin'),
            'stores' => $this->trans('Stores', [], 'Modules.M4padvancedpopup.Admin'),
            'sitemap' => $this->trans('Sitemap', [], 'Modules.M4padvancedpopup.Admin'),
            'cart' => $this->trans('Cart', [], 'Modules.M4padvancedpopup.Admin'),
            'pagenotfound' => $this->trans('Page not found (404)', [], 'Modules.M4padvancedpopup.Admin'),
        ];
    }

    public function displayPages(string $value): string
    {
        $labels = array_intersect_key($this->getPageOptions(), array_flip(explode(',', $value)));

        return htmlspecialchars(implode(', ', $labels), ENT_QUOTES);
    }

    /**
     * @return string[] page types ticked in the submitted form
     */
    private function submittedPages(): array
    {
        return array_values(array_filter(M4pPopup::PAGE_TYPES, static function (string $page): bool {
            return (bool) Tools::getValue('pages_' . $page);
        }));
    }

    /**
     * Turns the page tick boxes into the stored list before the object is saved.
     */
    private function preparePages(): bool
    {
        $pages = $this->submittedPages();
        if (!$pages) {
            $this->errors[] = $this->trans('Tick at least one page where the campaign is shown.', [], 'Modules.M4padvancedpopup.Admin');

            return false;
        }
        $_POST['pages'] = implode(',', $pages);

        return true;
    }

    /**
     * @return array<string, string>
     */
    private function getKindOptions(): array
    {
        return [
            M4pPopup::KIND_CONTENT => $this->trans('Message with a button', [], 'Modules.M4padvancedpopup.Admin'),
            M4pPopup::KIND_FILE => $this->trans('File for an e-mail address', [], 'Modules.M4padvancedpopup.Admin'),
        ];
    }

    public function displayKind(string $value): string
    {
        return htmlspecialchars($this->getKindOptions()[$value] ?? $value, ENT_QUOTES);
    }

    /**
     * @param array<string, string> $options
     *
     * @return array<string, mixed>
     */
    private function select(string $name, string $label, array $options, string $desc = ''): array
    {
        return [
            'type' => 'select',
            'label' => $label,
            'name' => $name,
            'options' => [
                'query' => array_map(
                    static function (string $id, string $title): array {
                        return ['id' => $id, 'name' => $title];
                    },
                    array_keys($options),
                    $options
                ),
                'id' => 'id',
                'name' => 'name',
            ],
            'desc' => $desc,
        ];
    }

    public function renderList()
    {
        $this->addRowAction('edit');
        $this->addRowAction('delete');

        return parent::renderList();
    }

    public function renderForm()
    {
        $this->fields_value['image_remove'] = 0;
        $this->fields_form = [
            'legend' => [
                'title' => $this->trans('Popup campaign', [], 'Modules.M4padvancedpopup.Admin'),
                'icon' => 'icon-comment',
            ],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->trans('Campaign name', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'name',
                    'required' => true,
                    'desc' => $this->trans('A label for the back office only; the customer never sees it.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'switch',
                    'label' => $this->trans('Enabled', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'active',
                    'is_bool' => true,
                    'values' => [
                        ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Modules.M4padvancedpopup.Admin')],
                        ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.M4padvancedpopup.Admin')],
                    ],
                ],
                $this->select('kind', $this->trans('Type', [], 'Modules.M4padvancedpopup.Admin'), $this->getKindOptions(), $this->trans('A file for an e-mail address shows a form instead of the button: the visitor gives an address and gets the file as an attachment.', [], 'Modules.M4padvancedpopup.Admin')),
                [
                    'type' => 'text',
                    'label' => $this->trans('Facts above the heading', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'tags',
                    'lang' => true,
                    'desc' => $this->trans('Short labels separated with |, e.g. "PDF, 24 pages | deliveries until 23.12". Empty: none.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Heading', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'title',
                    'lang' => true,
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('Content (HTML)', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'content',
                    'lang' => true,
                    'autoload_rte' => true,
                    'cols' => 60,
                    'rows' => 10,
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Button label', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'cta_label',
                    'lang' => true,
                    'desc' => $this->trans('Leave empty to show no button.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Button link', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'cta_url',
                    'lang' => true,
                    'desc' => $this->trans('For example https://your-shop.com/offers', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'file',
                    'label' => $this->trans('Image', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'image_upload',
                    'image' => $this->imagePreview(),
                    'desc' => $this->trans('JPG, PNG or WEBP up to 8 MB, landscape (16:9). Shown above the heading. Empty: no image.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'switch',
                    'label' => $this->trans('Remove the image', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'image_remove',
                    'is_bool' => true,
                    'values' => [
                        ['id' => 'image_remove_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Modules.M4padvancedpopup.Admin')],
                        ['id' => 'image_remove_off', 'value' => 0, 'label' => $this->trans('No', [], 'Modules.M4padvancedpopup.Admin')],
                    ],
                ],
                [
                    'type' => 'file',
                    'label' => $this->trans('File to send', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'file_upload',
                    'desc' => $this->fileDescription(),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('File name for the customer', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'file_title',
                    'lang' => true,
                    'desc' => $this->trans('Heading of the e-mail and the name of the attachment, e.g. "Spring catalogue". Empty: the popup heading.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('E-mail subject', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'mail_subject',
                    'lang' => true,
                    'desc' => $this->trans('{file_title} – the file name above, {shop_name} – the shop name. Empty: the file name.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('E-mail content', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'mail_body',
                    'lang' => true,
                    'autoload_rte' => true,
                    'rows' => 6,
                    'desc' => $this->trans('Shown under the logo and the file name; the file is attached. {file_title} – the file name, {shop_name} – the shop name, {shop_url} – the shop address. Empty: the default text.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('Consent to receive the file', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'consent_label',
                    'lang' => true,
                    'rows' => 2,
                    'desc' => $this->trans('Required tick box. The wording is saved with every request.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('Newsletter consent', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'newsletter_label',
                    'lang' => true,
                    'rows' => 2,
                    'desc' => $this->trans('Optional tick box; ticked, the address is added to the newsletter list of ps_emailsubscription. Empty: the box is not shown.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Send button', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'submit_label',
                    'lang' => true,
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('Small print under the form', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'note',
                    'lang' => true,
                    'rows' => 2,
                    'desc' => $this->trans('E.g. who processes the address and a link to the privacy policy.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Delay before it appears', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'delay',
                    'class' => 'fixed-width-sm',
                    'suffix' => $this->trans('seconds', [], 'Modules.M4padvancedpopup.Admin'),
                    'desc' => $this->trans('Counted from the visitor\'s first scroll, tap or mouse move. When the campaign opens on leaving the page: the time the visitor has to spend on the page first.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                $this->select('opens_on', $this->trans('Opens', [], 'Modules.M4padvancedpopup.Admin'), [
                    M4pPopup::OPENS_DELAY => $this->trans('After the delay', [], 'Modules.M4padvancedpopup.Admin'),
                    M4pPopup::OPENS_EXIT => $this->trans('When the visitor is leaving', [], 'Modules.M4padvancedpopup.Admin'),
                ], $this->trans('Leaving: on a computer the pointer moves out through the top of the window; on a phone the visitor scrolls back up after reading half the page.', [], 'Modules.M4padvancedpopup.Admin')),
                $this->select('layout', $this->trans('Layout', [], 'Modules.M4padvancedpopup.Admin'), [
                    M4pPopup::LAYOUT_DIALOG => $this->trans('Window in the middle', [], 'Modules.M4padvancedpopup.Admin'),
                    M4pPopup::LAYOUT_PANEL => $this->trans('Side panel (a sheet from the bottom on phones)', [], 'Modules.M4padvancedpopup.Admin'),
                ]),
                $this->select('audience', $this->trans('Who sees it', [], 'Modules.M4padvancedpopup.Admin'), [
                    M4pPopup::AUDIENCE_ALL => $this->trans('Everyone', [], 'Modules.M4padvancedpopup.Admin'),
                    M4pPopup::AUDIENCE_GUESTS => $this->trans('Visitors who are not logged in', [], 'Modules.M4padvancedpopup.Admin'),
                    M4pPopup::AUDIENCE_CUSTOMERS => $this->trans('Logged-in customers', [], 'Modules.M4padvancedpopup.Admin'),
                ], $this->trans('A logged-in customer gets the file at the account\'s address, without the e-mail field.', [], 'Modules.M4padvancedpopup.Admin')),
                [
                    'type' => 'checkbox',
                    'label' => $this->trans('Where', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'pages',
                    'values' => [
                        'query' => array_map(
                            static function (string $id, string $name): array {
                                return ['id' => $id, 'name' => $name];
                            },
                            array_keys($this->getPageOptions()),
                            $this->getPageOptions()
                        ),
                        'id' => 'id',
                        'name' => 'name',
                    ],
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Show again after', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'repeat_days',
                    'class' => 'fixed-width-sm',
                    'suffix' => $this->trans('days', [], 'Modules.M4padvancedpopup.Admin'),
                    'desc' => $this->trans('0 shows it once per browser session. Remembered in the visitor\'s browser.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'datetime',
                    'label' => $this->trans('Runs from', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'date_start',
                    'desc' => $this->trans('Leave empty for no limit.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'datetime',
                    'label' => $this->trans('Runs until', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'date_end',
                    'desc' => $this->trans('Leave empty for no limit.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Position', [], 'Modules.M4padvancedpopup.Admin'),
                    'name' => 'position',
                    'class' => 'fixed-width-sm',
                    'desc' => $this->trans('Order of campaigns; a lower number wins.', [], 'Modules.M4padvancedpopup.Admin'),
                ],
            ],
            'submit' => [
                'title' => $this->trans('Save', [], 'Modules.M4padvancedpopup.Admin'),
            ],
        ];

        $obj = $this->loadObject(true);
        $pages = explode(',', Validate::isLoadedObject($obj) ? (string) $obj->pages : M4pPopup::DEFAULT_PAGES);
        foreach (M4pPopup::PAGE_TYPES as $page) {
            $this->fields_value['pages_' . $page] = Tools::isSubmit('submitAdd' . $this->table)
                ? (bool) Tools::getValue('pages_' . $page)
                : in_array($page, $pages, true);
        }
        if (!Validate::isLoadedObject($obj)) {
            foreach (Language::getLanguages(false) as $lang) {
                $this->fields_value['mail_subject'][(int) $lang['id_lang']] = '{file_title}';
                $this->fields_value['mail_body'][(int) $lang['id_lang']] = $this->module->getDefaultMailBody((string) $lang['locale']);
            }
        }

        // Inject date values (managed outside ObjectModel).
        if ($obj && Validate::isLoadedObject($obj)) {
            $row = Db::getInstance()->getRow(
                'SELECT `date_start`, `date_end` FROM `' . _DB_PREFIX_ . 'm4p_popup` WHERE `id_m4p_popup` = ' . (int) $obj->id
            );
            $this->fields_value['date_start'] = $row['date_start'] ?? '';
            $this->fields_value['date_end'] = $row['date_end'] ?? '';
        }

        return parent::renderForm();
    }

    public function processAdd()
    {
        if (!$this->preparePages()) {
            return false;
        }
        $object = parent::processAdd();
        if (Validate::isLoadedObject($object)) {
            $this->saveDates((int) $object->id);
            $this->saveUploads($object);
        }

        return $object;
    }

    public function processUpdate()
    {
        if (!$this->preparePages()) {
            return false;
        }
        $object = parent::processUpdate();
        if (Validate::isLoadedObject($object)) {
            $this->saveDates((int) $object->id);
            $this->saveUploads($object);
        }

        return $object;
    }

    private function imagePreview(): string
    {
        $object = $this->loadObject(true);
        $picture = Validate::isLoadedObject($object) ? M4pPopupMedia::imageSources((string) $object->image) : [];

        return $picture ? '<img src="' . htmlspecialchars($picture['src'], ENT_QUOTES) . '" alt="" style="max-width:320px;height:auto">' : '';
    }

    private function fileDescription(): string
    {
        $desc = $this->trans('PDF up to 20 MB, for the "File for an e-mail address" type. It is never linked from the shop; the customer gets it only by e-mail.', [], 'Modules.M4padvancedpopup.Admin');
        $object = $this->loadObject(true);
        if (Validate::isLoadedObject($object) && M4pPopupMedia::hasFile((string) $object->file)) {
            $desc .= ' ' . $this->trans('A file is attached (%size% kB). Choose another one to replace it.', ['%size%' => (int) round(filesize(M4pPopupMedia::filePath((string) $object->file)) / 1024)], 'Modules.M4padvancedpopup.Admin');
        }

        return $desc;
    }

    /**
     * Image and file uploads, checked by content; a rejected file leaves the stored one in place.
     */
    private function saveUploads(M4pPopup $popup): void
    {
        $changes = [];
        if (Tools::getValue('image_remove')) {
            M4pPopupMedia::deleteImage((string) $popup->image);
            $changes['image'] = '';
        }
        $image = $this->uploaded('image_upload');
        if (null !== $image) {
            $name = M4pPopupMedia::storeImage($image);
            if ('' === $name) {
                $this->errors[] = $this->trans('The image was not saved. Choose a JPG, PNG or WEBP file up to 8 MB.', [], 'Modules.M4padvancedpopup.Admin');
            } else {
                M4pPopupMedia::deleteImage((string) $popup->image);
                $changes['image'] = $name;
            }
        }
        $file = $this->uploaded('file_upload');
        if (null !== $file) {
            $name = M4pPopupMedia::storeFile($file);
            if ('' === $name) {
                $this->errors[] = $this->trans('The file was not saved. Choose a PDF up to 20 MB.', [], 'Modules.M4padvancedpopup.Admin');
            } else {
                M4pPopupMedia::deleteFile((string) $popup->file);
                $changes['file'] = $name;
            }
        }
        if (M4pPopup::KIND_FILE === $popup->kind && !M4pPopupMedia::hasFile((string) ($changes['file'] ?? $popup->file))) {
            $this->warnings[] = $this->trans('The campaign is not shown until it has a file to send.', [], 'Modules.M4padvancedpopup.Admin');
        }
        if ($changes) {
            Db::getInstance()->update('m4p_popup', array_map('pSQL', $changes), '`id_m4p_popup` = ' . (int) $popup->id);
            Tools::clearSmartyCache();
        }
    }

    private function uploaded(string $field): ?string
    {
        $upload = $_FILES[$field] ?? null;
        if (!$upload || UPLOAD_ERR_OK !== (int) $upload['error'] || !is_uploaded_file((string) $upload['tmp_name'])) {
            return null;
        }

        return (string) $upload['tmp_name'];
    }

    /**
     * Daty od/do trzymamy poza ObjectModel, aby czysto obslugiwac NULL (bez ograniczenia).
     */
    private function saveDates(int $id): void
    {
        if (!$id) {
            return;
        }

        $start = trim((string) Tools::getValue('date_start'));
        $end = trim((string) Tools::getValue('date_end'));

        $startSql = Validate::isDate($start) ? "'" . pSQL($start) . "'" : 'NULL';
        $endSql = Validate::isDate($end) ? "'" . pSQL($end) . "'" : 'NULL';

        Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'm4p_popup` SET `date_start` = ' . $startSql . ', `date_end` = ' . $endSql
            . ' WHERE `id_m4p_popup` = ' . $id
        );
    }
}
