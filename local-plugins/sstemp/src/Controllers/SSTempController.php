<?php

namespace Tchoblond59\SSTemp\Controllers;

use App\Command;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Tchoblond59\SSTemp\Models\SSTemp;
use Tchoblond59\SSTemp\Models\SSTempConfig;
use Tchoblond59\SSTemp\Models\SSTempEmail;

class SSTempController extends Controller
{

    public function update($id, Request $request)
    {
        $this->validate($request, [
            'temp_lim' => 'nullable|numeric',
            'mail' => 'nullable|email',
        ]);
        SSTemp::findOrFail($id);
        $conf = SSTempConfig::where('sensor_id', $id)->first();
        if (!$conf) {
            $conf = new SSTempConfig();
            $conf->sensor_id = $id;
            $conf->save();
        }
        $limit = $request->temp_lim;
        $mail = $request->mail;
        if($limit !== null)
        {
            $conf = SSTempConfig::where('sensor_id', $id)->get()->first();
            $conf->limit = $limit;
            $conf->save();
        }
        if($mail !== null)
        {
            $conf = SSTempConfig::where('sensor_id', $id)->get()->first();
            $confmail = new SSTempEmail();
            $confmail->sstemp_config_id = $conf->id;
            $confmail->email = $mail;
            $confmail->save();
        }
        return redirect()->back();
    }

    public function delete($id)
    {
        $mail = SSTempEmail::findOrFail($id);
        $mail->delete();
        return redirect()->back();
    }
}
