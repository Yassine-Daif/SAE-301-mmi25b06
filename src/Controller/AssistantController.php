<?php

namespace App\Controller;

use App\Assistant\Assistant;
use App\Assistant\AssistantIndisponible;
use App\Assistant\Question;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Point d'entrée de la fenêtre de l'assistant (templates/partials/_assistant.html.twig).
 * Il n'accepte que du JSON : un formulaire d'un autre site ne peut pas l'appeler sans que le navigateur demande l'accord.
 */
final class AssistantController extends AbstractController
{
    private const DESOLE = [
        'enfants' => "Oups, Chou'zy fait une petite pause gâteau ! Réessaie dans un moment ou demande à un grand.",
        'grands' => "L'assistant ne peut pas répondre pour le moment. Appelez l'atelier au 03 25 00 00 00 ou écrivez-nous depuis la page contact.",
    ];

    private const TROP = [
        'enfants' => "Tu as posé beaucoup de questions ! Chou'zy se repose un peu, reviens plus tard.",
        'grands' => "Vous avez atteint la limite de questions pour le moment. Réessayez un peu plus tard ou appelez l'atelier au 03 25 00 00 00.",
    ];

    #[Route('/assistant', name: 'app_assistant', methods: ['POST'], format: 'json')]
    public function repondre(
        #[MapRequestPayload(acceptFormat: 'json')] Question $question,
        Request $request,
        Assistant $assistant,
        #[Target('assistant')] RateLimiterFactoryInterface $parVisiteur,
        #[Target('assistant_jour')] RateLimiterFactoryInterface $parJour,
        LoggerInterface $logger,
    ): JsonResponse {
        $univers = $question->univers;
        if (!$parVisiteur->create($request->getClientIp())->consume()->isAccepted()
            || !$parJour->create('site')->consume()->isAccepted()) {
            return $this->json(['reponse' => self::TROP[$univers], 'lien' => null], 429);
        }

        try {
            return $this->json($assistant->repondre($question));
        } catch (AssistantIndisponible $e) {
            // Le message d'erreur ne contient pas la question du visiteur.
            $logger->warning('Assistant indisponible : {raison}', ['raison' => $e->getMessage()]);

            return $this->json(['reponse' => self::DESOLE[$univers], 'lien' => null], 503);
        }
    }
}
