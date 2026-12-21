<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Classification technique internationale d'un numéro de téléphone.
 *
 * Ne pas confondre avec le libellé métier (Standard, Secrétariat, etc.) :
 * celui-ci est conservé dans phone_numbers.label.
 *
 * La classification est indicative : elle ne garantit ni la joignabilité,
 * ni la capacité à recevoir des SMS.
 */
enum PhoneType: string
{
    /** Numéro de téléphone mobile. */
    case Mobile = 'mobile';

    /** Numéro géographique fixe. */
    case Landline = 'landline';

    /** Numéro pouvant être fixe ou mobile selon le plan national. */
    case FixedLineOrMobile = 'fixed_line_or_mobile';

    /** Numéro de téléphonie sur IP (VoIP). */
    case Voip = 'voip';

    /** Numéro gratuit pour l'appelant, selon le contexte tarifaire. */
    case TollFree = 'toll_free';

    /** Numéro à tarification majorée. */
    case PremiumRate = 'premium_rate';

    /** Numéro à coût partagé. */
    case SharedCost = 'shared_cost';

    /** Numéro personnel ou de redirection individuelle. */
    case PersonalNumber = 'personal_number';

    /** Universal Access Number (numéro d'accès universel). */
    case Uan = 'uan';

    /** Numéro de radiomessagerie. */
    case Pager = 'pager';

    /** Type non déterminé. */
    case Unknown = 'unknown';

    /** Libellé en français pour l'interface d'administration. */
    public function label(): string
    {
        return match ($this) {
            self::Mobile => 'Mobile',
            self::Landline => 'Fixe',
            self::FixedLineOrMobile => 'Fixe ou mobile',
            self::Voip => 'VoIP',
            self::TollFree => 'Numéro gratuit',
            self::PremiumRate => 'Numéro surtaxé',
            self::SharedCost => 'Coût partagé',
            self::PersonalNumber => 'Numéro personnel',
            self::Uan => 'Numéro d’accès universel',
            self::Pager => 'Radiomessagerie',
            self::Unknown => 'Type inconnu',
        };
    }
}
