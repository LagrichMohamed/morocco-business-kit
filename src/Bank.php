<?php

namespace LagrichMohamed\MoroccoBusinessKit;

enum Bank: string
{
    case BankAlMaghrib = '001';
    case ArabBank = '002';
    case CaixaBank = '003';
    case UnionMarocaineDeBanques = '005';
    case AttijariwafaBank = '007';
    case BankOfAfrica = '011';
    case Bmci = '013';
    case CreditDuMaroc = '021';
    case SahamBank = '022';
    case CitibankMaghreb = '028';
    case BankAlAmal = '045';
    case CfgBank = '050';
    case CdgCapital = '054';
    case CaisseDeDepotEtDeGestion = '060';
    case BancoSabadell = '070';
    case BanquePopulaireCentreSud = '101';
    case BanquePopulaireElHouceima = '105';
    case BanquePopulaireBeniMellal = '109';
    case BanquePopulaireElJadidaSafi = '117';
    case BanquePopulaireErrachidia = '121';
    case BanquePopulaireFesTaza = '127';
    case BanquePopulaireJadida = '130';
    case BanquePopulaireGharb = '133';
    case BanquePopulaireKhouribga = '140';
    case BanquePopulaireLaayoune = '143';
    case BanquePopulaireMarrakechBeniMellal = '145';
    case BanquePopulaireMeknes = '148';
    case BanquePopulaireNadorElHoceima = '150';
    case BanquePopulaireOuarzazate = '155';
    case BanquePopulaireOujda = '157';
    case BanquePopulaireSafi = '159';
    case BanquePopulaireBerkane = '163';
    case BanquePopulaireTangerTetouan = '164';
    case BanquePopulaireTaza = '169';
    case BanquePopulaireTetouan = '172';
    case BanquePopulaireTiznit = '175';
    case BanquePopulaireCasablanca = '178';
    case BanquePopulaireRabatKenitra = '181';
    case BanqueCentralePopulaire = '190';
    case BanquePopulaireCasaEst = '195';
    case BanquePopulaireCasaSud = '197';
    case CreditAgricoleDuMaroc = '225';
    case CihBank = '230';
    case TresorerieGeneraleDuRoyaume = '310';
    case AlBaridBank = '350';
    case UmniaBank = '360';
    case BmciNajmah = '361';
    case BankAssafa = '362';
    case DarAlAmane = '363';
    case Arreda = '364';
    case AlAkhdarBank = '365';
    case BankAlYousr = '366';

    public function label(): string
    {
        return match ($this) {
            self::BankAlMaghrib => 'Bank Al-Maghrib',
            self::ArabBank => 'Arab Bank',
            self::CaixaBank => 'CaixaBank',
            self::UnionMarocaineDeBanques => 'Union Marocaine de Banques',
            self::AttijariwafaBank => 'Attijariwafa bank',
            self::BankOfAfrica => 'Bank of Africa',
            self::Bmci => 'BMCI',
            self::CreditDuMaroc => 'Crédit du Maroc',
            self::SahamBank => 'Saham Bank',
            self::CitibankMaghreb => 'Citibank Maghreb',
            self::BankAlAmal => 'Bank Al-Amal',
            self::CfgBank => 'CFG Bank',
            self::CdgCapital => 'CDG Capital',
            self::CaisseDeDepotEtDeGestion => 'Caisse de Dépôt et de Gestion',
            self::BancoSabadell => 'Banco Sabadell',
            self::BanquePopulaireCentreSud => 'Banque Populaire Centre Sud',
            self::BanquePopulaireElHouceima => 'Banque Populaire El Houceima',
            self::BanquePopulaireBeniMellal => 'Banque Populaire Beni Mellal',
            self::BanquePopulaireElJadidaSafi => 'Banque Populaire El Jadida Safi',
            self::BanquePopulaireErrachidia => 'Banque Populaire Errachidia',
            self::BanquePopulaireFesTaza => 'Banque Populaire Fès Taza',
            self::BanquePopulaireJadida => 'Banque Populaire Jadida',
            self::BanquePopulaireGharb => 'Banque Populaire Gharb',
            self::BanquePopulaireKhouribga => 'Banque Populaire Khouribga',
            self::BanquePopulaireLaayoune => 'Banque Populaire Laâyoune',
            self::BanquePopulaireMarrakechBeniMellal => 'Banque Populaire Marrakech Beni Mellal',
            self::BanquePopulaireMeknes => 'Banque Populaire Meknès',
            self::BanquePopulaireNadorElHoceima => 'Banque Populaire Nador El Hoceima',
            self::BanquePopulaireOuarzazate => 'Banque Populaire Ouarzazate',
            self::BanquePopulaireOujda => 'Banque Populaire Oujda',
            self::BanquePopulaireSafi => 'Banque Populaire Safi',
            self::BanquePopulaireBerkane => 'Banque Populaire Berkane',
            self::BanquePopulaireTangerTetouan => 'Banque Populaire Tanger Tétouan',
            self::BanquePopulaireTaza => 'Banque Populaire Taza',
            self::BanquePopulaireTetouan => 'Banque Populaire Tétouan',
            self::BanquePopulaireTiznit => 'Banque Populaire Tiznit',
            self::BanquePopulaireCasablanca => 'Banque Populaire Casablanca',
            self::BanquePopulaireRabatKenitra => 'Banque Populaire Rabat Kénitra',
            self::BanqueCentralePopulaire => 'Banque Centrale Populaire',
            self::BanquePopulaireCasaEst => 'Banque Populaire Casa Est',
            self::BanquePopulaireCasaSud => 'Banque Populaire Casa Sud',
            self::CreditAgricoleDuMaroc => 'Crédit Agricole du Maroc',
            self::CihBank => 'CIH Bank',
            self::TresorerieGeneraleDuRoyaume => 'Trésorerie Générale du Royaume',
            self::AlBaridBank => 'Al Barid Bank',
            self::UmniaBank => 'Umnia Bank',
            self::BmciNajmah => 'BMCI Najmah',
            self::BankAssafa => 'Bank Assafa',
            self::DarAlAmane => 'Dar Al Amane',
            self::Arreda => 'Arreda',
            self::AlAkhdarBank => 'Al Akhdar Bank',
            self::BankAlYousr => 'Bank Al Yousr',
        };
    }
}
