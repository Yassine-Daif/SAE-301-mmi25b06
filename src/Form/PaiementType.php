<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Formulaire de paiement simulé, réutilisé par la commande, la réservation et la carte cadeau.
 * Les champs de carte ne sont obligatoires que si le mode « carte » est choisi (groupes de validation).
 * Rien n'est enregistré : les données servent seulement à la vérification.
 */
final class PaiementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if (\count($options['modes']) > 1) {
            $builder->add('mode', ChoiceType::class, [
                'label' => 'Comment voulez-vous payer ?',
                'choices' => $options['modes'],
                'expanded' => true,
                'data' => Reservation::PAIEMENT_CARTE,
            ]);
        }
        if (\in_array(Reservation::PAIEMENT_CARTE, $options['modes'], true)) {
            $this->ajouterChampsCarte($builder);
        }
        $builder->add('conditions', CheckboxType::class, [
            'label' => $options['libelle_conditions'],
            'constraints' => [new Assert\IsTrue(message: 'Merci d\'accepter les conditions.')],
        ]);
    }

    private function ajouterChampsCarte(FormBuilderInterface $builder): void
    {
        $builder
            ->add('titulaire', TextType::class, [
                'label' => 'Nom sur la carte',
                'required' => false,
                'attr' => ['autocomplete' => 'cc-name'],
                'constraints' => [new Assert\NotBlank(message: 'Indiquez le nom écrit sur la carte.', groups: ['carte'])],
            ])
            ->add('numero', TextType::class, [
                'label' => 'Numéro de carte',
                'required' => false,
                'help' => 'Paiement simulé : utilisez 4242 4242 4242 4242. La carte 4000 0000 0000 0002 est refusée.',
                'attr' => ['inputmode' => 'numeric', 'autocomplete' => 'cc-number', 'placeholder' => '1234 5678 9012 3456'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Indiquez le numéro de la carte.', groups: ['carte']),
                    new Assert\Regex('/^[\d ]{16,19}$/', message: 'Le numéro doit faire 16 chiffres.', groups: ['carte']),
                    new Assert\Callback(static function (?string $valeur, ExecutionContextInterface $ctx) {
                        $chiffres = preg_replace('/\D/', '', (string) $valeur);
                        if (16 === \strlen($chiffres) && !self::luhn($chiffres)) {
                            $ctx->addViolation('Ce numéro de carte n\'est pas valide. Vérifiez les chiffres.');
                        }
                    }, groups: ['carte']),
                ],
            ])
            ->add('expiration', TextType::class, [
                'label' => 'Expiration (MM/AA)',
                'required' => false,
                'attr' => ['inputmode' => 'numeric', 'autocomplete' => 'cc-exp', 'placeholder' => 'MM/AA'],
                'constraints' => [
                    new Assert\NotBlank(message: 'Indiquez la date d\'expiration.', groups: ['carte']),
                    new Assert\Callback(static function (?string $valeur, ExecutionContextInterface $ctx) {
                        if ($valeur && (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $valeur, $m)
                            || new \DateTimeImmutable(\sprintf('20%s-%s-01 +1 month', $m[2], $m[1])) <= new \DateTimeImmutable())) {
                            $ctx->addViolation('La date doit être au format MM/AA et dans le futur.');
                        }
                    }, groups: ['carte']),
                ],
            ])
            ->add('cvc', TextType::class, [
                'label' => 'Code au dos (3 chiffres)',
                'required' => false,
                'attr' => ['inputmode' => 'numeric', 'autocomplete' => 'cc-csc', 'maxlength' => 3],
                'constraints' => [
                    new Assert\NotBlank(message: 'Indiquez le code à 3 chiffres.', groups: ['carte']),
                    new Assert\Regex('/^\d{3}$/', message: 'Le code fait 3 chiffres.', groups: ['carte']),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'modes' => ['Carte bancaire (simulée)' => Reservation::PAIEMENT_CARTE],
            'libelle_conditions' => 'J\'accepte les conditions de vente',
            // Les champs de carte ne sont vérifiés que si on paie par carte.
            'validation_groups' => static function ($form) {
                $mode = $form->has('mode') ? $form->get('mode')->getData() : (array_values($form->getConfig()->getOption('modes'))[0] ?? null);

                return Reservation::PAIEMENT_CARTE === $mode ? ['Default', 'carte'] : ['Default'];
            },
        ]);
    }

    /** Clé de Luhn : la formule que vérifient toutes les cartes bancaires (détecte les fautes de frappe). */
    public static function luhn(string $chiffres): bool
    {
        $somme = 0;
        foreach (str_split(strrev($chiffres)) as $i => $c) {
            $n = (int) $c * (1 === $i % 2 ? 2 : 1);
            $somme += $n > 9 ? $n - 9 : $n;
        }

        return 0 === $somme % 10;
    }
}
