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
 * Requests for a campaign file: who asked, the consents they gave (with the wording shown) and when.
 */
class M4pPopupLead
{
    public const TABLE = 'm4p_popup_lead';

    public static function createTableSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            `id_m4p_popup_lead` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_m4p_popup` INT UNSIGNED NOT NULL,
            `id_shop` INT UNSIGNED NOT NULL,
            `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
            `email` VARCHAR(255) NOT NULL,
            `ip` VARCHAR(45) NOT NULL DEFAULT \'\',
            `consent_file` TEXT NOT NULL,
            `consent_newsletter` TEXT NULL,
            `mail_sent` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_m4p_popup_lead`),
            KEY `popup_shop` (`id_m4p_popup`, `id_shop`),
            KEY `email` (`email`),
            KEY `ip_date` (`ip`, `date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
    }

    /**
     * @param string|null $newsletterConsent the wording of the newsletter consent when ticked, null otherwise
     */
    public static function add(int $idPopup, int $idShop, int $idCustomer, string $email, string $ip, string $fileConsent, ?string $newsletterConsent): int
    {
        Db::getInstance()->insert(self::TABLE, [
            'id_m4p_popup' => $idPopup,
            'id_shop' => $idShop,
            'id_customer' => $idCustomer,
            'email' => pSQL($email),
            'ip' => pSQL($ip),
            'consent_file' => pSQL($fileConsent),
            'consent_newsletter' => null === $newsletterConsent ? null : pSQL($newsletterConsent),
            'mail_sent' => 0,
            'date_add' => ['type' => 'sql', 'value' => 'NOW()'],
        ], true);

        return (int) Db::getInstance()->Insert_ID();
    }

    public static function markSent(int $idLead): void
    {
        Db::getInstance()->update(self::TABLE, ['mail_sent' => 1], '`id_m4p_popup_lead` = ' . $idLead);
    }

    /**
     * Whether the requests of the last $minutes reached a limit for the IP, the e-mail address or the shop.
     */
    public static function isLimited(int $idShop, string $ip, string $email, int $minutes, int $perIp, int $perEmail, int $perShop): bool
    {
        $row = Db::getInstance()->getRow(
            'SELECT SUM(`ip` = \'' . pSQL($ip) . '\') AS by_ip, SUM(`email` = \'' . pSQL($email) . '\') AS by_email, COUNT(*) AS by_shop
            FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `id_shop` = ' . $idShop . ' AND `date_add` >= DATE_SUB(NOW(), INTERVAL ' . $minutes . ' MINUTE)'
        );

        return (int) ($row['by_ip'] ?? 0) >= $perIp
            || (int) ($row['by_email'] ?? 0) >= $perEmail
            || (int) ($row['by_shop'] ?? 0) >= $perShop;
    }

    /**
     * Removes the requests of one e-mail address (right to erasure).
     */
    public static function deleteByEmail(string $email): bool
    {
        return Db::getInstance()->delete(self::TABLE, '`email` = \'' . pSQL($email) . '\'');
    }
}
