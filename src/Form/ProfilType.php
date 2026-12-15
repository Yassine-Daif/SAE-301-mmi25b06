<?php

namespace App\Form;

use App\Entity\Profil;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Ajouter ou modifier un membre de la famille. */
final class ProfilType extends AbstractType
{
    /** Les 12 animaux de la maquette, puis 4 personnes (utilisées par les profils adultes de démo). */
    public const AVATARS = ['🦊', '🐻', '🐸', '🐼', '🐰', '🐵', '🐯', '🐨', '🐙', '🦄', '🐶', '🐱', '👩', '🧑', '👵', '👴'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, [
                'label' => 'Prénom',
                'help' => 'Ce prénom sera utilisé pour personnaliser les réservations et les cartes cadeaux.',
                'attr' => ['placeholder' => 'Exemple : Sacha', 'maxlength' => 60],
            ])
            ->add('type', ChoiceType::class, ['label' => 'Type de profil', 'choices' => Profil::TYPES, 'expanded' => true])
            ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'help' => 'Cette information nous permet de proposer les ateliers adaptés à l\'âge de l\'enfant. Facultative pour un adulte.',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('avatar', ChoiceType::class, [
                'label' => 'Choisissez son avatar',
                'choices' => array_combine($a = self::AVATARS, $a),
                'expanded' => true,
                'required' => false,
                'placeholder' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Profil::class,
            'constraints' => [new Assert\Callback(static function (Profil $profil, ExecutionContextInterface $ctx) {
                if ($profil->isEnfant() && !$profil->getDateNaissance()) {
                    $ctx->buildViolation('Indiquez la date de naissance de l\'enfant.')->atPath('dateNaissance')->addViolation();
                }
            })],
        ]);
    }
}
