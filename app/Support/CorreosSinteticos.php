<?php

namespace App\Support;

final class CorreosSinteticos
{
    public const DOMINIO_QA_DEFECTO = 'qa.agroruta.test';

    /** @var list<string> */
    private const SUFIJOS_RESERVADOS = [
        '.test',
        '.invalid',
        '.example',
        '.localhost',
    ];

    public static function dominioQa(): string
    {
        $configurado = strtolower(trim((string) config('monitoring.qa_email_domain', self::DOMINIO_QA_DEFECTO)));

        return $configurado !== '' ? $configurado : self::DOMINIO_QA_DEFECTO;
    }

    public static function esCuentaQa(?string $correo): bool
    {
        $normalizado = self::normalizar($correo);
        if ($normalizado === '') {
            return false;
        }

        return str_ends_with($normalizado, '@'.self::dominioQa());
    }

    /**
     * Identifica direcciones reservadas RFC 2606 / QA a las que nunca debe
     * enviarse correo real por SMTP externo (Gmail).
     */
    public static function esSintetico(?string $correo): bool
    {
        $normalizado = self::normalizar($correo);
        if ($normalizado === '' || ! str_contains($normalizado, '@')) {
            return false;
        }

        if (self::esCuentaQa($normalizado)) {
            return true;
        }

        $dominio = substr($normalizado, (int) strrpos($normalizado, '@') + 1);
        foreach (self::SUFIJOS_RESERVADOS as $sufijo) {
            if (str_ends_with($dominio, $sufijo)) {
                return true;
            }
        }

        return false;
    }

    private static function normalizar(?string $correo): string
    {
        return strtolower(trim((string) $correo));
    }
}
