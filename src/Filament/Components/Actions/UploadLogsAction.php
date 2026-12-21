<?php

namespace Jens\WastebinUploader\Filament\Components\Actions;

use App\Enums\SubuserPermission;
use App\Models\Server;
use Exception;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Size;
use Illuminate\Support\Facades\Http;

class UploadLogsAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'upload_logs_wastebin';
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Anyone who can see the console output may share it.
        $this->authorize(fn () => user()?->can(SubuserPermission::WebsocketConnect, Filament::getTenant()));

        $this->hiddenLabel();

        $this->tooltip(fn () => trans('wastebin-uploader::upload.upload_logs'));

        $this->icon('tabler-file-upload');

        $this->color('primary');

        $this->size(Size::ExtraLarge);

        $this->action(function () {
            /** @var Server $server */
            $server = Filament::getTenant();

            try {
                // Wings returns at most the last 100 lines of console output.
                $logs = Http::daemon($server->node)
                    ->get("/api/servers/{$server->uuid}/logs", ['size' => 100])
                    ->throw()
                    ->json('data');

                $logs = is_array($logs) ? implode(PHP_EOL, $logs) : (string) $logs;

                // Strip ANSI colour/control sequences so the paste is readable.
                $logs = preg_replace('/\x1B(?:\[[0-?]*[ -\/]*[@-~]|\][^\x07]*\x07|[@-Z\\\\-_])/', '', $logs);

                if (trim($logs) === '') {
                    Notification::make()
                        ->title(trans('wastebin-uploader::upload.upload_failed'))
                        ->body(trans('wastebin-uploader::upload.no_logs'))
                        ->warning()
                        ->send();

                    return;
                }

                $baseUrl = rtrim(config('wastebin-uploader.url'), '/');

                $payload = [
                    'text' => $logs,
                    'extension' => 'log',
                    'title' => trans('wastebin-uploader::upload.paste_title', [
                        'server' => $server->name,
                        'date' => now()->toDateTimeString(),
                    ]),
                    'burn_after_reading' => (bool) config('wastebin-uploader.burn_after_reading'),
                ];

                $expires = (int) config('wastebin-uploader.expires');
                if ($expires > 0) {
                    $payload['expires'] = $expires;
                }

                $path = Http::asJson()
                    ->acceptJson()
                    ->timeout(15)
                    ->connectTimeout(5)
                    ->post("$baseUrl/", $payload)
                    ->throw()
                    ->json('path');

                if (!is_string($path) || $path === '') {
                    throw new Exception('Wastebin did not return a paste path.');
                }

                $url = $baseUrl . '/' . ltrim($path, '/');

                Notification::make()
                    ->title(trans('wastebin-uploader::upload.uploaded'))
                    ->body($url)
                    ->actions([
                        Action::make('open')
                            ->label(trans('wastebin-uploader::upload.open'))
                            ->url($url, shouldOpenInNewTab: true),
                    ])
                    ->persistent()
                    ->success()
                    ->send();
            } catch (Exception $exception) {
                report($exception);

                Notification::make()
                    ->title(trans('wastebin-uploader::upload.upload_failed'))
                    ->body($exception->getMessage())
                    ->danger()
                    ->send();
            }
        });
    }
}
