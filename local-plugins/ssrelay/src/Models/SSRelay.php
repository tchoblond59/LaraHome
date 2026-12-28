<?php
/**
 * Created by PhpStorm.
 * User: julien
 * Date: 21/06/17
 * Time: 15:01
 */

namespace Tchoblond59\SSRelay\Models;

use App\Sensor;
use Tchoblond59\SSRelay\Models\SSRelayConfig;
use App\Message;
use DB;

class SSRelay extends Sensor
{

    public function getWidgetList()
    {
        return [1 => 'Relay NONC'];
    }

    public function onDelete()
    {
        DB::table('ssrelay_config')->where('sensor_id', '=', $this->id)->delete();
    }
}