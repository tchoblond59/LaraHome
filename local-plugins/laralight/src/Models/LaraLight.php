<?php
/**
 * Created by PhpStorm.
 * User: julien
 * Date: 21/06/17
 * Time: 15:01
 */

namespace Tchoblond59\LaraLight\Models;

use App\Sensor;
use App\Message;
use DB;
use App\Mqtt\MSMessage;
use App\Mqtt\MqttSender;
use Tchoblond59\LaraLight\Events\LaraLightEvent;
use Carbon\Carbon;

class LaraLight extends Sensor
{

    public function getWidgetList()
    {
        return [1 => 'Relay NONC'];
    }

    public function onDelete()
    {

    }

    public function setLevel($level, $force=false)
    {
        \Log::info('Set light level to '.$level.' for sensor '.$this->name);
        $type = 'V_PERCENTAGE';
        if($force)
        {
            $type = 'V_STATUS';
        }
        $message = new MSMessage($this->id);
        $message->set($this->node_address, $this->sensor_address, $type,1);
        $message->setMessage($level);
        MqttSender::sendMessage($message);

        $config = $this->config;
        $config->on_since = Carbon::now();
        $config->state = $level;
        $config->save();

        $event = new LaraLightEvent($this, $level, $config);
        event($event);

    }

    public function config()
    {
        return $this->hasOne('Tchoblond59\LaraLight\Models\LaraLightConfig', 'relay_id');
    }

    public function pirTriggered()
    {
        $ll_config = $this->config;
        $light_level = 100;
        $now = Carbon::now();
        $periods = $ll_config->periods()->where('from', '<=' ,$now->format('H:i:s'))->where('to', '>=', $now->format('H:i:s'));
        if($periods->exists())//Find specific level for now
        {
            $periods = $periods->first();
            $light_level = $periods->light_level;
        }
        if($ll_config->mode=='auto')//In auto mode
        {
            $lux=0;
            if($ll_config->loadLightSensorValue())
            {
                \Log::info('No lux data for sensor '.$this->name);
                $lux = $ll_config->getLux();
            }
            if($ll_config->lux_limit>=$lux)//Luminosity of the room is under limit
            {
                //Trigger the light
                $this->setLevel($light_level);
            }
        }
        else if($ll_config->mode == 'time' && $periods->exists())
        {
            $this->setLevel($light_level);
        }
    }

    /*Send the config to hardware*/
    public function sendConfig()
    {
        $config = $this->config;
        $message = new MSMessage($this->id);

        $message->set($this->node_address, $this->sensor_address, 'V_VAR1',0);
        $message->setMessage($config->dimmer_delay);
        MqttSender::sendMessage($message);

        usleep(1000*10);
        $message->set($this->node_address, $this->sensor_address, 'V_VAR2',0);
        $message->setMessage($config->level_min);
        MqttSender::sendMessage($message);
        usleep(1000*10);
        $message->set($this->node_address, $this->sensor_address, 'V_VAR3',0);
        $message->setMessage($config->level_max);
        MqttSender::sendMessage($message);
        usleep(1000*10);
        $message->set($this->node_address, $this->sensor_address, 'V_VAR4',0);
        $message->setMessage($config->enable_delay);
        MqttSender::sendMessage($message);
    }
}