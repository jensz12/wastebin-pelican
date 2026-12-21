<?php

namespace Jens\WastebinUploader\Providers;

use App\Enums\HeaderActionPosition;
use App\Filament\Server\Pages\Console;
use Illuminate\Support\ServiceProvider;
use Jens\WastebinUploader\Filament\Components\Actions\UploadLogsAction;

class WastebinUploaderPluginProvider extends ServiceProvider
{
    public function register(): void
    {
        Console::registerCustomHeaderActions(HeaderActionPosition::Before, UploadLogsAction::make());
    }

    public function boot(): void {}
}
