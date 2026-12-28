<?php

namespace App\Domain\Identity;

enum PermissionName: string
{
    case CatalogView = 'catalog.view';
    case CatalogManage = 'catalog.manage';
    case CatalogDelete = 'catalog.delete';
    case OrdersPlace = 'orders.place';
    case OrdersViewOwn = 'orders.view-own';
    case OrdersViewAny = 'orders.view-any';
    case SupportOpen = 'support.open';
    case SupportHandle = 'support.handle';
    case UsersView = 'users.view';
    case UsersManage = 'users.manage';
    case RolesManage = 'roles.manage';
    case QueuesManage = 'queues.manage';
    case ArchitectureView = 'architecture.view';

    public function label(): string
    {
        return match ($this) {
            self::CatalogView => 'View the catalogue',
            self::CatalogManage => 'Manage stock and catalogue',
            self::CatalogDelete => 'Delete products',
            self::OrdersPlace => 'Place an order',
            self::OrdersViewOwn => 'View own orders',
            self::OrdersViewAny => 'View every order',
            self::SupportOpen => 'Open a support chat',
            self::SupportHandle => 'Handle support chats',
            self::UsersView => 'View roles and users',
            self::UsersManage => 'Manage users and account access',
            self::RolesManage => 'Manage role permissions',
            self::QueuesManage => 'Run queued jobs',
            self::ArchitectureView => 'View the architecture showcase',
        };
    }
}
