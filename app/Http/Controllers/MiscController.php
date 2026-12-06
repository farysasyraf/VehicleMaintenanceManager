<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\ServiceRecord;
use App\Models\VehicleDocument;
use App\Support\Alerts;

class MiscController extends Controller
{
    public function alerts()
    {
        return view('alerts.index', ['alerts' => Alerts::for(auth()->user())]);
    }

    public function destroyAttachment(Attachment $attachment)
    {
        $owner = $attachment->attachable;
        abort_unless($owner instanceof ServiceRecord || $owner instanceof VehicleDocument, 404);
        $this->own($owner->vehicle);

        $attachment->delete();

        return back()->with('ok', 'Attachment removed.');
    }
}
