<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Produit;
use App\Entity\Utilisateur;
use App\Entity\Reservation;
use App\Form\PaiementType;
use App\Repository\CategorieRepository;
use App\Repository\ProduitRepository;
use App\Service\CommandeService;
use App\Service\PaiementSimule;
use App\Service\PanierService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Boutique de matériel, panier (session) et commande avec paiement simulé. */
final class BoutiqueController extends AbstractController
{
    public function __construct(private readonly PanierService $panier)
    {
    }

    #[Route('/boutique', name: 'app_boutique')]
    public function catalogue(Request $request, ProduitRepository $produits, CategorieRepository $categories): Response
    {
        $categorie = $categories->findOneBy(['slug' => $request->query->getString('categorie')]);

        return $this->render('boutique/catalogue.html.twig', [
            'produits' => $produits->findBoutique($categorie),
            'categories' => $categories->findBy([], ['ordre' => 'ASC']),
            'categorie' => $categorie,
        ]);
    }

    #[Route('/boutique/{slug}', name: 'app_boutique_produit')]
    public function produit(#[MapEntity(mapping: ['slug' => 'slug'])] Produit $produit): Response
    {
        if (!$produit->isActif()) {
            throw $this->createNotFoundException();
        }

        return $this->render('boutique/produit.html.twig', ['produit' => $produit]);
    }

    #[Route('/panier', name: 'app_panier')]
    public function panier(): Response
    {
        $lignes = $this->panier->lignes();
        foreach ($lignes as $ligne) {
            if ($ligne['ajustee']) {
                $this->addFlash('warning', \sprintf('Il ne reste que %d « %s » : la quantité a été ajustée.', $ligne['quantite'], $ligne['produit']->getNom()));
            }
        }

        return $this->render('boutique/panier.html.twig', ['lignes' => $lignes, 'total' => $this->panier->total()]);
    }

    #[Route('/panier/ajouter/{id}', name: 'app_panier_ajouter', methods: ['POST'])]
    public function ajouter(Produit $produit, Request $request): Response
    {
        $this->verifierJeton($request);
        $quantite = $this->panier->ajouter($produit, $request->getPayload()->getInt('quantite', 1));
        $quantite > 0
            ? $this->addFlash('success', \sprintf('« %s » est dans votre panier (%d).', $produit->getNom(), $quantite))
            : $this->addFlash('warning', \sprintf('« %s » est épuisé.', $produit->getNom()));

        return $this->redirectToRoute('app_panier');
    }

    #[Route('/panier/modifier/{id}', name: 'app_panier_modifier', methods: ['POST'])]
    public function modifier(Produit $produit, Request $request): Response
    {
        $this->verifierJeton($request);
        $voulue = $request->getPayload()->getInt('quantite');
        $finale = $this->panier->fixer($produit, $voulue);
        if ($finale < $voulue) {
            $this->addFlash('warning', \sprintf('Il ne reste que %d « %s ».', $produit->getStock(), $produit->getNom()));
        }

        return $this->redirectToRoute('app_panier');
    }

    #[Route('/panier/retirer/{id}', name: 'app_panier_retirer', methods: ['POST'])]
    public function retirer(Produit $produit, Request $request): Response
    {
        $this->verifierJeton($request);
        $this->panier->fixer($produit, 0);
        $this->addFlash('success', \sprintf('« %s » a été retiré du panier.', $produit->getNom()));

        return $this->redirectToRoute('app_panier');
    }

    /** Récapitulatif + paiement simulé. Réservé aux clients connectés (access_control ^/commande). */
    #[Route('/commande', name: 'app_commande')]
    public function commande(Request $request, CommandeService $commandes, PaiementSimule $paiement): Response
    {
        $lignes = $this->panier->lignes();
        if (!$lignes) {
            $this->addFlash('info', 'Votre panier est vide.');

            return $this->redirectToRoute('app_boutique');
        }
        $total = $this->panier->total();
        $form = $this->createForm(PaiementType::class, null, [
            'modes' => ['Carte bancaire (simulée)' => Reservation::PAIEMENT_CARTE, 'Sur place, au retrait à l\'atelier' => Reservation::PAIEMENT_SUR_PLACE],
            'libelle_conditions' => 'J\'accepte les conditions de vente (retrait à l\'atelier sous 15 jours)',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $mode = $form->get('mode')->getData();
            if (Reservation::PAIEMENT_CARTE === $mode && !$paiement->autoriser((string) $form->get('numero')->getData(), $total)) {
                $this->addFlash('error', 'Paiement refusé par la banque (simulation). Essayez une autre carte.');
            } else {
                try {
                    /** @var Utilisateur $client */
                    $client = $this->getUser();
                    $commande = $commandes->passer($client, $mode);

                    return $this->redirectToRoute('app_commande_confirmation', ['numero' => $commande->getNumero()]);
                } catch (\DomainException $e) {
                    $this->addFlash('error', $e->getMessage());

                    return $this->redirectToRoute('app_panier');
                }
            }
        }

        return $this->render('boutique/commande.html.twig', ['lignes' => $lignes, 'total' => $total, 'form' => $form]);
    }

    #[Route('/commande/{numero}/confirmation', name: 'app_commande_confirmation')]
    public function confirmation(#[MapEntity(mapping: ['numero' => 'numero'])] Commande $commande): Response
    {
        if ($commande->getUtilisateur() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        return $this->render('boutique/confirmation.html.twig', ['commande' => $commande]);
    }

    private function verifierJeton(Request $request): void
    {
        if (!$this->isCsrfTokenValid('panier', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }
}
