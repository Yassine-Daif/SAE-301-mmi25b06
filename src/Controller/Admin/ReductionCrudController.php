<?php

namespace App\Controller\Admin;

use App\Entity\Reduction;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Reduction> */
class ReductionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Reduction::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Réduction')
            ->setEntityLabelInPlural('Réductions et codes');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('libelle', 'Libellé');
        yield ChoiceField::new('regle', 'Règle')->setChoices(Reduction::REGLES)
            ->setHelp('« 2e enfant » s\'applique tout seul. Un code doit être saisi par le client.');
        yield TextField::new('code')->setRequired(false);
        yield ChoiceField::new('mode')->setChoices(Reduction::MODES);
        yield IntegerField::new('valeur')->setHelp('En pourcentage (10 = 10 %), ou en centimes pour un montant (500 = 5 €).')->hideOnIndex();
        yield TextField::new('valeurLibelle', 'Valeur')->onlyOnIndex();
        yield DateTimeField::new('dateFin', 'Valable jusqu\'au')->setRequired(false);
        yield IntegerField::new('utilisationsMax', 'Utilisations max')->setRequired(false)->hideOnIndex();
        yield IntegerField::new('utilisations')->hideOnForm();
        yield AssociationField::new('partenaire')->hideOnIndex();
        yield BooleanField::new('actif');
    }
}
