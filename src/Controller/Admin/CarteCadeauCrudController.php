<?php

namespace App\Controller\Admin;

use App\Entity\CarteCadeau;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Cartes cadeaux vendues. Le solde peut être corrigé à la main (geste commercial). @extends AbstractCrudController<CarteCadeau> */
class CarteCadeauCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return CarteCadeau::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Carte cadeau')->setEntityLabelInPlural('Cartes cadeaux')
            ->setDefaultSort(['dateAchat' => 'DESC'])->setSearchFields(['code', 'destinataire', 'emailDestinataire']);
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
    }
}
