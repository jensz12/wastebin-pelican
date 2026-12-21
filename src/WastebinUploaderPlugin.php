<?php

namespace Jens\WastebinUploader;

use App\Contracts\Plugins\HasPluginSettings;
use App\Traits\EnvironmentWriterTrait;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Panel;

class WastebinUploaderPlugin implements HasPluginSettings, Plugin
{
    use EnvironmentWriterTrait;

    public const EXPIRY_OPTIONS = [600, 3600, 86400, 604800, 2592000, 31536000, 0];

    public function getId(): string
    {
        return 'wastebin-uploader';
    }

    public function register(Panel $panel): void {}

    public function boot(Panel $panel): void {}

    public function getSettingsFormData(): array
    {
        return config('wastebin-uploader');
    }

    public function getSettingsForm(): array
    {
        $expiryOptions = [];
        foreach (self::EXPIRY_OPTIONS as $seconds) {
            $expiryOptions[$seconds] = trans("wastebin-uploader::upload.expiry.$seconds");
        }

        return [
            TextInput::make('url')
                ->label(trans('wastebin-uploader::upload.url'))
                ->hintIcon('tabler-question-mark')
                ->hintIconTooltip(trans('wastebin-uploader::upload.url_hint'))
                ->url()
                ->required(),
            Select::make('expires')
                ->label(trans('wastebin-uploader::upload.expires'))
                ->options($expiryOptions)
                ->selectablePlaceholder(false)
                ->required(),
            Toggle::make('burn_after_reading')
                ->label(trans('wastebin-uploader::upload.burn_after_reading'))
                ->hintIcon('tabler-question-mark')
                ->hintIconTooltip(trans('wastebin-uploader::upload.burn_after_reading_hint'))
                ->inline(false),
        ];
    }

    public function saveSettings(array $data): void
    {
        $this->writeToEnvironment([
            'WASTEBIN_UPLOADER_URL' => rtrim($data['url'], '/'),
            'WASTEBIN_UPLOADER_EXPIRES' => (int) $data['expires'],
            'WASTEBIN_UPLOADER_BURN_AFTER_READING' => (bool) $data['burn_after_reading'],
        ]);

        Notification::make()
            ->title(trans('wastebin-uploader::upload.notifications.settings_saved'))
            ->success()
            ->send();
    }
}
