<?php

namespace App\Controller\Admin;

use App\Entity\Defi;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** Défi de la semaine de la zone enfants. @extends AbstractCrudController<Defi> */
class DefiCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Defi::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Défi')->setEntityLabelInPlural('Défis')->setDefaultSort(['dateDebut' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('titre');
        yield TextareaField::new('consigne')->hideOnIndex();
        yield TextField::new('astuce')->setRequired(false)->hideOnIndex();
        yield DateField::new('dateDebut', 'Du');
        yield DateField::new('dateFin', 'Au');
        yield AssociationField::new('recette')->setRequired(false);
        yield AssociationField::new('badge', 'Badge à gagner')->setRequired(false);
    }
}
