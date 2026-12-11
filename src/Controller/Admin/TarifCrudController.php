<?php

namespace App\Controller\Admin;

use App\Entity\Tarif;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Gamme tarifaire : chaque formule dit combien de places, d'enfants et d'adultes elle compte.
 * C'est ce qui permet de calculer les places restantes et de vérifier les participants.
 *
 * @extends AbstractCrudController<Tarif>
 */
class TarifCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Tarif::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Tarif')
            ->setEntityLabelInPlural('Tarifs')
            ->setDefaultSort(['ordre' => 'ASC'])
            ->setPageTitle(Crud::PAGE_INDEX, 'Tarifs (formules)');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('libelle', 'Libellé');
        yield TextField::new('code')->setHelp('Identifiant technique unique, sans espace (ex. duo_parent_enfant).')->hideOnIndex();
        yield TextField::new('critere', 'Pour qui')->setHelp('Texte affiché au client, ex. « 1 adulte + 1 enfant de 6 à 11 ans ».');
        yield MoneyField::new('prix')->setCurrency('EUR')->setStoredAsCents();
        yield IntegerField::new('nbPlaces', 'Places');
        yield IntegerField::new('nbEnfants', 'dont enfants');
        yield IntegerField::new('nbAdultes', 'dont adultes');
        yield IntegerField::new('ordre')->hideOnIndex();
        yield BooleanField::new('actif');
        yield AssociationField::new('activites', 'Ateliers')->onlyOnIndex();
    }
}
