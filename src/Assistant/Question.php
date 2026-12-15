<?php

namespace App\Assistant;

use Symfony\Component\Validator\Constraints as Assert;

/** Ce que la fenêtre de l'assistant envoie : la question, l'univers de la page et les derniers échanges. */
final class Question
{
    public const UNIVERS = ['enfants', 'grands'];

    /** @param list<array{role: 'visiteur'|'chouzy', texte: string}> $historique */
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 300)]
        public readonly string $question = '',
        #[Assert\Choice(choices: self::UNIVERS)]
        public readonly string $univers = 'grands',
        #[Assert\Count(max: 6)]
        #[Assert\All(new Assert\Collection([
            'role' => [new Assert\NotBlank(), new Assert\Choice(choices: ['visiteur', 'chouzy'])],
            'texte' => [new Assert\NotBlank(), new Assert\Type('string'), new Assert\Length(max: 800)],
        ]))]
        public readonly array $historique = [],
    ) {
    }
}
