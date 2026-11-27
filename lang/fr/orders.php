<?php

return [
    'status' => [
        'pending_confirmation' => 'En attente de confirmation',
        'confirmed' => 'Confirmée',
        'preparing' => 'En préparation',
        'shipped' => 'Expédiée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ],
    'validation' => [
        'phone' => 'Indiquez un numéro mobile algérien.',
        'name' => 'Indiquez le nom complet.',
        'address' => 'Indiquez l’adresse de livraison.',
        'quantity' => 'La quantité doit être comprise entre 1 et :max.',
        'product' => 'Cette pièce n’est plus disponible.',
        'variant' => 'Cette taille et cette couleur ne sont plus disponibles.',
        'wilaya' => 'La livraison n’est pas ouverte pour cette wilaya.',
        'commune' => 'Choisissez une commune de cette wilaya.',
        'rate' => 'Trop de tentatives. Réessayez dans un moment.',
        'rejected' => 'La commande n’a pas pu être enregistrée.',
        'status' => 'Ce changement de statut n’est pas autorisé.',
        'note' => 'La note est obligatoire.',
        'corrective_note' => 'Une correction exige une note.',
    ],
    'mail' => [
        'subject' => 'Nouvelle commande :reference',
        'intro' => 'Une commande :reference attend un appel de confirmation.',
        'phone' => 'Téléphone : :phone',
        'total' => 'Total : :total',
    ],
];
