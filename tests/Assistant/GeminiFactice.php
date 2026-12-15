<?php

namespace App\Tests\Assistant;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/** Remplace l'API Gemini pendant les tests (config/packages/assistant.yaml) et garde les requêtes reçues. */
final class GeminiFactice
{
    /** @var list<array{methode: string, url: string, options: array<string, mixed>}> */
    public static array $requetes = [];

    public static ?MockResponse $suivante = null;

    public static function reinitialiser(): void
    {
        self::$requetes = [];
        self::$suivante = null;
    }

    /** Prépare la prochaine réponse de Gemini : le texte que le modèle aurait écrit. */
    public static function repondra(string $texte, int $code = 200): void
    {
        self::$suivante = new MockResponse(json_encode([
            'candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $texte]]], 'finishReason' => 'STOP']],
        ]), ['http_code' => $code]);
    }

    public static function echouera(int $code): void
    {
        self::$suivante = new MockResponse('{"error":{"code":'.$code.'}}', ['http_code' => $code]);
    }

    /** @return array<string, mixed> le corps JSON de la dernière requête envoyée */
    public static function dernierCorps(): array
    {
        return json_decode(end(self::$requetes)['options']['body'], true);
    }

    public function __invoke(string $methode, string $url, array $options = []): ResponseInterface
    {
        self::$requetes[] = ['methode' => $methode, 'url' => $url, 'options' => $options];
        $reponse = self::$suivante ?? new MockResponse(json_encode([
            'candidates' => [['content' => ['parts' => [['text' => '{"reponse":"Bonjour !","lien":"aucun"}']]]]],
        ]));
        self::$suivante = null;

        return $reponse;
    }
}
