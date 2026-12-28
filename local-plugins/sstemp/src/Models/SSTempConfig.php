<?php

namespace Tchoblond59\SSTemp\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class SSTempConfig extends Model
{
    public $table = 'sstemp_configs';

    public $timestamps = false;

    protected $casts = ['last_send' => 'datetime'];

    public function ssTemp()
    {
        return $this->belongsTo(SSTemp::class, 'sensor_id');
    }

    public function emails()
    {
        return $this->hasMany(SSTempEmail::class, 'sstemp_config_id');
    }

    public function sendAlert()
    {
        $now = Carbon::now();
        $temperature = $this->ssTemp->getLastTemperature();
        if ($this->limit === null || ! is_numeric($temperature) || (float) $temperature < $this->limit
            || ($this->last_send && $this->last_send->diffInMinutes($now, false) < 30)) {
            return;
        }

        foreach ($this->emails as $email) {
            $email->send();
        }
        $this->last_send = $now;
        $this->save();
    }
}
