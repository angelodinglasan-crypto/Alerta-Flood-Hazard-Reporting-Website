<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class AdvisoryTranslationService
{
    /**
     * @return array{title:string,message:string,detected_language:string}
     */
    public function translatePair(
        string $title,
        string $message,
        ?string $sourceLanguage = null,
    ): array {
        $title = trim($title);
        $message = trim($message);
        $detectedLanguage = $sourceLanguage ?: $this->detectLanguage($title.' '.$message);
        $targetLanguage = $detectedLanguage === 'fil' ? 'en' : 'fil';

        return [
            'title' => $this->translate($title, $targetLanguage, $detectedLanguage),
            'message' => $this->translate($message, $targetLanguage, $detectedLanguage),
            'detected_language' => $detectedLanguage,
        ];
    }

    public function detectLanguage(string $text): string
    {
        $sample = mb_strtolower(trim($text));
        if ($sample === '') {
            return 'en';
        }

        $filipinoMarkers = [
            'ang ', 'ng ', 'sa ', 'mga ', 'para ', 'nang ', 'ay ', 'ngay', 'mula ',
            'may ', 'wala ', 'hindi ', 'paki', 'bawal', 'ligtas', 'babala', 'pinapayuhan',
            'manatili', 'pag-', 'lungsod', 'residente',
        ];
        $filipinoHits = 0;

        foreach ($filipinoMarkers as $marker) {
            if (str_contains($sample, $marker)) {
                $filipinoHits++;
            }
        }

        return $filipinoHits >= 2 ? 'fil' : 'en';
    }

    public function translate(string $text, string $targetLanguage, ?string $sourceLanguage = null): string
    {
        $text = trim($text);
        if ($text === '') {
            return '';
        }

        $provider = (string) config('services.translation.provider', 'google');

        try {
            if ($provider === 'libretranslate') {
                return $this->translateWithLibreTranslate($text, $targetLanguage, $sourceLanguage);
            }
            if ($provider === 'mymemory') {
                return $this->translateWithMyMemory($text, $targetLanguage, $sourceLanguage);
            }

            return $this->translateWithGoogle($text, $targetLanguage, $sourceLanguage);
        } catch (ConnectionException|RequestException|\RuntimeException $exception) {
            if ($provider !== 'libretranslate') {
                try {
                    return $this->translateWithMyMemory($text, $targetLanguage, $sourceLanguage);
                } catch (ConnectionException|RequestException|\RuntimeException) {
                    try {
                        return $this->translateWithLibreTranslate($text, $targetLanguage, $sourceLanguage);
                    } catch (ConnectionException|RequestException|\RuntimeException) {
                        throw new \RuntimeException(
                            'Translation is temporarily unavailable. Review the content and retry.',
                        );
                    }
                }
            }

            throw new \RuntimeException(
                'Translation is temporarily unavailable. Review the content and retry.',
            );
        }
    }

    private function translateWithGoogle(
        string $text,
        string $targetLanguage,
        ?string $sourceLanguage,
    ): string {
        $apiKey = (string) config('services.translation.google_api_key');
        if ($apiKey === '') {
            throw new \RuntimeException('Google Translation API key is not configured.');
        }

        $payload = [
            'q' => $text,
            'target' => $targetLanguage,
            'format' => 'text',
        ];
        if ($sourceLanguage !== null) {
            $payload['source'] = $sourceLanguage;
        }

        $response = Http::connectTimeout(3)
            ->timeout(8)
            ->post('https://translation.googleapis.com/language/translate/v2', $payload + ['key' => $apiKey])
            ->throw();

        $translated = data_get($response->json(), 'data.translations.0.translatedText');
        if (! is_string($translated) || trim($translated) === '') {
            throw new \RuntimeException('The translation service returned an empty result.');
        }

        return trim($translated);
    }

    private function translateWithMyMemory(
        string $text,
        string $targetLanguage,
        ?string $sourceLanguage,
    ): string {
        $source = $sourceLanguage === 'fil' ? 'tl' : ($sourceLanguage === 'en' ? 'en' : 'auto');
        $target = $targetLanguage === 'fil' ? 'tl' : 'en';

        $query = [
            'q' => $text,
            'langpair' => $source === 'auto' ? 'en|'.$target : $source.'|'.$target,
        ];
        $email = (string) config('services.translation.mymemory_email');
        if ($email !== '') {
            $query['de'] = $email;
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->get((string) config('services.translation.mymemory_url'), $query)
            ->throw();

        $translated = data_get($response->json(), 'responseData.translatedText');
        if (! is_string($translated) || trim($translated) === '' || str_contains(strtolower(trim($translated)), 'please sign up')) {
            throw new \RuntimeException('The translation service returned an empty result.');
        }

        return trim($translated);
    }

    private function translateWithLibreTranslate(
        string $text,
        string $targetLanguage,
        ?string $sourceLanguage,
    ): string {
        $payload = [
            'q' => $text,
            'source' => $sourceLanguage ?: 'auto',
            'target' => $targetLanguage,
            'format' => 'text',
        ];
        $apiKey = (string) config('services.translation.libretranslate_api_key');
        if ($apiKey !== '') {
            $payload['api_key'] = $apiKey;
        }

        $response = Http::connectTimeout(3)
            ->timeout(10)
            ->post((string) config('services.translation.libretranslate_url'), $payload)
            ->throw();

        $translated = data_get($response->json(), 'translatedText');
        if (! is_string($translated) || trim($translated) === '') {
            throw new \RuntimeException('The translation service returned an empty result.');
        }

        return trim($translated);
    }
}
