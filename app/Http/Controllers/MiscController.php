<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\ServiceRecord;
use App\Models\VehicleDocument;
use App\Support\Alerts;
use Illuminate\Support\Facades\Storage;

class MiscController extends Controller
{
    public function alerts()
    {
        return view('alerts.index', ['alerts' => Alerts::for(auth()->user())]);
    }

    public function showAttachment(Attachment $attachment)
    {
        $owner = $attachment->attachable;
        abort_unless($owner instanceof ServiceRecord || $owner instanceof VehicleDocument, 404);
        $this->own($owner->vehicle);
        abort_unless(Storage::disk('public')->exists($attachment->path), 404);

        return Storage::disk('public')->response($attachment->path, $attachment->original_name, [
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ], 'inline');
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
