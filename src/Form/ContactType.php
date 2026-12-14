<?php

namespace App\Form;

use App\Entity\MessageContact;
use Symfony\Component\Form\AbstractType;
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
            ->add('nom', TextType::class, ['label' => 'Votre nom', 'attr' => ['autocomplete' => 'name']])
            ->add('email', EmailType::class, ['label' => 'Votre e-mail', 'help' => 'Pour vous répondre, rien d\'autre.', 'attr' => ['autocomplete' => 'email']])
            ->add('sujet', ChoiceType::class, ['label' => 'Votre message concerne', 'choices' => MessageContact::SUJETS])
            ->add('message', TextareaType::class, ['label' => 'Votre message', 'attr' => ['rows' => 7, 'maxlength' => 3000]])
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
