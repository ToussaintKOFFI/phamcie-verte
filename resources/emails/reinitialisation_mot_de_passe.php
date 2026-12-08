<?php
return [
    'subject' => 'Réinitialisation de votre mot de passe',
    'body' => "Bonjour {{prenom}},\n\nUne demande de réinitialisation du mot de passe de votre compte a été reçue.\n\nVotre code de vérification à 6 chiffres : {{code_otp}}\n\nCe code expire dans 10 minutes et ne peut être utilisé qu’une seule fois. Saisissez-le avec votre adresse courriel sur cette page : {{lien_reinitialisation}}\n\nSi vous n’êtes pas à l’origine de cette demande, ignorez ce message.",
];
