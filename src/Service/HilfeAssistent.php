<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;

class HilfeAssistent
{
    private const UNBEKANNT = 'Das weiß ich leider nicht. Frag bitte einen Admin.';

    public function __construct(
        private CacheInterface $cache,
        #[Autowire(env: 'OLLAMA_URL')] private string $url,
        #[Autowire(env: 'OLLAMA_CHAT_MODELL')] private string $chatModell,
        #[Autowire(env: 'OLLAMA_EMBED_MODELL')] private string $embedModell,
        #[Autowire('%kernel.project_dir%/wissen/hilfe.md')] private string $datei,
        #[Autowire('%app.aufbewahrung_tage%')] private int $aufbewahrungTage,
    ) {
    }

    public function antworten(string $frage): string
    {
        $kontext = implode("\n\n", $this->suchen($frage));

        $antwort = $this->ollama('/api/chat', [
            'model' => $this->chatModell,
            'stream' => false,
            'options' => ['temperature' => 0, 'num_ctx' => 4096, 'num_predict' => 300],
            'messages' => [
                ['role' => 'system', 'content' => 'Du bist der Hilfe-Assistent der Web-App "Stage Staff". '
                    .'Antworte kurz, auf Deutsch und in Du-Form. Verwende ausschließlich den KONTEXT. '
                    .'Die Frage kann anders formuliert sein als der KONTEXT: Achte auf den Sinn. '
                    .'Sagt der KONTEXT, dass etwas nicht geht oder es eine Funktion nicht gibt, ist das auch eine Antwort: '
                    .'Sag das und nenne, was man stattdessen tun kann. '
                    .'Nur wenn der KONTEXT gar nichts zum Thema der Frage enthält, antworte genau: "'.self::UNBEKANNT."\"\n\nKONTEXT:\n".$kontext],
                ['role' => 'user', 'content' => $frage],
            ],
        ]);

        return trim($antwort['message']['content']);
    }

    private function suchen(string $frage, int $anzahl = 3): array
    {
        $text = str_replace('{aufbewahrung_tage}', (string) $this->aufbewahrungTage, (string) file_get_contents($this->datei));
        $abschnitte = preg_split('/^(?=## )/m', $text, -1, PREG_SPLIT_NO_EMPTY);

        $vektoren = $this->cache->get(
            'wissen_'.hash('sha256', $this->embedModell.$text),
            fn (): array => $this->embed($abschnitte),
        );
        $frageVektor = $this->embed([$frage])[0];

        $punkte = array_map(fn (array $v): float => $this->aehnlichkeit($frageVektor, $v), $vektoren);
        arsort($punkte);

        return array_map(
            fn (int $i): string => $abschnitte[$i],
            array_slice(array_keys($punkte), 0, $anzahl),
        );
    }

    private function embed(array $texte): array
    {
        return $this->ollama('/api/embed', ['model' => $this->embedModell, 'input' => $texte])['embeddings'];
    }

    private function ollama(string $pfad, array $daten): array
    {
        $curl = curl_init($this->url.$pfad);
        curl_setopt_array($curl, [
            CURLOPT_POSTFIELDS => json_encode($daten, \JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 120,
        ]);
        $antwort = curl_exec($curl);

        if ($antwort === false || curl_getinfo($curl, \CURLINFO_RESPONSE_CODE) !== 200) {
            throw new \RuntimeException('Ollama-Fehler: '.(curl_error($curl) ?: $antwort));
        }

        return json_decode($antwort, true, flags: \JSON_THROW_ON_ERROR);
    }

    private function aehnlichkeit(array $a, array $b): float
    {
        $ab = $aa = $bb = 0.0;
        foreach ($a as $i => $wert) {
            $ab += $wert * $b[$i];
            $aa += $wert ** 2;
            $bb += $b[$i] ** 2;
        }

        return $ab / (sqrt($aa * $bb) ?: 1.0);
    }
}
