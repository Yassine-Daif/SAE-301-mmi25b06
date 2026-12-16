<?php

namespace App\Form;

use App\Entity\MessageContact;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** Formulaire de la page Contact. */
final class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('nom', TextType::class, ['label' => 'Votre nom', 'attr' => ['autocomplete' => 'name', 'placeholder' => 'Ex. Camille Dupont']])
            ->add('email', EmailType::class, ['label' => 'Votre e-mail', 'help' => 'Nous utiliserons cette adresse uniquement pour vous répondre.', 'attr' => ['autocomplete' => 'email', 'placeholder' => 'exemple@email.com']])
            // Quatre cartes à choix (boutons radio) plutôt qu'une liste déroulante.
            ->add('sujet', ChoiceType::class, ['label' => 'Votre demande', 'choices' => MessageContact::SUJETS, 'expanded' => true, 'placeholder' => false])
            ->add('message', TextareaType::class, ['label' => 'Votre message', 'attr' => ['rows' => 5, 'maxlength' => 1000, 'placeholder' => 'Expliquez-nous votre demande…']])
            ->add('consentement', CheckboxType::class, [
                'mapped' => false,
                'label' => 'J\'accepte que mes données soient utilisées pour répondre à ma demande.',
                'constraints' => [new Assert\IsTrue(message: 'Cochez la case pour que nous puissions vous répondre.')],
            ])
            // Piège à robots : champ caché aux personnes (CSS et aria-hidden). Rempli, le message est ignoré.
            ->add('site', TextType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Ne pas remplir ce champ',
                'row_attr' => ['class' => 'contact__piege', 'aria-hidden' => 'true'],
                'attr' => ['tabindex' => '-1', 'autocomplete' => 'off'],
                'constraints' => [new Assert\Blank()],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => MessageContact::class]);
    }
}
