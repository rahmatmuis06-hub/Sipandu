<?php

namespace App\Observers;

use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ModelActivityObserver
{
    public function created(Model $model): void
    {
        if (!$this->shouldLog()) {
            return;
        }

        $module = ActivityLogger::inferModuleFromModel($model);
        $modelName = ActivityLogger::inferModelDisplayName($model);
        $label = ActivityLogger::resolveSubjectLabel($model);

        ActivityLogger::record(
            'created',
            $module,
            "Menambah {$modelName}: {$label}",
            [
                'subject' => $model,
                'subject_label' => $label,
                'changes' => [
                    'data' => ActivityLogger::buildSnapshot($model),
                ],
            ]
        );
    }

    public function updated(Model $model): void
    {
        if (!$this->shouldLog()) {
            return;
        }

        $diff = ActivityLogger::buildUpdateDiff($model);
        if ($diff === []) {
            return;
        }

        $action = ActivityLogger::detectSemanticUpdateAction($diff);
        $module = ActivityLogger::inferModuleFromModel($model);
        $modelName = ActivityLogger::inferModelDisplayName($model);
        $label = ActivityLogger::resolveSubjectLabel($model);

        $verb = match ($action) {
            'approved' => 'Menyetujui',
            'rejected' => 'Menolak',
            'cancelled' => 'Membatalkan',
            default => 'Mengubah',
        };

        ActivityLogger::record(
            $action,
            $module,
            "{$verb} {$modelName}: {$label}",
            [
                'subject' => $model,
                'subject_label' => $label,
                'changes' => [
                    'diff' => $diff,
                ],
            ]
        );
    }

    public function deleted(Model $model): void
    {
        if (!$this->shouldLog()) {
            return;
        }

        $isForceDelete = method_exists($model, 'isForceDeleting') && $model->isForceDeleting();
        $verb = $isForceDelete ? 'Menghapus permanen' : 'Menghapus';

        $module = ActivityLogger::inferModuleFromModel($model);
        $modelName = ActivityLogger::inferModelDisplayName($model);
        $label = ActivityLogger::resolveSubjectLabel($model);

        ActivityLogger::record(
            'deleted',
            $module,
            "{$verb} {$modelName}: {$label}",
            [
                'subject' => $model,
                'subject_label' => $label,
                'changes' => [
                    'deleted' => ActivityLogger::buildSnapshot($model),
                ],
            ]
        );
    }

    public function restored(Model $model): void
    {
        if (!$this->shouldLog()) {
            return;
        }

        $module = ActivityLogger::inferModuleFromModel($model);
        $modelName = ActivityLogger::inferModelDisplayName($model);
        $label = ActivityLogger::resolveSubjectLabel($model);

        ActivityLogger::record(
            'restored',
            $module,
            "Memulihkan {$modelName}: {$label}",
            [
                'subject' => $model,
                'subject_label' => $label,
                'changes' => [
                    'restored' => ActivityLogger::buildSnapshot($model),
                ],
            ]
        );
    }

    private function shouldLog(): bool
    {
        if (ActivityLogger::isSilenced()) {
            return false;
        }

        if (app()->runningInConsole() && !app()->runningUnitTests()) {
            return false;
        }

        return Auth::check();
    }
}
