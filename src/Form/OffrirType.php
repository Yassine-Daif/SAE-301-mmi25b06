<?php

namespace App\Form;

use App\Entity\CarteCadeau;
use App\Entity\Tarif;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** « Offrir un atelier » en 3 questions : quoi, quel message, comment l'envoyer. */
final class OffrirType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('tarif', EntityType::class, [
                'label' => '1. Que voulez-vous offrir ?',
                'class' => Tarif::class,
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('t')->andWhere('t.actif = true')->orderBy('t.ordre'),
                'choice_label' => static fn (Tarif $t) => $t->getLibelle(),
                'expanded' => true,
                'required' => false,
                'placeholder' => 'Montant libre',
            ])
            ->add('montantLibre', IntegerType::class, [
                'label' => 'Montant libre (en euros)',
                'help' => 'Entre 49 et 500 €.',
                'required' => false,
                'attr' => ['min' => 49, 'max' => 500, 'step' => 1, 'inputmode' => 'numeric'],
                'constraints' => [new Assert\Range(notInRangeMessage: 'Choisissez un montant entre {{ min }} et {{ max }} €.', min: 49, max: 500)],
            ])
            ->add('destinataire', TextType::class, [
                'label' => 'Pour',
                'constraints' => [new Assert\NotBlank(message: 'Pour qui est ce cadeau ?'), new Assert\Length(max: 80)],
            ])
            ->add('message', TextareaType::class, [
                'label' => 'Message',
                'required' => false,
                'attr' => ['maxlength' => 160, 'rows' => 3],
                'constraints' => [new Assert\Length(max: 160)],
            ])
            ->add('envoi', ChoiceType::class, [
                'label' => '3. Comment l\'envoyer ?',
                'choices' => ['Par e-mail' => CarteCadeau::ENVOI_EMAIL, 'À imprimer' => CarteCadeau::ENVOI_IMPRIMER],
                'expanded' => true,
                'data' => CarteCadeau::ENVOI_EMAIL,
            ])
            ->add('emailDestinataire', EmailType::class, [
                'label' => 'E-mail de la personne',
                'required' => false,
                'constraints' => [new Assert\Email()],
            ]);
    }

    public function configureOptions(\Symfony\Component\OptionsResolver\OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'constraints' => [new Assert\Callback(static function (array $donnees, ExecutionContextInterface $ctx) {
                if (!$donnees['tarif'] && !$donnees['montantLibre']) {
                    $ctx->buildViolation('Choisissez un atelier ou indiquez un montant.')->atPath('[montantLibre]')->addViolation();
                }
                if (CarteCadeau::ENVOI_EMAIL === $donnees['envoi'] && !$donnees['emailDestinataire']) {
                    $ctx->buildViolation('Indiquez l\'e-mail de la personne, ou choisissez « À imprimer ».')->atPath('[emailDestinataire]')->addViolation();
                }
            })],
        ]);
    }
}
