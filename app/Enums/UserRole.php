<?php

namespace App\Enums;

/**
 * Roles del sistema AXVOS Inventory.
 *
 * Centraliza todos los nombres de rol como constantes tipadas.
 * Usar siempre UserRole::Admin->value en lugar de strings literales.
 */
enum UserRole: string
{
    case Admin           = 'Admin';
    case AuxiliarTI      = 'Auxiliar_TI';
    case AuxiliarActivos = 'Auxiliar_Activos';
    case GestorGeneral   = 'Gestor_General';
    case Aprobador       = 'Aprobador';
    case Auditor         = 'Auditor';

    /** Roles que reciben alertas operativas (asignaciones, actas). */
    public static function operationalRecipients(): array
    {
        return [self::Admin->value, self::AuxiliarTI->value];
    }

    /** Roles que reciben alertas de seguridad (bloqueos, 2FA). */
    public static function securityRecipients(): array
    {
        return [self::Admin->value];
    }

    /** Roles que requieren 2FA por defecto. */
    public static function requireTwoFactor(): array
    {
        return [self::Admin->value, self::Aprobador->value];
    }
}
