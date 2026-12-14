<?php

namespace App\Controller;

use App\Entity\CarteCadeau;
use App\Entity\Tarif;
use App\Entity\Utilisateur;
use App\Form\OffrirType;
use App\Entity\Reservation;
use App\Form\PaiementType;
use App\Repository\TarifRepository;
use App\Service\Notificateur;
use App\Service\Numerotation;
use App\Service\PaiementSimule;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Offrir un atelier : on choisit un atelier ou un montant, on écrit un message, on choisit e-mail ou impression.
 * Pas de date à choisir : la personne qui reçoit choisira elle-même son créneau avec le code.
 */
final class OffrirController extends AbstractController
{
    private const SESSION = 'offrir';

    #[Route('/offrir', name: 'app_offrir')]
    public function formulaire(Request $request, TarifRepository $tarifs): Response
    {
        // Le premier atelier est choisi d'avance, comme sur la maquette : l'aperçu montre tout de suite un vrai montant.
        $form = $this->createForm(OffrirType::class, ['tarif' => $tarifs->findOneBy(['actif' => true], ['ordre' => 'ASC'])]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $donnees = $form->getData();
            // On ne garde en session que des valeurs simples (pas l'objet Tarif).
            $request->getSession()->set(self::SESSION, [
                'tarif' => $donnees['tarif']?->getId(),
                'montant' => $donnees['tarif'] ? $donnees['tarif']->getPrix() : $donnees['montantLibre'] * 100,
                'libelle' => $donnees['tarif'] ? $donnees['tarif']->getLibelle() : 'Montant libre',
                'destinataire' => $donnees['destinataire'],
                'message' => $donnees['message'],
                'envoi' => $donnees['envoi'],
                'email' => $donnees['emailDestinataire'],
            ]);

            return $this->redirectToRoute('app_offrir_paiement');
        }

        return $this->render('offrir/formulaire.html.twig', ['form' => $form]);
    }

    #[Route('/offrir/paiement', name: 'app_offrir_paiement')]
    public function paiement(Request $request, PaiementSimule $paiement, Numerotation $numerotation, EntityManagerInterface $em, Notificateur $notificateur): Response
    {
        $cadeau = $request->getSession()->get(self::SESSION);
        if (!$cadeau) {
            return $this->redirectToRoute('app_offrir');
        }
        $form = $this->createForm(PaiementType::class, null, [
            'modes' => ['Carte bancaire (simulée)' => Reservation::PAIEMENT_CARTE, 'Sur place, à l\'atelier (la carte sert une fois réglée)' => Reservation::PAIEMENT_SUR_PLACE],
            'libelle_conditions' => 'J\'accepte les conditions : carte valable 1 an, non remboursable',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $surPlace = Reservation::PAIEMENT_SUR_PLACE === $form->get('mode')->getData();
            if (!$surPlace && !$paiement->autoriser((string) $form->get('numero')->getData(), $cadeau['montant'])) {
                $this->addFlash('error', 'Paiement refusé par la banque (simulation). Essayez une autre carte.');
            } else {
                /** @var Utilisateur $acheteur */
                $acheteur = $this->getUser();
                $carte = (new CarteCadeau())
                    ->setCode($numerotation->nouveau('CHZ', 4))
                    ->setLibelle($cadeau['libelle'])
                    ->setMontantInitial($cadeau['montant'])->setSolde($cadeau['montant'])
                    ->setDestinataire($cadeau['destinataire'])->setMessage($cadeau['message'])
                    ->setEnvoi($cadeau['envoi'])->setEmailDestinataire($cadeau['email'])
                    ->setAcheteur($acheteur)
                    ->setARegler($surPlace);
                $em->persist($carte);
                $em->flush();
                $request->getSession()->remove(self::SESSION);

                // Payée sur place : la personne ne reçoit sa carte qu'une fois le paiement fait à l'atelier.
                if ($carte->getEmailDestinataire() && !$surPlace) {
                    $notificateur->envoyer($carte->getEmailDestinataire(), $acheteur->getPrenom().' vous offre un atelier Chou\'zy', 'carte_cadeau', ['carte' => $carte]);
                }
                $notificateur->envoyer($acheteur->getEmail(), 'Votre carte cadeau '.$carte->getCode(), 'carte_cadeau', ['carte' => $carte]);

                return $this->redirectToRoute('app_offrir_carte', ['code' => $carte->getCode()]);
            }
        }

        return $this->render('offrir/paiement.html.twig', ['cadeau' => $cadeau, 'form' => $form]);
    }

    /** La carte, imprimable. Visible seulement par son acheteur. */
    #[Route('/compte/cartes-cadeaux/{code}', name: 'app_offrir_carte')]
    public function carte(#[MapEntity(mapping: ['code' => 'code'])] CarteCadeau $carte): Response
    {
        if ($carte->getAcheteur() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        return $this->render('offrir/carte.html.twig', ['carte' => $carte]);
    }
}
