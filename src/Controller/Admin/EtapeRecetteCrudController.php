<?php

namespace App\Controller\Admin;

use App\Entity\EtapeRecette;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Formulaire d'une étape, affiché à l'intérieur de la recette (pas d'entrée dans le menu).
 *
 * @extends AbstractCrudController<EtapeRecette>
 */
class EtapeRecetteCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return EtapeRecette::class;
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('ordre');
        yield TextareaField::new('texte', 'Consigne (mode apprenti)');
        yield TextareaField::new('texteDuo', 'Consigne simplifiée (mode duo)')->setRequired(false);
        yield TextareaField::new('ingredients', 'Ingrédients de l\'étape')->setRequired(false)->setHelp('Un par ligne.');
        yield IntegerField::new('minuteurSecondes', 'Minuteur (secondes)')->setRequired(false);
        yield TextField::new('astuce')->setRequired(false);
        yield TextField::new('media', 'Image ou vidéo')->setRequired(false);
        yield BooleanField::new('aideAdulte', 'Un adulte aide')->renderAsSwitch(false);
    }
}
