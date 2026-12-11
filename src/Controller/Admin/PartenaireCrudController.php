<?php

namespace App\Controller\Admin;

use App\Entity\Partenaire;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/** @extends AbstractCrudController<Partenaire> */
class PartenaireCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Partenaire::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud->setEntityLabelInSingular('Partenaire')->setEntityLabelInPlural('Partenaires');
    }

    public function configureFields(string $pageName): iterable
    {
        yield ImageField::new('image')->setBasePath('uploads/partenaires')->setUploadDir('public/uploads/partenaires')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')->setRequired(false)->hideOnIndex();
        yield TextField::new('nom');
        yield TextField::new('metier', 'Métier');
        yield TextareaField::new('description')->hideOnIndex();
        yield UrlField::new('lien')->setRequired(false)->hideOnIndex();
        yield BooleanField::new('visible');
        yield AssociationField::new('reductions', 'Codes')->onlyOnIndex();
    }
}
