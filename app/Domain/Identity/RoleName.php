<?php

namespace App\Domain\Identity;

enum RoleName: string
{
    case SuperAdmin = 'super-admin';
    case Admin = 'admin';
    case CatalogManager = 'catalog-manager';
    case SupportAgent = 'support-agent';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Admin => 'Admin',
            self::CatalogManager => 'Catalog manager',
            self::SupportAgent => 'Support agent',
            self::Customer => 'Customer',
        };
    }
}
