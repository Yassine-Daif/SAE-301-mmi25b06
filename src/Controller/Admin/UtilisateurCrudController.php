<?php

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TelephoneField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Comptes clients. Pas de création ni de suppression ici : un client crée son compte lui-même,
 * et ses réservations et commandes doivent rester dans l'historique.
 * Le mot de passe et le code parent ne sont jamais affichés.
 *
 * @extends AbstractCrudController<Utilisateur>
 */
class UtilisateurCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Utilisateur::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Client')->setEntityLabelInPlural('Clients')
            ->setDefaultSort(['dateInscription' => 'DESC'])->setSearchFields(['email', 'prenom', 'nom', 'telephone']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions->disable(Action::NEW, Action::DELETE)->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('prenom', 'Prénom');
        yield TextField::new('nom');
        yield EmailField::new('email', 'E-mail');
        yield TelephoneField::new('telephone', 'Téléphone')->setRequired(false);
        yield ChoiceField::new('roles', 'Rôles')
            ->setChoices(['Client' => 'ROLE_USER', 'Gérant' => 'ROLE_ADMIN'])
            ->allowMultipleChoices()
            ->renderAsBadges(['ROLE_ADMIN' => 'danger', 'ROLE_USER' => 'secondary']);
        yield DateTimeField::new('dateInscription', 'Inscrit le')->hideOnForm();
        yield AssociationField::new('profils', 'Famille')->hideOnForm();
        yield AssociationField::new('reservations', 'Réservations')->hideOnForm();
        yield AssociationField::new('commandes', 'Commandes')->hideOnForm();
    }
}
