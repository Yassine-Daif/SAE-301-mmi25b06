<?php

namespace App\Controller\Admin;

use App\Entity\MessageContact;
use App\Repository\MessageContactRepository;
use App\Service\Notificateur;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Messages du formulaire de contact. Le gérant les lit (ouvrir un message le marque lu)
 * et répond depuis la page « Répondre » : la réponse part par e-mail et reste notée sous le message.
 *
 * @extends AbstractCrudController<MessageContact>
 */
class MessageContactCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return MessageContact::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Message')
            ->setEntityLabelInPlural('Messages')
            ->setPageTitle(Crud::PAGE_DETAIL, static fn (MessageContact $m) => 'Message de '.$m->getNom())
            ->setDefaultSort(['lu' => 'ASC', 'envoyeLe' => 'DESC'])
            ->setSearchFields(['nom', 'email', 'message']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('lu')->add('sujet');
    }

    public function configureActions(Actions $actions): Actions
    {
        $repondre = Action::new('repondre', 'Répondre', 'fa fa-reply')->linkToCrudAction('repondre')->asPrimaryAction();
        $boite = Action::new('boite', 'Boîte de réception', 'fa fa-inbox')->linkToCrudAction('boite')->createAsGlobalAction();

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $repondre)
            ->add(Crud::PAGE_INDEX, $boite)
            ->add(Crud::PAGE_DETAIL, $repondre);
    }

    public function configureFields(string $pageName): iterable
    {
        yield BooleanField::new('lu', 'Lu')->renderAsSwitch(false);
        yield DateTimeField::new('envoyeLe', 'Reçu le')->setFormat('d/MM/yyyy HH:mm');
        yield TextField::new('nom');
        yield EmailField::new('email', 'E-mail');
        yield ChoiceField::new('sujet')->setChoices(MessageContact::SUJETS);
        yield TextareaField::new('message')->setMaxLength(Crud::PAGE_INDEX === $pageName ? 80 : 3000);
        yield DateTimeField::new('reponduLe', 'Répondu le')->setFormat('d/MM/yyyy HH:mm');
        yield TextareaField::new('reponse', 'Réponse envoyée')->onlyOnDetail();
    }

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** Ouvrir un message le marque comme lu. */
    public function detail(AdminContext $context): KeyValueStore|Response
    {
        $message = $context->getEntity()->getInstance();
        if ($message instanceof MessageContact && !$message->isLu()) {
            $message->setLu(true);
            $this->em->flush();
        }

        return parent::detail($context);
    }

    #[AdminRoute('/{id}/repondre', name: 'repondre', options: ['methods' => ['GET', 'POST']])]
    public function repondre(MessageContact $message, Request $request, Notificateur $notificateur): Response
    {
        $erreur = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('repondre'.$message->getId(), $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $texte = trim($request->getPayload()->getString('reponse'));
            if (mb_strlen($texte) < 5) {
                $erreur = 'Écrivez une réponse (5 caractères au moins).';
            } else {
                $message->repondre($texte);
                $this->em->flush();
                $notificateur->envoyer($message->getEmail(), 'Réponse de Chou\'zy : '.$message->getSujetLibelle(), 'reponse_contact', ['message' => $message]);
                $this->addFlash('success', 'Réponse envoyée à '.$message->getEmail().'.');
                if ('boite' === $request->getPayload()->getString('retour')) {
                    return $this->redirectToRoute('admin_message_contact_boite', ['id' => $message->getId(), 'filtre' => 'repondus']);
                }

                return $this->redirectToRoute('admin_message_contact_detail', ['entityId' => $message->getId()]);
            }
        }
        $message->setLu(true);
        $this->em->flush();

        return $this->render('admin/repondre.html.twig', ['message' => $message, 'erreur' => $erreur], new Response(status: $erreur ? 422 : 200));
    }

    /**
     * Boîte de réception : la liste à gauche, le message ouvert à droite avec la réponse en dessous.
     * Par défaut elle montre les messages sans réponse, du plus ancien au plus récent : le plus urgent en haut.
     */
    #[AdminRoute('/boite', name: 'boite', options: ['methods' => ['GET']])]
    public function boite(Request $request, MessageContactRepository $repository): Response
    {
        $filtre = $request->query->getString('filtre', 'a_traiter');
        $qb = $repository->createQueryBuilder('m');
        match ($filtre) {
            'repondus' => $qb->andWhere('m.reponse IS NOT NULL')->orderBy('m.reponduLe', 'DESC'),
            'tous' => $qb->orderBy('m.envoyeLe', 'DESC'),
            default => $qb->andWhere('m.reponse IS NULL')->orderBy('m.envoyeLe', 'ASC'),
        };
        $messages = $qb->getQuery()->getResult();

        $ouvert = $request->query->getInt('id') ? $repository->find($request->query->getInt('id')) : ($messages[0] ?? null);
        if ($ouvert && !$ouvert->isLu()) {
            $ouvert->setLu(true);
            $this->em->flush();
        }

        return $this->render('admin/boite.html.twig', [
            'messages' => $messages,
            'ouvert' => $ouvert,
            'filtre' => $filtre,
            'aTraiter' => $repository->count(['reponse' => null]),
        ]);
    }
}
