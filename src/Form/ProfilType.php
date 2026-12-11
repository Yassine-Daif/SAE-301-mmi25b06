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
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('prenom', TextType::class, ['label' => 'Prénom'])
            ->add('type', ChoiceType::class, ['label' => 'C\'est…', 'choices' => Profil::TYPES, 'expanded' => true])
            ->add('dateNaissance', DateType::class, [
                'label' => 'Date de naissance',
                'help' => 'Obligatoire pour un enfant : elle ouvre le bon mode (duo ou apprenti) et vérifie l\'âge des ateliers.',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ])
            ->add('avatar', ChoiceType::class, [
                'label' => 'Son dessin',
                'choices' => array_combine($a = ['🦊', '🐻', '🐙', '🐰', '🦁', '🐼', '🐸', '🦄', '👩', '👨', '👵', '👴', '🧑'], $a),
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
