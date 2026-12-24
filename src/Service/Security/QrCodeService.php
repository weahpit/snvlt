<?php

namespace App\Service\Security;

/**
 * Génère un QR code en data URI pour le QR d'enrôlement TOTP.
 * Compatible avec les versions majeures 4, 5 et 6 d'endroid/qr-code déjà installé.
 * Retourne null si aucune génération n'est possible (le template affiche alors la clé manuelle).
 */
class QrCodeService
{
    public function dataUri(string $data): ?string
    {
        $qrClass = 'Endroid\\QrCode\\QrCode';
        $writerClasses = [
            'Endroid\\QrCode\\Writer\\SvgWriter',
            'Endroid\\QrCode\\Writer\\PngWriter',
        ];

        if (class_exists($qrClass)) {
            foreach ($writerClasses as $writerClass) {
                if (!class_exists($writerClass)) {
                    continue;
                }
                try {
                    $qrCode = $this->buildQrCode($qrClass, $data);
                    if ($qrCode === null) {
                        continue;
                    }
                    $writer = new $writerClass();
                    $result = $writer->write($qrCode);
                    $uri = $this->extractDataUri($result);
                    if ($uri !== null) {
                        return $uri;
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }
        }

        // Dernier recours : API Builder d'endroid/qr-code 4.x.
        try {
            $builderClass = 'Endroid\\QrCode\\Builder\\Builder';
            if (class_exists($builderClass)) {
                $writerClass = class_exists('Endroid\\QrCode\\Writer\\SvgWriter')
                    ? 'Endroid\\QrCode\\Writer\\SvgWriter'
                    : 'Endroid\\QrCode\\Writer\\PngWriter';
                if (class_exists($writerClass)) {
                    $builder = $builderClass::create()
                        ->writer(new $writerClass())
                        ->writerOptions([])
                        ->data($data)
                        ->size(300)
                        ->margin(10)
                        ->validateResult(false);
                    $result = $builder->build();
                    $uri = $this->extractDataUri($result);
                    if ($uri !== null) {
                        return $uri;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Aucune génération possible : la clé manuelle reste disponible.
        }

        return null;
    }

    private function buildQrCode(string $qrClass, string $data): ?object
    {
        // endroid/qr-code 6.x : constructeur public avec arguments nommés.
        try {
            $method = new \ReflectionMethod($qrClass, '__construct');
            if ($method->isPublic() && $method->getNumberOfParameters() > 0) {
                return new $qrClass(data: $data, size: 300, margin: 10);
            }
        } catch (\Throwable $e) {
            // On essaie l'API statique ci-dessous.
        }

        // endroid/qr-code 5.x : QrCode::create(...).
        try {
            if (method_exists($qrClass, 'create')) {
                return $qrClass::create($data)->setSize(300)->setMargin(10);
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    private function extractDataUri(mixed $result): ?string
    {
        if (is_object($result) && method_exists($result, 'getDataUri')) {
            $uri = $result->getDataUri();
            if (is_string($uri) && $uri !== '') {
                return $uri;
            }
        }

        return null;
    }
}
