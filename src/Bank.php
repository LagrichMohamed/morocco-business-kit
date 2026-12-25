<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum Bank: string
{
    case BankAlMaghrib = '001';
    case AttijariwafaBank = '007';
    case BankOfAfrica = '011';
    case Bmci = '013';
    case CreditDuMaroc = '021';
    case SahamBank = '022';
    case BanqueCentralePopulaire = '190';
    case CreditAgricoleDuMaroc = '225';
    case CihBank = '230';
    case TresorerieGeneraleDuRoyaume = '310';
    case AlBaridBank = '350';

    public function label(): string
    {
        return match ($this) {
            self::BankAlMaghrib => 'Bank Al-Maghrib',
            self::AttijariwafaBank => 'Attijariwafa bank',
            self::BankOfAfrica => 'Bank of Africa',
            self::Bmci => 'BMCI',
            self::CreditDuMaroc => 'Crédit du Maroc',
            self::SahamBank => 'Saham Bank',
            self::BanqueCentralePopulaire => 'Banque Centrale Populaire',
            self::CreditAgricoleDuMaroc => 'Crédit Agricole du Maroc',
            self::CihBank => 'CIH Bank',
            self::TresorerieGeneraleDuRoyaume => 'Trésorerie Générale du Royaume',
            self::AlBaridBank => 'Al Barid Bank',
        };
    }
}
