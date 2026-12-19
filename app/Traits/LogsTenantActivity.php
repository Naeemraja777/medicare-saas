<?php
namespace App\Traits;
use Spatie\Activitylog\Contracts\Activity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
trait LogsTenantActivity
{
    use LogsActivity;
    public function getActivityLogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
    public function beforeActivityLogged(Activity $activity,string $eventName):void{
        $activity->setAttribute(
            'tenant_id',
            $this->tenant_id ?? auth()->user()?->tenant_id
        );

    }
}



