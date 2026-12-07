<?php

namespace App\Services\Legal;

use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class LegalDocumentService
{
    public const DOCUMENT_TERMS = 'terms';

    public const DOCUMENT_PRIVACY = 'privacy';

    /** @return array{document: string, version: string, title: string, content: string, updated_label: string} */
    public function document(string $document): array
    {
        $document = strtolower(trim($document));

        $meta = match ($document) {
            self::DOCUMENT_TERMS => [
                'title' => 'Terms of Service',
                'version' => (string) config('legal.terms_version'),
                'file' => 'terms.md',
            ],
            self::DOCUMENT_PRIVACY => [
                'title' => 'Privacy Policy',
                'version' => (string) config('legal.privacy_version'),
                'file' => 'privacy.md',
            ],
            default => throw ValidationException::withMessages([
                'document' => ['Unknown legal document.'],
            ]),
        };

        $path = resource_path('legal/'.$meta['file']);
        $template = File::exists($path) ? File::get($path) : '';

        $content = str_replace(
            ['{{app_name}}', '{{version}}', '{{support_email}}'],
            [
                (string) config('legal.app_name'),
                $meta['version'],
                (string) config('legal.support_email'),
            ],
            $template,
        );

        return [
            'document' => $document,
            'version' => $meta['version'],
            'title' => $meta['title'],
            'content' => trim($content),
            'updated_label' => 'December 2026',
        ];
    }

    /** @return array{terms_version: string, privacy_version: string, app_name: string} */
    public function summary(): array
    {
        return [
            'terms_version' => (string) config('legal.terms_version'),
            'privacy_version' => (string) config('legal.privacy_version'),
            'app_name' => (string) config('legal.app_name'),
        ];
    }
}