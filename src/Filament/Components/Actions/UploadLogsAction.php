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
    /**
     * Most characters sent from the browser. Livewire rejects requests over 1 MB,
     * so longer console output is trimmed to its newest lines.
     */
    public const MAX_CHARS = 800000;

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

        // Take everything the console in the browser shows. Pelican's console (v1.0.0+)
        // has a download button that builds the whole scrollback as plain text; we press
        // it, catch the file it builds instead of letting it download, and hand the text
        // to the action. Without that button the action falls back to asking Wings.
        $name = static::getDefaultName();
        $max = self::MAX_CHARS;

        $this->alpineClickHandler(<<<JS
            (async () => {
                let text = null;
                const button = document.getElementById('console-download');
                if (button) {
                    const createObjectURL = URL.createObjectURL;
                    const anchorClick = HTMLAnchorElement.prototype.click;
                    let blob = null;
                    URL.createObjectURL = (b) => { blob = b; return 'about:blank'; };
                    HTMLAnchorElement.prototype.click = function () {};
                    try { button.click(); } catch (e) {} finally {
                        URL.createObjectURL = createObjectURL;
                        HTMLAnchorElement.prototype.click = anchorClick;
                    }
                    if (blob) {
                        try { text = await blob.text(); } catch (e) { text = null; }
                    }
                }
                if (text && text.length > {$max}) {
                    text = text.slice(-{$max});
                    text = text.slice(text.indexOf('\\n') + 1);
                }
                \$wire.mountAction('{$name}', text && text.trim() ? { text: text } : {});
            })()
            JS);

        $this->action(function (array $arguments) {
            /** @var Server $server */
            $server = Filament::getTenant();

            try {
                $logs = $arguments['text'] ?? null;

                if (!is_string($logs) || trim($logs) === '') {
                    // Wings returns at most the last 100 lines of console output.
                    $logs = Http::daemon($server->node)
                        ->get("/api/servers/{$server->uuid}/logs", ['size' => 100])
                        ->throw()
                        ->json('data');

                    $logs = is_array($logs) ? implode(PHP_EOL, $logs) : (string) $logs;
                }

                $logs = mb_substr($logs, -self::MAX_CHARS);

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
