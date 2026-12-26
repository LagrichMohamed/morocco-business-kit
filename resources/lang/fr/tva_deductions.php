<?php

return [
    'invalid_tax_id' => 'L’identifiant fiscal (IF) de l’entreprise doit contenir uniquement des chiffres.',
    'invalid_year' => 'L’année doit être comprise entre 2000 et 2099.',
    'invalid_month' => 'Le mois doit être compris entre 1 et 12.',
    'invalid_quarter' => 'Le trimestre doit être compris entre 1 et 4.',
    'missing_invoice_number' => 'Le numéro de la facture manque.',
    'missing_description' => 'La désignation du bien ou du service manque.',
    'missing_supplier_name' => 'Le nom du fournisseur manque.',
    'missing_supplier_id' => 'Il faut l’identifiant fiscal (IF) ou l’ICE du fournisseur.',
    'forbidden_character' => 'Ce texte contient un caractère interdit dans un fichier XML.',
    'invalid_amount' => 'Le montant doit être positif ou nul, comme 1290.50, avec 12 chiffres au plus avant le point et 2 après.',
    'invalid_rate' => 'Le taux de TVA doit être un nombre entier de 0 à 100.',
    'invalid_prorata' => 'Le prorata doit être un pourcentage de 0 à 100, avec 2 décimales au plus.',
    'malformed_ice' => 'L’ICE du fournisseur est mal formé. Vérifiez-le sur la facture.',
    'missing_supplier_tax_id' => 'L’identifiant fiscal (IF) du fournisseur manque.',
    'missing_supplier_ice' => 'L’ICE du fournisseur manque.',
    'unexpected_tva' => 'La TVA s’écarte de plus de 1 dirham du montant HT multiplié par le taux.',
    'duplicate_invoice' => 'Une ligne précédente porte le même fournisseur, le même numéro de facture, le même taux et la même date de paiement.',
    'paid_before_invoice' => 'La date de paiement est antérieure à la date de la facture.',
    'paid_after_period' => 'La date de paiement est postérieure à la fin de la période.',
];
