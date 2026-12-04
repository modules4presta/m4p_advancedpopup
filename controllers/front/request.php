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

/**
 * Sends the file of a campaign to the e-mail address the visitor gave (or the account's address),
 * records the consents and, when ticked, subscribes the address to the newsletter. Answers JSON.
 */
class M4p_AdvancedPopupRequestModuleFrontController extends ModuleFrontController
{
    /** @var M4p_AdvancedPopup */
    public $module;

    public $ajax = true;

    public function postProcess(): void
    {
        header('Cache-Control: no-store');
        header('X-LiteSpeed-Cache-Control: no-cache');

        if ('POST' !== ($_SERVER['REQUEST_METHOD'] ?? '') || Tools::getValue('token') !== Tools::getToken(false)) {
            $this->respond(400, false, $this->trans('The form has expired. Reload the page and try again.', [], 'Modules.M4padvancedpopup.Shop'));
        }

        if ('' !== (string) Tools::getValue('website')) {
            $this->respond(200, true, $this->successMessage((string) Tools::getValue('email')));
        }

        $popup = new M4pPopup((int) Tools::getValue('id_popup'), (int) $this->context->language->id);
        if (!$this->isRunning($popup)) {
            $this->respond(404, false, $this->trans('This offer has ended.', [], 'Modules.M4padvancedpopup.Shop'));
        }

        $customer = $this->context->customer;
        $email = $customer->isLogged() ? (string) $customer->email : trim((string) Tools::getValue('email'));
        if (!Validate::isEmail($email)) {
            $this->respond(422, false, $this->trans('Enter a valid e-mail address, e.g. orders@yourcompany.com.', [], 'Modules.M4padvancedpopup.Shop'), 'email');
        }
        if (!Tools::getValue('consent_file')) {
            $this->respond(422, false, $this->trans('Tick the consent to receive the file.', [], 'Modules.M4padvancedpopup.Shop'), 'consent_file');
        }

        $idShop = (int) $this->context->shop->id;
        $ip = (string) Tools::getRemoteAddr();
        $minutes = $this->module->getLimit(M4p_AdvancedPopup::CFG_LIMIT_MINUTES);
        if (M4pPopupLead::isLimited(
            $idShop,
            $ip,
            $email,
            $minutes,
            $this->module->getLimit(M4p_AdvancedPopup::CFG_LIMIT_PER_IP),
            $this->module->getLimit(M4p_AdvancedPopup::CFG_LIMIT_PER_EMAIL),
            $this->module->getLimit(M4p_AdvancedPopup::CFG_LIMIT_PER_SHOP)
        )) {
            $this->respond(429, false, $this->trans('Too many requests. Try again in %minutes% min.', ['%minutes%' => $minutes], 'Modules.M4padvancedpopup.Shop'));
        }

        $newsletter = Tools::getValue('consent_newsletter') && '' !== trim(strip_tags((string) $popup->newsletter_label));
        $idLead = M4pPopupLead::add(
            (int) $popup->id,
            $idShop,
            $customer->isLogged() ? (int) $customer->id : 0,
            $email,
            $ip,
            strip_tags((string) $popup->consent_label),
            $newsletter ? strip_tags((string) $popup->newsletter_label) : null
        );

        if (!$this->sendFile($popup, $email)) {
            $this->respond(500, false, $this->trans('The e-mail could not be sent. Try again later.', [], 'Modules.M4padvancedpopup.Shop'));
        }
        M4pPopupLead::markSent($idLead);

        if ($newsletter) {
            $this->subscribe($email);
        }

        $this->respond(200, true, $this->successMessage($email));
    }

    private function successMessage(string $email): string
    {
        return $this->module->getText(M4p_AdvancedPopup::CFG_SUCCESS, (int) $this->context->language->id, $email);
    }

    private function isRunning(M4pPopup $popup): bool
    {
        if (!Validate::isLoadedObject($popup) || !$popup->active || M4pPopup::KIND_FILE !== $popup->kind || !M4pPopupMedia::hasFile((string) $popup->file)) {
            return false;
        }
        $dates = Db::getInstance()->getRow(
            'SELECT (`date_start` IS NULL OR `date_start` <= NOW()) AND (`date_end` IS NULL OR `date_end` >= NOW()) AS running
            FROM `' . _DB_PREFIX_ . 'm4p_popup` WHERE `id_m4p_popup` = ' . (int) $popup->id
        );

        return !empty($dates['running']);
    }

    private function sendFile(M4pPopup $popup, string $email): bool
    {
        $title = '' !== trim((string) $popup->file_title) ? (string) $popup->file_title : (string) $popup->title;
        $fileName = Tools::str2url($title) ?: 'file';
        $idLang = (int) $this->context->language->id;
        $shopUrl = $this->context->link->getPageLink('index', true);
        $placeholders = [
            '{file_title}' => $title,
            '{shop_name}' => (string) Configuration::get('PS_SHOP_NAME'),
            '{shop_url}' => $shopUrl,
        ];
        $htmlPlaceholders = array_map(static function (string $value): string {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }, $placeholders);
        // The editor may store the placeholder inside a link address URL-encoded.
        $htmlPlaceholders['%7Bshop_url%7D'] = $htmlPlaceholders['{shop_url}'];
        $subject = trim((string) $popup->mail_subject);
        $body = trim((string) $popup->mail_body);
        if ('' === $body) {
            $body = $this->module->getDefaultMailBody(Language::getLocaleById($idLang) ?: null);
        }
        $body = strtr($body, $htmlPlaceholders);

        return (bool) Mail::Send(
            $idLang,
            'popup_file',
            strtr('' !== $subject ? $subject : $title, $placeholders),
            [
                '{file_title}' => $title,
                '{shop_url}' => $shopUrl,
                '{mail_body}' => $body,
                '{mail_body_txt}' => $this->toText($body),
            ],
            $email,
            null,
            null,
            null,
            [
                'content' => (string) file_get_contents(M4pPopupMedia::filePath((string) $popup->file)),
                'name' => $fileName . '.pdf',
                'mime' => 'application/pdf',
            ],
            null,
            _PS_MODULE_DIR_ . $this->module->name . '/mails/',
            false,
            (int) $this->context->shop->id
        );
    }

    private function toText(string $html): string
    {
        $html = preg_replace('#<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>#is', '$2 ($1)', $html);
        $html = preg_replace(['#<br\s*/?>#i', '#</(p|div|h[1-6]|li)>#i'], ["\n", "\n\n"], (string) $html);

        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES, 'UTF-8'));
    }

    /**
     * Hands the address to ps_emailsubscription, so its verification e-mail and hooks apply as for its own form.
     */
    private function subscribe(string $email): void
    {
        $newsletter = Module::getInstanceByName('ps_emailsubscription');
        if (!$newsletter || !Module::isEnabled('ps_emailsubscription') || !method_exists($newsletter, 'newsletterRegistration')) {
            return;
        }
        $post = $_POST;
        $_POST['email'] = $email;
        $_POST['action'] = 0;
        $newsletter->newsletterRegistration();
        $_POST = $post;
    }

    private function respond(int $status, bool $ok, string $message, string $field = ''): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        exit((string) json_encode(['ok' => $ok, 'message' => $message, 'field' => $field]));
    }
}
