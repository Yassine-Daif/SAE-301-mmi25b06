<?php

namespace App\Controller\Admin;

use App\Entity\CarteCadeau;
use App\Service\Notificateur;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Cartes cadeaux vendues. Le solde peut être corrigé à la main (geste commercial). @extends AbstractCrudController<CarteCadeau> */
class CarteCadeauCrudController extends AbstractCrudController
{
    public function __construct(private readonly Notificateur $notificateur)
    {
    }

    public static function getEntityFqcn(): string
    {
        return CarteCadeau::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Carte cadeau')->setEntityLabelInPlural('Cartes cadeaux')
            ->setDefaultSort(['dateAchat' => 'DESC'])->setSearchFields(['code', 'destinataire', 'emailDestinataire']);
    }

    /** Une carte achetée « sur place » part chez la personne quand le gérant enregistre le paiement (case décochée). */
    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $avant = $entityManager->getUnitOfWork()->getOriginalEntityData($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
        if (($avant['aRegler'] ?? false) && !$entityInstance->isARegler() && $entityInstance->getEmailDestinataire()) {
            $this->notificateur->envoyer(
                $entityInstance->getEmailDestinataire(),
                $entityInstance->getAcheteur()?->getPrenom().' vous offre un atelier Chou\'zy',
                'carte_cadeau',
                ['carte' => $entityInstance],
            );
        }
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::DELETE)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('code')->setDisabled();
        yield TextField::new('destinataire', 'Pour');
        yield TextField::new('libelle', 'Offert')->setDisabled();
        yield MoneyField::new('montantInitial', 'Montant')->setCurrency('EUR')->setStoredAsCents()->setDisabled();
        yield MoneyField::new('solde')->setCurrency('EUR')->setStoredAsCents();
        yield AssociationField::new('acheteur')->setDisabled();
        yield DateField::new('dateAchat', 'Achetée le')->hideOnForm();
        yield DateField::new('dateExpiration', 'Valable jusqu\'au');
        yield BooleanField::new('aRegler', 'À régler à l\'atelier')->setHelp('Décochez quand le client a payé : la carte devient utilisable.');
    }
}
