<?php

namespace SaasyKit\CatalogInstaller\Filament\Admin\Resources\Modules\Pages;

use App\Filament\ListDefaults;
use Exception;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use SaasyKit\CatalogInstaller\Filament\Admin\Resources\Modules\ModuleResource;
use SaasyKit\CatalogInstaller\Services\ModuleInstallerService;

class ListModules extends ListRecords
{
    use ListDefaults;

    protected static string $resource = ModuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadModuleZip')
                ->label(__('Upload Module ZIP'))
                ->form([
                    FileUpload::make('zip')
                        ->disk('local')
                        ->directory('module_uploads')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $path = $data['zip'];

                    /** @var ModuleInstallerService $installer */
                    $installer = app(ModuleInstallerService::class);

                    try {
                        $result = $installer->installFromStoragePath($path);

                        Notification::make()
                            ->title(__('Module installed'))
                            ->body($result['message'] ?? __('Installed'))
                            ->success()
                            ->send();
                    } catch (Exception $e) {
                        Notification::make()
                            ->title(__('Module installation failed'))
                            ->body($e->getMessage())
                            ->danger()
                            ->send();

                        // stop here, avoid redirect so user sees the notification
                        return;
                    }

                    // Redirect to the resource index (reloads the page to show updated table)
                    $this->redirect(static::getResource()::getUrl('index'));
                }),
        ];
    }
}
