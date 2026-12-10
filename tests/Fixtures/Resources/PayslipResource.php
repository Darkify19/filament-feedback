<?php

namespace CarlJanzell\FilamentFeedback\Tests\Fixtures\Resources;

use CarlJanzell\FilamentFeedback\Tests\Fixtures\Models\User;
use Filament\Resources\Resource;

/**
 * A resource without pages, as one managed only through relation managers: it has no route
 * for moduleFromRoute() to see, so a "payslips" module can only find its icon by slug.
 */
class PayslipResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'payslips';

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-banknotes';
    }

    public static function getPages(): array
    {
        return [];
    }
}
