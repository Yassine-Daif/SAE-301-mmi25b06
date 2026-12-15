<?php

namespace App\Form;

use App\Entity\Activite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Formulaire du back-office « Créer une série de créneaux ». */
final class SerieCreneauxType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('activite', EntityType::class, ['class' => Activite::class, 'label' => 'Atelier'])
            ->add('jours', ChoiceType::class, [
                'label' => 'Jours',
                // L'atelier est fermé le dimanche et le lundi, et le vendredi sert aux préparations.
                'choices' => ['Mardi' => 2, 'Mercredi' => 3, 'Jeudi' => 4, 'Samedi' => 6],
                'multiple' => true,
                'expanded' => true,
                'constraints' => [new Assert\Count(min: 1, minMessage: 'Choisissez au moins un jour.')],
            ])
            ->add('heure', TimeType::class, ['label' => 'Heure de début', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('du', DateType::class, ['label' => 'Du', 'widget' => 'single_text', 'input' => 'datetime_immutable', 'data' => new \DateTimeImmutable('tomorrow')])
            ->add('au', DateType::class, ['label' => 'Au', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('capacite', IntegerType::class, ['label' => 'Places', 'data' => 10, 'constraints' => [new Assert\Positive()]])
            ->add('enfantsMax', IntegerType::class, ['label' => 'Enfants max (vide = pas de limite)', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'constraints' => [new Assert\Callback(static function (array $d, ExecutionContextInterface $ctx) {
                if ($d['du'] && $d['au'] && ($d['au'] < $d['du'] || $d['au'] > $d['du']->modify('+1 year'))) {
                    $ctx->buildViolation('La période doit finir après son début, et durer un an au plus.')->atPath('[au]')->addViolation();
                }
            })],
        ]);
    }
}
