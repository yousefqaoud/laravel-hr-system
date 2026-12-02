<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Employee = 'employee';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Roles allowed to manage departments and employees.
     *
     * @return array<int, self>
     */
    public static function management(): array
    {
        return [self::Admin, self::Manager];
    }
}
