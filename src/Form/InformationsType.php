<?php

namespace App\Form;

use App\Entity\Utilisateur;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraints as Assert;

/** Mes informations : coordonnées, mot de passe (facultatif) et code parent. */
final class InformationsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom', 'attr' => ['autocomplete' => 'given-name']])
            ->add('nom', TextType::class, ['label' => 'Nom', 'attr' => ['autocomplete' => 'family-name']])
            ->add('email', EmailType::class, ['label' => 'E-mail', 'help' => 'Cette adresse est utilisée pour vos confirmations et nos échanges.', 'attr' => ['autocomplete' => 'email']])
            ->add('telephone', TelType::class, ['label' => 'Téléphone', 'required' => false, 'help' => 'Format recommandé : 06 00 00 00 00', 'attr' => ['autocomplete' => 'tel', 'placeholder' => '06 00 00 00 00']])
            ->add('codeParentNouveau', PasswordType::class, [
                'label' => 'Nouveau code parent (4 chiffres)',
                'help' => 'Laissez ce champ vide si vous ne souhaitez pas modifier le code actuel.',
                'mapped' => false,
                'required' => false,
                'attr' => ['inputmode' => 'numeric', 'maxlength' => 4, 'autocomplete' => 'off'],
                'constraints' => [new Assert\Regex('/^\d{4}$/', message: 'Le code parent fait 4 chiffres.')],
            ])
            ->add('nouveauMotDePasse', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => false,
                'first_options' => ['label' => 'Nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password', 'placeholder' => 'Votre nouveau mot de passe']],
                'second_options' => ['label' => 'Confirmer le nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password', 'placeholder' => 'Répétez votre nouveau mot de passe']],
                'invalid_message' => 'Les mots de passe ne correspondent pas.',
                'constraints' => RegleMotDePasse::contraintes(),
            ])
            // Toute modification demande le mot de passe actuel (protège un compte resté ouvert sur la tablette).
            ->add('motDePasseActuel', PasswordType::class, [
                'label' => 'Mot de passe actuel',
                'help' => 'Nécessaire pour confirmer toute modification.',
                'mapped' => false,
                'attr' => ['autocomplete' => 'current-password', 'placeholder' => 'Votre mot de passe actuel'],
                'constraints' => [new UserPassword(message: 'Mot de passe actuel incorrect.')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Utilisateur::class]);
    }
}
